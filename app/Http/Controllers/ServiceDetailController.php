<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * ServiceDetailController – FR-26
 * PIC: Rizal (diintegrasikan untuk preview Jasa & Portofolio PBI-04/PBI-06)
 */
class ServiceDetailController extends Controller
{
    /** FR-26 – daftar */
    public function index()
    {
        return redirect()->route('services.index');
    }

    /** FR-26 – form tambah */
    public function create() {}

    /** FR-26 – simpan */
    public function store(Request $request) {}

    /** FR-26 – detail */
    public function show($id)
    {
        $service = Service::with(['category', 'provider.profile', 'portfolios' => function ($q) {
            $q->where('status_tampil', true)->latest();
        }])->findOrFail($id);

        if ($service->status !== 'aktif' && (!Auth::check() || (int) Auth::id() !== (int) $service->provider_id)) {
            abort(404);
        }

        return view('services.show', compact('service'));
    }

    /** FR-26 – form edit */
    public function edit($id) {}

    /** FR-26 – update */
    public function update(Request $request, $id) {}

    /** FR-26 – hapus */
    public function destroy($id) {}
}
