<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Report;
use App\Models\Service;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * DashboardAdminController – FR-03 (Integrasi Bersama)
 * Ringkasan platform: 5 kartu metrik + log audit aktivitas terbaru.
 *
 * Hanya MEMBACA data modul lain (users, services, orders, payments, reports, admin_logs);
 * tidak menulis ke tabel mana pun.
 */
class DashboardAdminController extends Controller
{
    /** Status laporan yang masih menunggu tindak lanjut admin (PBI-18). */
    private const REPORT_OPEN = ['baru', 'pending'];

    /** Jumlah entri yang ditampilkan di kartu log audit. */
    private const FEED_SIZE = 5;

    public function index()
    {
        return view('admin.dashboard', [
            'stats'      => $this->stats(),
            ...$this->activities(),
        ]);
    }

    private function stats(): array
    {
        $students  = User::whereHas('role', fn ($q) => $q->where('name', '!=', 'admin'));
        $providers = (clone $students)->whereHas('role', fn ($q) => $q->where('name', 'freelancer'))->count();
        $seekers   = (clone $students)->whereHas('role', fn ($q) => $q->where('name', 'client'))->count();

        $activeServices = Service::where('status', 'aktif')->count();
        $newServices    = Service::where('created_at', '>=', now()->startOfWeek())->count();

        $working   = Order::where('status', Order::DIKERJAKAN)->count();
        $revisions = Order::where('status', Order::REVISI)->count();

        $paid       = Payment::where('status', Payment::STATUS_LUNAS);
        $paidCount  = (clone $paid)->count();
        $paidAmount = (int) (clone $paid)->sum('amount');

        $openReports = Report::whereIn('status', self::REPORT_OPEN)->count();

        return [
            [
                'label' => 'Total Pengguna', 'icon' => 'group',
                'value' => number_format($students->count(), 0, ',', '.'),
                'note'  => "{$providers} Penyedia · {$seekers} Pencari",
            ],
            [
                'label' => 'Jasa Aktif', 'icon' => 'work',
                'value' => number_format($activeServices, 0, ',', '.'),
                'note'  => "+{$newServices} jasa baru minggu ini",
                'trend' => true,
            ],
            [
                'label' => 'Pesanan Berjalan', 'icon' => 'assignment',
                'value' => number_format($working + $revisions, 0, ',', '.'),
                'note'  => "{$working} dikerjakan · {$revisions} revisi",
            ],
            [
                'label' => 'Total Transaksi', 'icon' => 'account_balance_wallet',
                'value' => 'Rp' . number_format($paidAmount, 0, ',', '.'),
                'note'  => $paidCount ? "Dari {$paidCount} pembayaran lunas" : 'Belum ada pembayaran lunas',
                'money' => true,
            ],
            [
                'label' => 'Laporan Menunggu', 'icon' => 'report',
                'value' => number_format($openReports, 0, ',', '.'),
                'note'  => $openReports ? 'Perlu investigasi admin' : 'Tidak ada laporan baru',
                // Kartu laporan selalu beraksen kuning agar mudah ditemukan admin.
                'alert' => true,
            ],
        ];
    }

    /**
     * Gabungan aktivitas terbaru dari beberapa modul, diurutkan dari yang terbaru.
     *
     * @return array{activities: Collection, activityTotal: int}
     */
    private function activities(): array
    {
        $take = self::FEED_SIZE;

        // PBI-01 / Fondasi: mahasiswa baru (admin tidak dihitung).
        $users = User::whereHas('role', fn ($q) => $q->where('name', '!=', 'admin'));
        $userItems = (clone $users)->latest()->take($take)->get()->map(function (User $u) {
            $who = $u->name . (collect([$u->nim ? 'NIM ' . $u->nim : null, $u->university])->filter()->isNotEmpty()
                ? ' (' . collect([$u->nim ? 'NIM ' . $u->nim : null, $u->university])->filter()->implode(' – ') . ')'
                : '');
            $verified = $u->isVerifiedStudent();

            return $this->item(
                at: $u->created_at,
                tone: 'blue', icon: 'person_add',
                title: $verified ? 'Verifikasi Mahasiswa Baru Diterima' : 'Pendaftaran Mahasiswa Baru',
                desc: $verified ? "{$who} sudah terverifikasi sebagai mahasiswa." : "{$who} mendaftar dan menunggu verifikasi.",
                action: 'Lihat Akun', url: route('admin.users.show', $u),
                badge: $verified ? null : 'Menunggu Verifikasi',
            );
        });

        // PBI-04: jasa baru.
        $serviceItems = Service::with('provider:id,name')->latest()->take($take)->get()->map(fn (Service $s) => $this->item(
            at: $s->created_at,
            tone: 'blue', icon: 'note_add',
            title: 'Publikasi Jasa Baru',
            desc: ($s->provider?->name ?? 'Penyedia') . " menambahkan jasa baru: ‘{$s->judul}’.",
            action: 'Lihat Penyedia', url: $s->provider ? route('admin.users.show', $s->provider) : route('admin.users.index'),
        ));

        // PBI-11: pesanan selesai.
        $doneOrders = Order::where('status', Order::SELESAI);
        $orderItems = (clone $doneOrders)->with(['service:id,judul,provider_id', 'service.provider:id,name'])
            ->latest('updated_at')->take($take)->get()->map(fn (Order $o) => $this->item(
                at: $o->updated_at,
                tone: 'green', icon: 'check_circle',
                title: "Penyelesaian Transaksi {$o->code}",
                desc: 'Pesanan ‘' . ($o->service?->judul ?? 'Jasa') . '’ oleh ' . ($o->service?->provider?->name ?? 'penyedia') . ' telah selesai.',
                action: 'Rincian', url: route('orders.show', $o),
            ));

        // PBI-18: laporan yang menunggu tindak lanjut.
        $openReports = Report::whereIn('status', self::REPORT_OPEN);
        $reports     = (clone $openReports)->latest()->take($take)->get();
        $reporters   = User::whereIn('id', $reports->pluck('reporter_id'))->pluck('name', 'id');
        $reportItems = $reports->map(fn (Report $r) => $this->item(
            at: $r->created_at,
            tone: 'amber', icon: 'warning',
            title: 'Laporan ' . Str::title($r->reason) . ' Dilaporkan',
            desc: ($reporters[$r->reporter_id] ?? 'Pengguna') . ' melaporkan ' . Str::lower(Str::headline($r->content_type)) . " #{$r->content_id}"
                . ($r->description ? ': ' . Str::limit($r->description, 90) : '.'),
            action: 'Periksa Laporan', url: route('admin.reports.index'),
            badge: 'Menunggu Tindak Lanjut',
        ));

        // PBI-03: aksi admin yang tercatat di admin_logs.
        $logItems = AdminLog::with('admin:id,name')->latest()->take($take)->get()->map(fn (AdminLog $l) => $this->item(
            at: $l->created_at,
            tone: 'gray', icon: 'shield_person',
            title: $this->logTitle($l->action),
            desc: ($l->admin?->name ?? 'Admin') . ': ' . ($l->description ?: Str::headline($l->action)),
            action: 'Log Detail', url: route('admin.logs.index'),
        ));

        $activities = collect()
            ->concat($userItems)->concat($serviceItems)->concat($orderItems)->concat($reportItems)->concat($logItems)
            ->sortByDesc('at')->take($take)->values();

        $total = (clone $users)->count() + Service::count() + (clone $doneOrders)->count()
            + (clone $openReports)->count() + AdminLog::count();

        return ['activities' => $activities, 'activityTotal' => $total];
    }

    private function item(?Carbon $at, string $tone, string $icon, string $title, string $desc, string $action, string $url, ?string $badge = null): array
    {
        return [
            'at'     => $at ?? now(),
            'time'   => ($at ?? now())->locale('id')->diffForHumans(),
            'tone'   => $tone,
            'icon'   => $icon,
            'title'  => $title,
            'desc'   => $desc,
            'action' => $action,
            'url'    => $url,
            'badge'  => $badge,
        ];
    }

    /** Judul ramah untuk kode aksi admin, mis. "kategori.tambah" → "Kategori Ditambahkan". */
    private function logTitle(string $action): string
    {
        [$module, $verb] = array_pad(explode('.', $action, 2), 2, null);

        $verbs = [
            'tambah' => 'Ditambahkan', 'ubah' => 'Diperbarui', 'hapus' => 'Dihapus',
            'verifikasi' => 'Diverifikasi', 'nonaktif' => 'Dinonaktifkan', 'aktif' => 'Diaktifkan', 'status' => 'Diperbarui',
        ];

        return $verb && isset($verbs[$verb])
            ? Str::headline($module) . ' ' . $verbs[$verb]
            : Str::headline(str_replace('.', ' ', $action));
    }
}
