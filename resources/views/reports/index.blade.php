@extends('layouts.app')

@section('content')
<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3>Riwayat Laporan</h3>
            <p class="text-muted">Daftar laporan yang telah kamu kirim.</p>
        </div>

        <a href="{{ route('reports.create') }}" class="btn btn-primary">
            + Buat Laporan
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    <div class="card shadow-sm">
        <div class="card-body">

            @forelse($reports as $report)
                <div class="border-bottom py-3">
                    <div class="d-flex justify-content-between">

                        <div>
                            <h5>{{ $report->reason }}</h5>

                            <p class="text-muted mb-1">
                                Jenis: {{ $report->content_type }}
                                | ID Konten: {{ $report->content_id }}
                            </p>

                            <small>
                                Dikirim:
                                {{ $report->created_at->format('d M Y H:i') }}
                            </small>
                        </div>

                        <div class="text-end">
                            @php
                                $statusClass = [
                                    'baru' => 'bg-warning text-dark',
                                    'diproses' => 'bg-info text-dark',
                                    'selesai' => 'bg-success',
                                ][$report->status] ?? 'bg-secondary';
                            @endphp

                            <span class="badge {{ $statusClass }}">
                                {{ ucfirst($report->status) }}
                            </span>

                            <div class="mt-2">
                                <a href="{{ route('reports.show', $report->id) }}"
                                   class="btn btn-sm btn-outline-primary">
                                    Detail
                                </a>

                                <a href="{{ route('reports.edit', $report->id) }}"
                                   class="btn btn-sm btn-outline-warning">
                                    Edit
                                </a>

                                <form action="{{ route('reports.destroy', $report->id) }}"
                                      method="POST" class="d-inline"
                                      onsubmit="return confirm('Yakin ingin menghapus laporan ini?')">
                                    @csrf
                                    @method('DELETE')

                                    <button class="btn btn-sm btn-outline-danger">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>

                    </div>
                </div>
            @empty
                <div class="text-center py-5">
                    <h5>Belum Ada Laporan</h5>
                    <p class="text-muted">Kamu belum pernah mengirim laporan.</p>

                    <a href="{{ route('reports.create') }}" class="btn btn-primary">
                        Buat Laporan
                    </a>
                </div>
            @endforelse

            <div class="mt-3">
                {{ $reports->links() }}
            </div>

        </div>
    </div>

</div>
@endsection
