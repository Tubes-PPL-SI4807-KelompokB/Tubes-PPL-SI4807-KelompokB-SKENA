@extends('layouts.app')

@section('title', 'Notifikasi | SKENA')

@section('content')
<div class="container mx-auto px-4 py-6 max-w-5xl">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Notifikasi</h1>
            <p class="text-gray-500 text-sm mt-1">
                Semua informasi dan aktivitas terbaru akunmu.
            </p>
        </div>

        <div class="flex flex-wrap gap-2">

            {{-- Tandai semua dibaca --}}
            <form action="{{ route('notifications.readAll') }}" method="POST">
                @csrf
                @method('PATCH')

                <button type="submit"
                    class="px-4 py-2 rounded-lg border border-blue-500 text-blue-600 hover:bg-blue-50 text-sm font-medium">
                    Tandai Semua Dibaca
                </button>
            </form>

            {{-- Hapus semua yang sudah dibaca --}}
            <form action="{{ route('notifications.destroyRead') }}"
                  method="POST"
                  onsubmit="return confirm('Yakin ingin menghapus semua notifikasi yang sudah dibaca?')">
                @csrf
                @method('DELETE')

                <button type="submit"
                    class="px-4 py-2 rounded-lg bg-red-500 text-white hover:bg-red-600 text-sm font-medium">
                    Hapus yang Sudah Dibaca
                </button>
            </form>

        </div>
    </div>

    {{-- Flash Message --}}
    @if(session('success'))
        <div class="bg-green-100 border border-green-200 text-green-700 p-3 rounded-lg mb-5">
            {{ session('success') }}
        </div>
    @endif

    {{-- Filter Status --}}
    <div class="flex gap-3 border-b mb-4">
        <a href="{{ route('notifications.index', array_merge(request()->except('status', 'page'), ['status' => 'all'])) }}"
            class="pb-3 px-2 text-sm font-medium
            {{ request('status', 'all') === 'all' ? 'border-b-2 border-blue-600 text-blue-600' : 'text-gray-500' }}">
            Semua
        </a>

        <a href="{{ route('notifications.index', array_merge(request()->except('status', 'page'), ['status' => 'unread'])) }}"
            class="pb-3 px-2 text-sm font-medium
            {{ request('status') === 'unread' ? 'border-b-2 border-blue-600 text-blue-600' : 'text-gray-500' }}">
            Belum Dibaca
        </a>
    </div>

    {{-- Filter Jenis --}}
    <form action="{{ route('notifications.index') }}" method="GET" class="mb-6">
        <input type="hidden" name="status" value="{{ request('status', 'all') }}">

        <div class="flex flex-col sm:flex-row gap-3 sm:items-center">
            <label for="type" class="text-sm font-medium text-gray-600">
                Jenis Notifikasi:
            </label>

            <select name="type" id="type"
                onchange="this.form.submit()"
                class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-blue-400">

                <option value="all">Semua Jenis</option>
                <option value="pesanan" @selected(request('type') === 'pesanan')>Pesanan</option>
                <option value="pembayaran" @selected(request('type') === 'pembayaran')>Pembayaran</option>
                <option value="negosiasi" @selected(request('type') === 'negosiasi')>Negosiasi</option>
                <option value="lainnya" @selected(request('type') === 'lainnya')>Lainnya</option>
            </select>
        </div>
    </form>

    {{-- Daftar Notifikasi --}}
    @if($notifications->isEmpty())

        <div class="bg-white border rounded-xl p-10 text-center">
            <div class="text-4xl mb-3">🔔</div>

            <h2 class="font-semibold text-gray-700 text-lg">
                Belum ada notifikasi
            </h2>

            <p class="text-sm text-gray-500 mt-2">
                Notifikasi aktivitas akunmu akan muncul di sini.
            </p>
        </div>

    @else

        @php
            $groups = $notifications->getCollection()->groupBy(function ($notification) {
                if ($notification->created_at->isToday()) {
                    return 'Hari Ini';
                }

                if ($notification->created_at->isYesterday()) {
                    return 'Kemarin';
                }

                return 'Lebih Lama';
            });
        @endphp

        @foreach(['Hari Ini', 'Kemarin', 'Lebih Lama'] as $groupName)

            @if($groups->has($groupName))

                <div class="mb-6">

                    <h2 class="text-sm font-bold text-gray-500 uppercase tracking-wide mb-3">
                        {{ $groupName }}
                    </h2>

                    @foreach($groups[$groupName] as $notification)

                        <div class="border rounded-xl p-4 mb-3 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4
                            {{ $notification->is_read ? 'bg-white' : 'bg-blue-50 border-blue-200' }}">

                            <div class="flex-1">

                                <div class="flex items-center gap-2 flex-wrap">

                                    <h3 class="font-bold text-gray-800">
                                        {{ $notification->title }}
                                    </h3>

                                    @if(!$notification->is_read)
                                        <span class="text-xs bg-blue-100 text-blue-700 px-2 py-1 rounded-full">
                                            Baru
                                        </span>
                                    @else
                                        <span class="text-xs bg-green-100 text-green-700 px-2 py-1 rounded-full">
                                            Sudah dibaca
                                        </span>
                                    @endif

                                </div>

                                <p class="text-gray-600 mt-2 text-sm">
                                    {{ $notification->message }}
                                </p>

                                <p class="text-xs text-gray-400 mt-3">
                                    {{ $notification->created_at->format('d M Y, H:i') }}
                                </p>

                                @if($notification->type)
                                    <span class="inline-block mt-2 text-xs bg-gray-100 text-gray-600 px-2 py-1 rounded">
                                        {{ ucfirst($notification->type) }}
                                    </span>
                                @endif

                            </div>

                            {{-- Tombol Aksi --}}
                            <div class="flex flex-wrap gap-2">

                                @if($notification->url)
                                    <form action="{{ route('notifications.update', $notification->id) }}"
                                          method="POST">
                                        @csrf
                                        @method('PATCH')

                                        <input type="hidden" name="buka" value="1">

                                        <button type="submit"
                                            class="px-3 py-2 text-sm rounded-lg bg-blue-600 text-white hover:bg-blue-700">
                                            Lihat Detail
                                        </button>
                                    </form>
                                @elseif(!$notification->is_read)
                                    <form action="{{ route('notifications.update', $notification->id) }}"
                                          method="POST">
                                        @csrf
                                        @method('PATCH')

                                        <button type="submit"
                                            class="px-3 py-2 text-sm rounded-lg border border-blue-500 text-blue-600 hover:bg-blue-50">
                                            Tandai Dibaca
                                        </button>
                                    </form>
                                @endif

                                {{-- Hapus satu notifikasi --}}
                                <form action="{{ route('notifications.destroy', $notification->id) }}"
                                      method="POST"
                                      onsubmit="return confirm('Yakin ingin menghapus notifikasi ini?')">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit"
                                        class="px-3 py-2 text-sm rounded-lg border border-red-300 text-red-600 hover:bg-red-50">
                                        Hapus
                                    </button>
                                </form>

                            </div>

                        </div>

                    @endforeach

                </div>

            @endif

        @endforeach

    @endif

    {{-- Pagination --}}
    <div class="mt-6">
        {{ $notifications->links() }}
    </div>

</div>
@endsection