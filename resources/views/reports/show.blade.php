@extends('layouts.app')

@section('content')
<div class="container py-4">

    <div class="row justify-content-center">
        <div class="col-md-8">

            <div class="card shadow-sm">

                <div class="card-header d-flex justify-content-between">
                    <h4>Detail Laporan</h4>

                    <span class="badge
                        {{ $report->status == 'selesai' ? 'bg-success' :
                           ($report->status == 'diproses' ? 'bg-info' : 'bg-warning text-dark') }}">
                        {{ ucfirst($report->status) }}
                    </span>
                </div>

                <div class="card-body">

                    <div class="mb-3">
                        <label class="text-muted">ID Laporan</label>
                        <p>#{{ $report->id }}</p>
                    </div>

                    <div class="mb-3">
                        <label class="text-muted">Jenis Konten</label>
                        <p>{{ $report->content_type }}</p>
                    </div>

                    <div class="mb-3">
                        <label class="text-muted">ID Konten</label>
                        <p>{{ $report->content_id }}</p>
                    </div>

                    <div class="mb-3">
                        <label class="text-muted">Alasan</label>
                        <p>{{ $report->reason }}</p>
                    </div>

                    <div class="mb-3">
                        <label class="text-muted">Deskripsi</label>
                        <p>{{ $report->description }}</p>
                    </div>

                    <div class="mb-3">
                        <label class="text-muted">Tanggal Laporan</label>
                        <p>{{ $report->created_at->format('d M Y H:i') }}</p>
                    </div>

                    <div class="mb-3">
                        <label class="text-muted">Terakhir Diperbarui</label>
                        <p>{{ $report->updated_at->format('d M Y H:i') }}</p>
                    </div>

                    <div class="d-flex justify-content-between">

                        <a href="{{ route('reports.index') }}"
                           class="btn btn-secondary">
                            Kembali
                        </a>

                        <a href="{{ route('reports.edit', $report->id) }}"
                           class="btn btn-warning">
                            Edit Laporan
                        </a>

                    </div>

                </div>
            </div>

        </div>
    </div>

</div>
@endsection