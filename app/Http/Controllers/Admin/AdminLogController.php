<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\ModerasiKonten;
use App\Models\Report;
use App\Models\Role;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Http\Request;

/**
 * AdminLogController – PBI-03 Manajemen Log Admin (FR-09)
 * PIC: Earliyanza
 *
 * Log hanya dibaca (daftar + detail). Penulisan dilakukan otomatis oleh listener
 * RecordAdminLog, dan log tidak bisa diubah atau dihapus agar jejak audit tetap utuh.
 */
class AdminLogController extends Controller
{
    public function index(Request $request)
    {
        [$filters, $dateError] = $this->filters($request);

        $logs = AdminLog::with('admin:id,name')
            ->filter($filters)
            ->latest()
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $today = now(AdminLog::TZ)->startOfDay()->utc();

        return view('admin.logs.index', [
            'logs'     => $logs,
            'filters'   => $filters,
            'dateError' => $dateError,
            'filtered' => collect($filters)->filter(fn ($v) => filled($v))->isNotEmpty(),
            'total'    => AdminLog::count(),
            'summary'  => [
                'today'  => AdminLog::where('created_at', '>=', $today)->count(),
                'week'   => AdminLog::where('created_at', '>=', $today->copy()->subDays(6))->count(),
                'admins' => AdminLog::where('created_at', '>=', $today->copy()->subDays(29))->distinct()->count('admin_id'),
            ],
            'modules'  => AdminLog::MODULES,
            'admins'   => User::whereIn('id', AdminLog::select('admin_id')->whereNotNull('admin_id'))
                ->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(AdminLog $log)
    {
        $log->load('admin:id,name,email');

        // Riwayat aksi lain pada target yang sama, untuk melihat konteks perubahan.
        $related = $log->target_type
            ? AdminLog::with('admin:id,name')
                ->where('target_type', $log->target_type)
                ->where('target_id', $log->target_id)
                ->whereKeyNot($log->id)
                ->latest()->take(10)->get()
            : collect();

        return view('admin.logs.show', [
            'log'       => $log,
            'related'   => $related,
            'targetUrl' => $this->targetUrl($log),
        ]);
    }

    /**
     * Ambil filter dari query string. Nilai yang tidak valid diabaikan (bukan redirect),
     * agar halaman GET tetap bisa dibuka meski tautannya keliru.
     *
     * @return array{0: array<string, mixed>, 1: ?string}
     */
    private function filters(Request $request): array
    {
        $date = fn ($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) ? $v : null;

        $filters = [
            'q'      => mb_substr(trim((string) $request->query('q', '')), 0, 100) ?: null,
            'modul'  => array_key_exists((string) $request->query('modul'), AdminLog::MODULES) ? $request->query('modul') : null,
            'admin'  => ctype_digit((string) $request->query('admin')) ? (int) $request->query('admin') : null,
            'dari'   => $date($request->query('dari')),
            'sampai' => $date($request->query('sampai')),
        ];

        $error = null;
        if ($filters['dari'] && $filters['sampai'] && $filters['sampai'] < $filters['dari']) {
            $error = 'Tanggal akhir lebih awal dari tanggal awal, jadi rentang tanggal tidak dipakai. Periksa lagi kedua tanggalnya.';
            $filters['dari'] = $filters['sampai'] = null;
        }

        return [$filters, $error];
    }

    /** Tautan ke halaman target bila datanya masih ada. */
    private function targetUrl(AdminLog $log): ?string
    {
        $id = $log->target_id;

        return match ($log->target_type) {
            'User'            => User::whereKey($id)->exists() ? route('admin.users.show', $id) : null,
            'Role'            => Role::whereKey($id)->exists() ? route('admin.roles.index', ['role' => $id]) : null,
            'ServiceCategory' => ServiceCategory::whereKey($id)->exists() ? route('admin.categories.index', ['ubah' => $id]) : null,
            'Voucher'         => Voucher::whereKey($id)->exists() ? route('admin.vouchers.edit', $id) : null,
            'ModerasiKonten'  => ModerasiKonten::whereKey($id)->exists() ? route('admin.moderasi.show', $id) : null,
            'Report'          => Report::whereKey($id)->exists() ? route('admin.reports.show', $id) : null,
            default           => null,
        };
    }
}
