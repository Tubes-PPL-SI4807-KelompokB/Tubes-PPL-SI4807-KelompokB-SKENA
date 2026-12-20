<?php

namespace App\Http\Controllers\Admin;

use App\Events\AdminActionPerformed;
use App\Http\Controllers\Controller;
use App\Http\Requests\AdminReportRequest;
use App\Models\ModerasiKonten;
use App\Models\Report;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * PBI-18 Manajemen Laporan (FR-24), sisi admin: meninjau semua laporan pengguna,
 * menautkannya ke Moderasi Konten (PBI-03), lalu menandai Diproses / Selesai.
 * Setiap perubahan status tercatat di Log Admin dan dikabarkan ke pelapor.
 */
class ReportController extends Controller
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function index(Request $request)
    {
        $status = in_array($request->query('status'), Report::STATUSES, true) ? $request->query('status') : null;
        $type   = array_key_exists((string) $request->query('jenis'), ModerasiKonten::TYPES) ? $request->query('jenis') : null;
        $search = trim((string) $request->query('q', ''));

        $reports = Report::with('reporter:id,name')
            ->when($status, fn ($q) => $status === Report::BARU
                ? $q->whereIn('status', [Report::BARU, 'pending'])
                : $q->where('status', $status))
            ->when($type, fn ($q) => $q->where('content_type', $type))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('reason', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")))
            ->orderByRaw("CASE WHEN status IN ('baru','pending') THEN 0 WHEN status = 'diproses' THEN 1 ELSE 2 END")
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $counts = Report::selectRaw("CASE WHEN status = 'pending' THEN 'baru' ELSE status END AS s, COUNT(*) AS n")
            ->groupBy('s')
            ->pluck('n', 's');

        return view('admin.reports.index', compact('reports', 'status', 'type', 'search', 'counts'));
    }

    public function show(Report $report)
    {
        $report->load('reporter:id,name,email', 'handler:id,name', 'moderations.moderator:id,name');

        return view('admin.reports.show', [
            'report'  => $report,
            'content' => $report->contentTitle(),
        ]);
    }

    public function update(AdminReportRequest $request, Report $report)
    {
        $data = $request->validated();
        $from = $report->status_label;

        DB::transaction(function () use ($report, $data, $request, $from) {
            $report->update([
                'status'           => $data['status'],
                'resolution_notes' => $data['resolution_notes'] ?? $report->resolution_notes,
                'handled_by'       => $request->user()->id,
                'handled_at'       => now(),
            ]);

            if ($report->wasChanged(['status', 'resolution_notes'])) {
                AdminActionPerformed::dispatch(
                    $request->user(),
                    'laporan.ubah',
                    "Menandai laporan {$report->code} ({$report->type_label} #{$report->content_id}) {$report->status_label} (dari {$from})",
                    $report,
                );
            }
        });

        if ($report->wasChanged('status')) {
            $this->notifications->send(
                (int) $report->reporter_id,
                'report',
                'Laporan Kamu ' . $report->status_label,
                "Laporan {$report->code} atas {$report->type_label} #{$report->content_id} kini berstatus {$report->status_label}.",
                ['report_id' => $report->id],
            );
        }

        return redirect()
            ->route('admin.reports.show', $report)
            ->with('success', "Laporan {$report->code} ditandai {$report->status_label}.");
    }
}
