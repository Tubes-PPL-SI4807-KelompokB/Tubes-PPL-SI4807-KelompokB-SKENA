<?php

namespace App\Http\Controllers;

use App\Models\Report;
use Illuminate\Http\Request;
use App\Http\Requests\ReportRequest;
use Illuminate\Support\Facades\Auth;

/**
 * ReportController – PBI-18
 * PIC: Aprilia
 */
class ReportController extends Controller
{
    /** PBI-18 – daftar laporan milik pengguna */
    public function index()
    {
        $reports = Report::where('reporter_id', Auth::id())
            ->latest()
            ->paginate(10);

        return view('reports.index', compact('reports'));
    }

    /** PBI-18 – form tambah */
    public function create()
    {
        return view('reports.create');
    }

    /** PBI-18 – simpan laporan */
    public function store(ReportRequest $request)
    {
        Report::create([
            'reporter_id' => Auth::id(),
            'content_type' => $request->validated('content_type'),
            'content_id' => $request->validated('content_id'),
            'reason' => $request->validated('reason'),
            'description' => $request->validated('description'),
            'status' => 'baru',
        ]);

        return redirect()
            ->route('reports.index')
            ->with('success', 'Report berhasil ditambahkan.');
    }

    /** PBI-18 – detail */
    public function show($id)
    {
        $report = Report::where('reporter_id', Auth::id())
            ->findOrFail($id);

        return view('reports.show', compact('report'));
    }

    /** PBI-18 – form edit */
    public function edit($id)
    {
        $report = Report::where('reporter_id', Auth::id())
            ->findOrFail($id);

        return view('reports.edit', compact('report'));
    }

    /** PBI-18 – update */
    public function update(ReportRequest $request, $id)
    {
        $report = Report::where('reporter_id', Auth::id())
            ->findOrFail($id);

        $report->update(
            $request->safe()->only([
                'content_type',
                'content_id',
                'reason',
                'description',
            ])
        );

        return redirect()
            ->route('reports.index')
            ->with('success', 'Report berhasil diperbarui.');
    }

    /** PBI-18 – hapus */
    public function destroy($id)
    {
        $report = Report::where('reporter_id', Auth::id())
            ->findOrFail($id);

        $report->delete();

        return redirect()
            ->route('reports.index')
            ->with('success', 'Report berhasil dihapus.');
    }
}