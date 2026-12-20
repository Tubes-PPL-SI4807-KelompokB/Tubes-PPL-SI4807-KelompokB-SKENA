<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportRequest;
use App\Models\ModerasiKonten;
use App\Models\Report;
use Illuminate\Http\Request;

/**
 * ReportController – PBI-18 Manajemen Laporan/Pengaduan (FR-24)
 * PIC: Aprilia
 *
 * Sisi pelapor: membuat, melihat, mengubah, dan menarik laporan miliknya sendiri.
 * Laporan hanya bisa diubah atau ditarik selama statusnya masih "Baru".
 * Penanganan oleh admin ada di Admin\ReportController.
 */
class ReportController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('status'), Report::STATUSES, true) ? $request->query('status') : null;

        $reports = Report::ownedBy($request->user()->id)
            ->when($status, fn ($q) => $status === Report::BARU
                ? $q->whereIn('status', [Report::BARU, 'pending'])
                : $q->where('status', $status))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('reports.index', compact('reports', 'status'));
    }

    public function create(Request $request)
    {
        $type = array_key_exists($request->query('jenis'), ModerasiKonten::TYPES) ? $request->query('jenis') : null;
        $id   = ctype_digit((string) $request->query('konten')) ? (int) $request->query('konten') : null;

        $report = new Report(['content_type' => $type, 'content_id' => $id]);

        return view('reports.create', compact('report'));
    }

    public function store(ReportRequest $request)
    {
        $report = Report::create($request->safe()->only(['content_type', 'content_id', 'reason', 'description']) + [
            'reporter_id' => $request->user()->id,
            'status'      => Report::BARU,
        ]);

        return redirect()
            ->route('reports.show', $report)
            ->with('success', "Laporan {$report->code} terkirim. Admin akan meninjaunya.");
    }

    public function show(Request $request, Report $report)
    {
        abort_unless((int) $report->reporter_id === (int) $request->user()->id, 404);

        $report->load('handler:id,name');

        return view('reports.show', [
            'report'  => $report,
            'content' => $report->contentTitle(),
        ]);
    }

    public function edit(Request $request, Report $report)
    {
        $this->ensureEditable($request, $report);

        return view('reports.edit', compact('report'));
    }

    public function update(ReportRequest $request, Report $report)
    {
        $this->ensureEditable($request, $report);

        $report->update($request->safe()->only(['content_type', 'content_id', 'reason', 'description']));

        return redirect()
            ->route('reports.show', $report)
            ->with('success', "Laporan {$report->code} diperbarui.");
    }

    public function destroy(Request $request, Report $report)
    {
        $this->ensureEditable($request, $report);

        $code = $report->code;
        $report->delete();

        return redirect()
            ->route('reports.index')
            ->with('success', "Laporan {$code} ditarik.");
    }

    /** Laporan orang lain tidak terlihat (404); laporan yang sudah diproses tidak bisa diubah (403). */
    private function ensureEditable(Request $request, Report $report): void
    {
        abort_unless((int) $report->reporter_id === (int) $request->user()->id, 404);
        abort_unless($report->isEditableBy($request->user()), 403, 'Laporan yang sudah ditinjau admin tidak bisa diubah atau ditarik.');
    }
}
