@extends('layouts.app')

@section('content')
<div class="container py-4">

    <div class="row justify-content-center">
        <div class="col-md-8">

            <div class="card shadow-sm">
                <div class="card-header">
                    <h4 class="mb-0">Buat Laporan</h4>
                </div>

                <div class="card-body">

                    @if(session('success'))
                        <div class="alert alert-success">
                            {{ session('success') }}
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('reports.store') }}" method="POST">
                        @csrf

                        <div class="mb-3">
                            <label for="content_type" class="form-label">
                                Jenis Konten
                            </label>

                            <select name="content_type" id="content_type"
                                class="form-select" required>
                                <option value="">Pilih jenis konten</option>
                                <option value="review" {{ old('content_type') == 'review' ? 'selected' : '' }}>Review</option>
                                <option value="post" {{ old('content_type') == 'post' ? 'selected' : '' }}>Post</option>
                                <option value="comment" {{ old('content_type') == 'comment' ? 'selected' : '' }}>Komentar</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="content_id" class="form-label">
                                ID Konten
                            </label>

                            <input type="number" name="content_id" id="content_id"
                                class="form-control" value="{{ old('content_id') }}"
                                min="1" required>
                        </div>

                        <div class="mb-3">
                            <label for="reason" class="form-label">
                                Alasan Laporan
                            </label>

                            <input type="text" name="reason" id="reason"
                                class="form-control" value="{{ old('reason') }}"
                                placeholder="Masukkan alasan laporan" required>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">
                                Deskripsi
                            </label>

                            <textarea name="description" id="description"
                                class="form-control" rows="4"
                                placeholder="Jelaskan alasan laporan secara detail"
                                required>{{ old('description') }}</textarea>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="{{ route('reports.index') }}"
                                class="btn btn-secondary">
                                Kembali
                            </a>

                            <button type="submit" class="btn btn-primary">
                                Kirim Laporan
                            </button>
                        </div>

                    </form>

                </div>
            </div>

        </div>
    </div>

</div>
@endsection