@extends('layouts.app')

@section('content')

<div class="container">

    <h2>Ulasan</h2>

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

    <h4>Ulasan yang Perlu Diberikan</h4>

    @forelse($completedOrders as $order)
        <div class="card p-3 mb-3">

            <h5>
                {{ $order->service->judul ?? 'Nama Jasa' }}
            </h5>

            <form action="{{ route('reviews.store') }}" method="POST">
                @csrf

                <input type="hidden"
                       name="order_id"
                       value="{{ $order->id }}">

                <label>Rating</label>

                <select name="rating" class="form-control" required>
                    <option value="">Pilih Rating</option>
                    @for($i = 1; $i <= 5; $i++)
                        <option value="{{ $i }}">{{ $i }} Bintang</option>
                    @endfor
                </select>

                <label class="mt-2">Komentar</label>

                <textarea name="comment"
                          class="form-control"
                          placeholder="Tulis ulasan..."
                ></textarea>

                <button type="submit" class="btn btn-primary mt-3">
                    Kirim Ulasan
                </button>
            </form>

        </div>
    @empty
        <p>Belum ada pesanan yang perlu diberi ulasan.</p>
    @endforelse

    <hr>

    <h4>Ulasan Saya</h4>

    @forelse($myReviews as $review)
        <div class="card p-3 mb-3">

            <h5>{{ $review->order->service->judul ?? 'Nama Jasa' }}</h5>

            <p>Rating: {{ $review->rating }}/5</p>

            <p>{{ $review->comment }}</p>

            <form action="{{ route('reviews.update', $review->id) }}"
                  method="POST">
                @csrf
                @method('PUT')

                <select name="rating" class="form-control mb-2" required>
                    @for($i = 1; $i <= 5; $i++)
                        <option value="{{ $i }}"
                            {{ $review->rating == $i ? 'selected' : '' }}>
                            {{ $i }} Bintang
                        </option>
                    @endfor
                </select>

                <textarea name="comment"
                          class="form-control mb-2">{{ $review->comment }}</textarea>

                <button class="btn btn-warning">
                    Edit Ulasan
                </button>
            </form>

            <form action="{{ route('reviews.destroy', $review->id) }}"
                  method="POST"
                  class="mt-2">
                @csrf
                @method('DELETE')

                <button class="btn btn-danger"
                        onclick="return confirm('Hapus ulasan ini?')">
                    Hapus
                </button>
            </form>

        </div>
    @empty
        <p>Belum ada ulasan yang kamu berikan.</p>
    @endforelse

    <hr>

    <h4>Ulasan Diterima</h4>

    <h5>Rata-rata Rating: {{ number_format($averageRating, 1) }}/5</h5>

    @foreach($ratingCounts as $rating => $count)
        <p>{{ $rating }} Bintang: {{ $count }} ulasan</p>
    @endforeach

    @forelse($receivedReviews as $review)
        <div class="card p-3 mb-3">

            <h5>{{ $review->reviewer->name ?? 'Pengguna' }}</h5>

            <p>Rating: {{ $review->rating }}/5</p>

            <p>{{ $review->comment }}</p>

            <small>{{ $review->created_at->format('d M Y') }}</small>

        </div>
    @empty
        <p>Belum ada ulasan yang diterima.</p>
    @endforelse

</div>

@endsection
