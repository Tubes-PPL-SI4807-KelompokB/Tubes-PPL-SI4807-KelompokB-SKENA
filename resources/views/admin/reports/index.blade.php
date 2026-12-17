@extends('layouts.app')

@section('title', 'Manajemen Laporan | SKENA')

@section('content')
<div class="container mx-auto px-4 py-6">

    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-bold">Manajemen Laporan</h1>
            <p class="text-gray-500 mt-1">
                Kelola laporan yang dikirim oleh pengguna SKENA.
            </p>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success mb-4">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger mb-4">
            {{ session('error') }}
        </div>
    @endif

    <div class="bg-white rounded-lg shadow overflow-x-auto">

        <table class="table w-full">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Pelapor</th>
                    <th>Jenis Konten</th>
                    <th>Alasan</th>
                    <th>Tanggal</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($reports as $report)
                    <tr>
                        <td>#{{ $report->id }}</td>

                        <td>
                            {{ $report->user->name ?? 'Pengguna tidak ditemukan' }}
                        </td>

                        <td>
                            {{ ucfirst($report->content_type) }}
                            #{{ $report->content_id }}
                        </td>

                        <td>{{ $report->reason }}</td>

                        <td>
                            {{ $report->created_at->format('d/m/Y H:i') }}
                        </td>

                        <td>
                            @php
                                $statusClass = [
                                    'baru' => 'badge-warning',
                                    'diproses' => 'badge-info',
                                    'selesai' => 'badge-success',
                                ][$report->status] ?? 'badge-secondary';
                            @endphp

                            <span class="badge {{ $statusClass }}">
                                {{ ucfirst($report->status) }}
                            </span>
                        </td>

                        <td>
                            <a href="{{ route('admin.reports.show', $report->id) }}"
                               class="btn btn-sm btn-primary">
                                Detail
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-5">
                            Belum ada laporan masuk.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

    </div>

    <div class="mt-4">
        {{ $reports->links() }}
    </div>

</div>
@endsection
