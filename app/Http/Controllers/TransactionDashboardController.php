<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * TransactionDashboardController – FR-04 Dashboard Transaksi dan Penghasilan
 * PBI Tim "Integrasi Bersama" (tidak punya tabel sendiri, hanya membaca payments/orders).
 *
 * Sesuai Claude Design "FR-04 Dashboard Transaksi":
 * f04-1 Dashboard Penghasilan (mode penyedia), f04-2 Dashboard Pengeluaran (mode pencari),
 * f04-3 keadaan kosong dan grafik tanpa data. Total & grafik hanya menghitung pembayaran Lunas.
 */
class TransactionDashboardController extends Controller
{
    public const MODES = ['penyedia' => 'Mode Penyedia Jasa', 'pencari' => 'Mode Pencari Jasa'];

    public const PERIODS = ['7h' => '7 Hari', '30h' => '30 Hari', '3b' => '3 Bulan', 'tahun' => 'Tahun Ini'];

    /** Tanggal transaksi: saat dikonfirmasi Lunas, atau saat dibuat bila belum. */
    private const TX_DATE = 'COALESCE(payments.confirmed_at, payments.created_at)';

    public function index(Request $request)
    {
        [$mode, $periodKey] = $this->filters($request);
        $userId = $request->user()->id;
        $period = $this->period($periodKey);

        $paid = $this->paidAmounts($userId, $mode, $period['prevStart'], $period['end']);
        $current  = $paid->filter(fn ($p) => $p['at']->gte($period['start']));
        $previous = $paid->filter(fn ($p) => $p['at']->lt($period['start']));

        $total     = (int) $current->sum('amount');
        $prevTotal = (int) $previous->sum('amount');
        $count     = $current->count();
        $weekStart = $period['end']->subDays(6)->startOfDay();

        $transactions = $this->history($userId, $mode, $period)
            ->paginate(10)
            ->withQueryString();

        return view('transactions.index', [
            'mode'         => $mode,
            'periodKey'    => $periodKey,
            'period'       => $period,
            'total'        => $total,
            'count'        => $count,
            'average'      => $count ? (int) round($total / $count) : 0,
            'change'       => $prevTotal > 0 ? (int) round(($total - $prevTotal) / $prevTotal * 100) : null,
            'weekCount'    => $current->filter(fn ($p) => $p['at']->gte($weekStart))->count(),
            'chart'        => $this->chart($period, $current, $previous),
            'transactions' => $transactions,
        ]);
    }

    /** "Unduh CSV": riwayat transaksi sesuai mode & periode yang sedang dilihat. */
    public function export(Request $request): StreamedResponse
    {
        [$mode, $periodKey] = $this->filters($request);
        $period = $this->period($periodKey);
        $rows = $this->history($request->user()->id, $mode, $period)->get();

        $filename = 'transaksi-' . $mode . '-' . $period['end']->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($rows, $mode) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, ['Tanggal', 'Kode Pesanan', 'Jasa', $mode === 'penyedia' ? 'Pencari' : 'Penyedia', 'Nominal', 'Status']);
            foreach ($rows as $p) {
                fputcsv($out, array_map([$this, 'csvSafe'], [
                    $p->tx_at->format('Y-m-d'),
                    $p->order?->code,
                    $p->order?->service?->judul,
                    ($mode === 'penyedia' ? $p->payer : $p->payee)?->name,
                    $p->amount,
                    self::statusChip($p)[0],
                ]));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** [label, latar, teks] untuk chip status di riwayat. */
    public static function statusChip(Payment $p): array
    {
        if ($p->order?->status === Order::DIBATALKAN) {
            return ['Dibatalkan', '#F1F5F9', '#475569'];
        }

        return match ($p->status) {
            Payment::STATUS_LUNAS   => ['Lunas', '#DCFCE7', '#047857'],
            Payment::STATUS_DITOLAK => ['Ditolak', '#FEE2E2', '#B91C1C'],
            default                 => ['Menunggu', '#FEF3C7', '#B45309'],
        };
    }

    private function filters(Request $request): array
    {
        $default = $request->user()->isFreelancer() ? 'penyedia' : 'pencari';
        $mode = array_key_exists($request->query('mode'), self::MODES) ? $request->query('mode') : $default;
        $periodKey = array_key_exists($request->query('periode'), self::PERIODS) ? $request->query('periode') : '30h';

        return [$mode, $periodKey];
    }

    /** Rentang periode berjalan dan periode pembanding sebelumnya (panjang sama). */
    private function period(string $key): array
    {
        $now = CarbonImmutable::now();
        $end = $now->endOfDay();

        if ($key === 'tahun') {
            $start = $now->startOfYear();

            return [
                'key' => $key, 'start' => $start, 'end' => $end,
                'prevStart' => $start->subYear(), 'shift' => fn (CarbonImmutable $d) => $d->addYear(),
                'buckets' => collect(range(1, $now->month))->map(fn ($m) => [
                    'from' => $start->month($m)->startOfMonth(), 'to' => $start->month($m)->endOfMonth(),
                    'label' => $start->month($m)->translatedFormat('M'),
                ])->all(),
            ];
        }

        [$days, $size] = match ($key) {
            '7h'  => [7, 1],
            '3b'  => [90, 15],
            default => [30, 6],
        };
        $start = $end->subDays($days)->addSecond()->startOfDay();

        $buckets = [];
        for ($from = $start; $from->lte($end); $from = $from->addDays($size)) {
            $to = $from->addDays($size)->subSecond();
            $buckets[] = ['from' => $from, 'to' => $to->min($end), 'label' => $to->min($end)->translatedFormat('j M')];
        }

        return [
            'key' => $key, 'start' => $start, 'end' => $end,
            'prevStart' => $start->subDays($days), 'shift' => fn (CarbonImmutable $d) => $d->addDays($days),
            'buckets' => $buckets,
        ];
    }

    /** Pembayaran Lunas milik pengguna sejak awal periode pembanding. */
    private function paidAmounts(int $userId, string $mode, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return Payment::where($mode === 'penyedia' ? 'payee_id' : 'payer_id', $userId)
            ->where('status', Payment::STATUS_LUNAS)
            ->whereBetween(DB::raw(self::TX_DATE), [$from, $to])
            ->selectRaw('amount, ' . self::TX_DATE . ' as tx_at')
            ->get()
            ->map(fn ($p) => ['amount' => (int) $p->amount, 'at' => CarbonImmutable::parse($p->tx_at)]);
    }

    private function history(int $userId, string $mode, array $period): Builder
    {
        return Payment::with([
                'order:id,service_id,status', 'order.service:id,judul',
                $mode === 'penyedia' ? 'payer:id,name' : 'payee:id,name',
            ])
            ->where($mode === 'penyedia' ? 'payee_id' : 'payer_id', $userId)
            ->whereBetween(DB::raw(self::TX_DATE), [$period['start'], $period['end']])
            ->select('payments.*')
            ->selectRaw(self::TX_DATE . ' as tx_at')
            ->withCasts(['tx_at' => 'datetime'])
            ->orderByDesc('tx_at')
            ->orderByDesc('id');
    }

    /** Batang grafik: jumlah per bucket periode ini vs bucket yang sama di periode sebelumnya. */
    private function chart(array $period, Collection $current, Collection $previous): array
    {
        $shift = $period['shift'];
        $bars = collect($period['buckets'])->map(function ($b) use ($current, $previous, $shift) {
            $in = fn ($p) => $p['at']->betweenIncluded($b['from'], $b['to']);

            return [
                'label'    => $b['label'],
                'current'  => (int) $current->filter($in)->sum('amount'),
                'previous' => (int) $previous->filter(fn ($p) => $shift($p['at'])->betweenIncluded($b['from'], $b['to']))->sum('amount'),
            ];
        });

        $peak = max(1, (int) $bars->max(fn ($b) => max($b['current'], $b['previous'])));
        $step = (int) (ceil($peak / 4 / 25000) * 25000); // garis bantu kelipatan Rp25rb

        return ['bars' => $bars->all(), 'max' => $step * 4, 'step' => $step, 'empty' => $bars->every(fn ($b) => ! $b['current'] && ! $b['previous'])];
    }

    /** Cegah formula injection saat CSV dibuka di Excel/Sheets. */
    private function csvSafe($value): string
    {
        $value = (string) $value;

        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'" . $value : $value;
    }
}
