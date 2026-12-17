<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Report;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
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
            'stats' => $this->stats(),
            ...$this->activities(),
        ]);
    }

    private function stats(): array
    {
        $students = $this->students();
        $providers = (clone $students)->whereHas('role', fn ($q) => $q->where('name', 'freelancer'))->count();
        $seekers = (clone $students)->whereHas('role', fn ($q) => $q->where('name', 'client'))->count();

        $activeServices = Service::where('status', 'aktif')->count();
        $newServices = Service::where('created_at', '>=', now()->startOfWeek())->count();

        $working = Order::where('status', Order::DIKERJAKAN)->count();
        $revisions = Order::where('status', Order::REVISI)->count();

        $paid = Payment::where('status', Payment::STATUS_LUNAS);
        $paidCount = (clone $paid)->count();
        $paidAmount = (int) (clone $paid)->sum('amount');

        $openReports = Report::whereIn('status', self::REPORT_OPEN)->count();

        return [
            [
                'label' => 'Total Pengguna', 'icon' => 'group',
                'value' => number_format($students->count(), 0, ',', '.'),
                'note' => "{$providers} Penyedia · {$seekers} Pencari",
            ],
            [
                'label' => 'Jasa Aktif', 'icon' => 'work',
                'value' => number_format($activeServices, 0, ',', '.'),
                'note' => "+{$newServices} jasa baru minggu ini",
                'trend' => true,
            ],
            [
                'label' => 'Pesanan Berjalan', 'icon' => 'assignment',
                'value' => number_format($working + $revisions, 0, ',', '.'),
                'note' => "{$working} dikerjakan · {$revisions} revisi",
            ],
            [
                'label' => 'Total Transaksi', 'icon' => 'account_balance_wallet',
                'value' => 'Rp'.number_format($paidAmount, 0, ',', '.'),
                'note' => $paidCount ? "Dari {$paidCount} pembayaran lunas" : 'Belum ada pembayaran lunas',
                'money' => true,
            ],
            [
                'label' => 'Laporan Menunggu', 'icon' => 'report',
                'value' => number_format($openReports, 0, ',', '.'),
                'note' => $openReports ? 'Perlu investigasi admin' : 'Tidak ada laporan baru',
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
        $activities = collect()
            ->concat($this->userActivities())
            ->concat($this->serviceActivities())
            ->concat($this->orderActivities())
            ->concat($this->reportActivities())
            ->concat($this->logActivities())
            ->sortByDesc('at')->take(self::FEED_SIZE)->values();

        return ['activities' => $activities, 'activityTotal' => $this->activityTotal()];
    }

    private function activityTotal(): int
    {
        return $this->students()->count()
            + Service::count()
            + Order::where('status', Order::SELESAI)->count()
            + Report::whereIn('status', self::REPORT_OPEN)->count()
            + AdminLog::count();
    }

    /** Akun selain admin. */
    private function students(): Builder
    {
        return User::whereHas('role', fn ($q) => $q->where('name', '!=', 'admin'));
    }

    /** PBI-01 / Fondasi: mahasiswa baru. */
    private function userActivities(): Collection
    {
        return $this->students()->latest()->take(self::FEED_SIZE)->get()->map(function (User $u) {
            $who = $u->name.(collect([$u->nim ? 'NIM '.$u->nim : null, $u->university])->filter()->isNotEmpty()
                ? ' ('.collect([$u->nim ? 'NIM '.$u->nim : null, $u->university])->filter()->implode(' – ').')'
                : '');
            $verified = $u->isVerifiedStudent();

            return $this->item($u->created_at, [
                'tone' => 'blue', 'icon' => 'person_add',
                'title' => $verified ? 'Verifikasi Mahasiswa Baru Diterima' : 'Pendaftaran Mahasiswa Baru',
                'desc' => $verified ? "{$who} sudah terverifikasi sebagai mahasiswa." : "{$who} mendaftar dan menunggu verifikasi.",
                'action' => 'Lihat Akun', 'url' => route('admin.users.show', $u),
                'badge' => $verified ? null : 'Menunggu Verifikasi',
            ]);
        });
    }

    /** PBI-04: jasa baru. */
    private function serviceActivities(): Collection
    {
        return Service::with('provider:id,name')->latest()->take(self::FEED_SIZE)->get()->map(fn (Service $s) => $this->item($s->created_at, [
            'tone' => 'blue', 'icon' => 'note_add',
            'title' => 'Publikasi Jasa Baru',
            'desc' => ($s->provider?->name ?? 'Penyedia')." menambahkan jasa baru: ‘{$s->judul}’.",
            'action' => 'Lihat Penyedia', 'url' => $s->provider ? route('admin.users.show', $s->provider) : route('admin.users.index'),
        ]));
    }

    /** PBI-11: pesanan selesai. */
    private function orderActivities(): Collection
    {
        return Order::where('status', Order::SELESAI)->with(['service:id,judul,provider_id', 'service.provider:id,name'])
            ->latest('updated_at')->take(self::FEED_SIZE)->get()->map(fn (Order $o) => $this->item($o->updated_at, [
                'tone' => 'green', 'icon' => 'check_circle',
                'title' => "Penyelesaian Transaksi {$o->code}",
                'desc' => 'Pesanan ‘'.($o->service?->judul ?? 'Jasa').'’ oleh '.($o->service?->provider?->name ?? 'penyedia').' telah selesai.',
                'action' => 'Rincian', 'url' => route('orders.show', $o),
            ]));
    }

    /** PBI-18: laporan yang menunggu tindak lanjut. */
    private function reportActivities(): Collection
    {
        $reports = Report::whereIn('status', self::REPORT_OPEN)->latest()->take(self::FEED_SIZE)->get();
        $reporters = User::whereIn('id', $reports->pluck('reporter_id'))->pluck('name', 'id');

        return $reports->map(fn (Report $r) => $this->item($r->created_at, [
            'tone' => 'amber', 'icon' => 'warning',
            'title' => 'Laporan '.Str::title($r->reason).' Dilaporkan',
            'desc' => ($reporters[$r->reporter_id] ?? 'Pengguna').' melaporkan '.Str::lower(Str::headline($r->content_type))." #{$r->content_id}"
                .($r->description ? ': '.Str::limit($r->description, 90) : '.'),
            'action' => 'Periksa Laporan', 'url' => route('admin.reports.index'),
            'badge' => 'Menunggu Tindak Lanjut',
        ]));
    }

    /** PBI-03: aksi admin yang tercatat di admin_logs. */
    private function logActivities(): Collection
    {
        return AdminLog::with('admin:id,name')->latest()->take(self::FEED_SIZE)->get()->map(fn (AdminLog $l) => $this->item($l->created_at, [
            'tone' => 'gray', 'icon' => 'shield_person',
            'title' => $l->title,
            'desc' => ($l->admin?->name ?? 'Admin').': '.($l->description ?: Str::headline($l->action)),
            'action' => 'Log Detail', 'url' => route('admin.logs.show', $l),
        ]));
    }

    /** Satu baris log aktivitas; $card berisi tone, icon, title, desc, action, url, dan badge (opsional). */
    private function item(?Carbon $at, array $card): array
    {
        $at ??= now();

        return ['at' => $at, 'time' => $at->locale('id')->diffForHumans()] + $card + ['badge' => null];
    }
}
