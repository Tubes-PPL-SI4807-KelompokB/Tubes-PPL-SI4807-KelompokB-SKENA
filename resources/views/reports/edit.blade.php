@extends('layouts.app')

@section('content')
<div class="container py-4">

    <div class="row justify-content-center">
        <div class="col-md-8">

            <div class="card shadow-sm">
                <div class="card-header">
                    <h4>Edit Laporan</h4>
                </div>

                <div class="card-body">

                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('reports.update', $report->id) }}"
                          method="POST">

                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label class="form-label">Jenis Konten</label>

                            <select name="content_type" class="form-select" required>
                                <option value="review" {{ old('content_type', $report->content_type) == 'review' ? 'selected' : '' }}>Review</option>
                                <option value="post" {{ old('content_type', $report->content_type) == 'post' ? 'selected' : '' }}>Post</option>
                                <option value="comment" {{ old('content_type', $report->content_type) == 'comment' ? 'selected' : '' }}>Komentar</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">ID Konten</label>

                            <input type="number" name="content_id"
                                   class="form-control"
                                   value="{{ old('content_id', $report->content_id) }}"
                                   min="1" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Alasan</label>

                            <input type="text" name="reason"
                                   class="form-control"
                                   value="{{ old('reason', $report->reason) }}"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Deskripsi</label>

                            <textarea name="description" class="form-control"
                                      rows="4" required>{{ old('description', $report->description) }}</textarea>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="{{ route('reports.index') }}"
                               class="btn btn-secondary">
                                Kembali
                            </a>

                            <button type="submit" class="btn btn-primary">
                                Simpan Perubahan
                            </button>
                        </div>

                    </form>

                </div>
            </div>

        </div>
    </div>

</div>
@endsection