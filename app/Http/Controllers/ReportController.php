<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * ReportController – PBI-18
 * PIC: Aprilia
 */
class ReportController extends Controller
{
    /** PBI-18 – daftar */
    public function index()
    {
        $reports = Report::latest()->paginate(10);

        return view('reports.index', compact('reports'));
    }

    /** PBI-18 – form tambah */
    public function create()
    {
        return view('reports.create');
    }

    /** PBI-18 – simpan */
    public function store(Request $request)
    {
        Report::create([]);

        return redirect()
            ->route('reports.index')
            ->with('success', 'Report berhasil ditambahkan.');
    }

    /** PBI-18 – detail */
    public function show($id)
    {
        $report = Report::findOrFail($id);

        return view('reports.show', compact('report'));
    }

    /** PBI-18 – form edit */
    public function edit($id)
    {
        $report = Report::findOrFail($id);

        return view('reports.edit', compact('report'));
    }

    /** PBI-18 – update */
    public function update(Request $request, $id)
    {
        $report = Report::findOrFail($id);

        $report->touch();

        return redirect()
            ->route('reports.index')
            ->with('success', 'Report berhasil diperbarui.');
    }

    /** PBI-18 – hapus */
    public function destroy($id)
    {
        $report = Report::findOrFail($id);

        $report->delete();

        return redirect()
            ->route('reports.index')
            ->with('success', 'Report berhasil dihapus.');
    }
}