@extends('layouts.app')

@section('title', 'Notifikasi — SKENA')

{{-- PBI-17 Manajemen Notifikasi (FR-23): daftar, filter, tandai dibaca, dan hapus notifikasi. --}}
@php
    use App\Models\Notification;

    $statusTabs = ['all' => 'Semua', 'unread' => 'Belum Dibaca'];
    $groupOrder = ['Hari Ini', 'Kemarin', 'Lebih Lama'];

    $groups = $notifications->getCollection()->groupBy(function ($n) {
        $at = $n->created_at->timezone('Asia/Jakarta');

        return $at->isToday() ? 'Hari Ini' : ($at->isYesterday() ? 'Kemarin' : 'Lebih Lama');
    });
@endphp

@section('content')
<div x-data="{ del: null }" @keydown.escape.window="del = null">

    <div class="pt-2 pb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h1 class="m-0 text-headline-lg">Notifikasi</h1>
            <p class="mt-2.5 text-body-md text-on-surface-muted">
                Semua informasi dan aktivitas terbaru akunmu.
                @if($unreadCount)
                    <span class="font-semibold text-on-surface">{{ $unreadCount }} belum dibaca.</span>
                @endif
            </p>
        </div>

        <div class="flex flex-wrap gap-2 self-start sm:self-auto">
            @if($unreadCount)
                <form action="{{ route('notifications.readAll') }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="h-11 px-5 rounded-full bg-primary hover:bg-primary-hover text-white text-[14px] font-bold inline-flex items-center gap-1.5">
                        <span class="msr" style="font-size:18px" aria-hidden="true">done_all</span>
                        Tandai Semua Dibaca
                    </button>
                </form>
            @endif

            @if($readCount)
                <button type="button"
                        @click="del = { title: 'Hapus {{ $readCount }} notifikasi yang sudah dibaca?', desc: 'Notifikasi yang belum dibaca tidak ikut terhapus. Tindakan ini tidak bisa dibatalkan.', action: @js(route('notifications.destroyRead')) }"
                        class="h-11 px-5 rounded-full border border-border bg-white text-on-surface hover:border-secondary text-[14px] font-bold inline-flex items-center gap-1.5">
                    <span class="msr" style="font-size:18px" aria-hidden="true">delete_sweep</span>
                    Hapus yang Sudah Dibaca
                </button>
            @endif
        </div>
    </div>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
        <nav class="flex flex-wrap gap-2" aria-label="Saring status notifikasi">
            @foreach($statusTabs as $key => $label)
                @php $on = $status === $key; @endphp
                <a href="{{ route('notifications.index', array_filter(['status' => $key === 'all' ? null : $key, 'type' => $type])) }}"
                   class="h-10 px-4 rounded-full text-[14px] font-semibold inline-flex items-center gap-1.5 {{ $on ? 'bg-primary text-white' : 'bg-white border border-border text-on-surface hover:border-secondary' }}"
                   @if($on) aria-current="page" @endif>
                    {{ $label }}
                    @if($key === 'unread' && $unreadCount)
                        <span class="text-[12px] {{ $on ? 'text-white/80' : 'text-on-surface-muted' }}">{{ $unreadCount }}</span>
                    @endif
                </a>
            @endforeach
        </nav>

        <form action="{{ route('notifications.index') }}" method="GET">
            @if($status === 'unread')
                <input type="hidden" name="status" value="unread">
            @endif
            <label for="notifType" class="sr-only">Jenis notifikasi</label>
            <select id="notifType" name="type" onchange="this.form.requestSubmit()" class="inp" style="height:40px;width:auto">
                <option value="">Semua jenis</option>
                @foreach(Notification::CATEGORIES as $key => $cat)
                    <option value="{{ $key }}" @selected($type === $key)>{{ $cat['label'] }}</option>
                @endforeach
            </select>
            <noscript><button type="submit" class="ml-2 text-[14px] font-semibold text-primary">Saring</button></noscript>
        </form>
    </div>

    @if(session('success'))
        <div class="mb-4 p-4 rounded-xl bg-success-container text-on-success-container" role="status">
            {{ session('success') }}
        </div>
    @endif

    @if($notifications->isEmpty())
        <div class="min-h-[300px] bg-white border border-border rounded-3xl flex flex-col items-center justify-center text-center gap-2.5 p-8">
            <span class="w-16 h-16 rounded-full bg-tint text-primary grid place-items-center">
                <span class="msr" style="font-size:30px" aria-hidden="true">{{ $filtered ? 'filter_alt_off' : 'notifications' }}</span>
            </span>

            @if($filtered)
                <div class="mt-2 text-[18px] font-semibold">Tidak ada notifikasi yang cocok</div>
                <p class="max-w-[340px] text-[14px] text-on-surface-muted">
                    Coba pilih jenis lain atau lihat semua notifikasimu.
                </p>
                <a href="{{ route('notifications.index') }}" class="mt-1 text-[14px] font-semibold text-primary hover:text-primary-hover">
                    Tampilkan semua notifikasi
                </a>
            @else
                <div class="mt-2 text-[18px] font-semibold">Belum ada notifikasi</div>
                <p class="max-w-[340px] text-[14px] text-on-surface-muted">
                    Kabar tentang request, pembayaran, negosiasi, dan pesan akan muncul di sini.
                </p>
            @endif
        </div>
    @else
        @foreach($groupOrder as $groupName)
            @continue(! $groups->has($groupName))

            <section class="mb-6" aria-labelledby="grp-{{ Str::slug($groupName) }}">
                <h2 id="grp-{{ Str::slug($groupName) }}" class="mb-3 text-label-sm text-on-surface-muted tracking-widest uppercase">
                    {{ $groupName }}
                </h2>

                <ul class="flex flex-col gap-3">
                    @foreach($groups[$groupName] as $n)
                        <li class="border rounded-3xl p-5 flex flex-col sm:flex-row sm:items-start gap-4 {{ $n->is_read ? 'bg-white border-border' : 'bg-tint border-primary/20' }}">
                            <span class="w-11 h-11 rounded-full grid place-items-center shrink-0 {{ $n->is_read ? 'bg-surface text-on-surface-muted' : 'bg-white text-primary' }}">
                                <span class="msr" aria-hidden="true">notifications</span>
                            </span>

                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h3 class="m-0 text-[16px] font-semibold break-words">{{ $n->title }}</h3>
                                    @unless($n->is_read)
                                        <span class="h-6 px-2.5 rounded-full bg-primary text-white text-[12px] font-bold inline-flex items-center">Baru</span>
                                    @endunless
                                </div>

                                <p class="mt-1 text-[14px] text-on-surface-muted break-words">{{ $n->message }}</p>

                                <div class="mt-2 flex flex-wrap items-center gap-2 text-[13px] text-on-surface-muted">
                                    @if($n->type_label)
                                        <span class="h-6 px-2.5 rounded-full bg-white border border-border text-on-surface text-[12px] font-semibold inline-flex items-center">
                                            {{ $n->type_label }}
                                        </span>
                                    @endif
                                    <time datetime="{{ $n->created_at->toIso8601String() }}">
                                        {{ $n->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                                    </time>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 sm:justify-end">
                                @if($n->url)
                                    <form action="{{ route('notifications.update', $n->id) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="buka" value="1">
                                        <button type="submit" class="h-9 px-4 rounded-full bg-primary hover:bg-primary-hover text-white text-[13px] font-bold inline-flex items-center">
                                            Lihat Detail
                                        </button>
                                    </form>
                                @elseif(! $n->is_read)
                                    <form action="{{ route('notifications.update', $n->id) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="h-9 px-4 rounded-full border border-border bg-white text-on-surface hover:border-secondary text-[13px] font-semibold inline-flex items-center">
                                            Tandai Dibaca
                                        </button>
                                    </form>
                                @endif

                                <button type="button"
                                        @click="del = { title: @js('Hapus notifikasi "' . $n->title . '"?'), desc: 'Notifikasi ini akan hilang dari daftarmu dan tidak bisa dikembalikan.', action: @js(route('notifications.destroy', $n->id)) }"
                                        class="h-9 px-3 rounded-full text-error hover:bg-error-container text-[13px] font-semibold inline-flex items-center gap-1"
                                        aria-label="Hapus notifikasi {{ $n->title }}">
                                    <span class="msr" style="font-size:16px" aria-hidden="true">delete</span>
                                    Hapus
                                </button>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach

        <div class="mt-6">
            {{ $notifications->links() }}
        </div>
    @endif

    {{-- Dialog konfirmasi hapus (satu notifikasi atau semua yang sudah dibaca). --}}
    <div x-show="del" x-cloak class="fixed inset-0 z-[52] grid place-items-center p-4" style="background:rgba(15,23,42,0.32)" @click.self="del = null">
        <div x-trap.noscroll.inert="del" role="alertdialog" aria-modal="true" aria-labelledby="delNotifTitle" aria-describedby="delNotifDesc"
             class="w-full max-w-[400px] bg-white rounded-3xl p-6 flex flex-col gap-2">
            <h3 id="delNotifTitle" class="text-[20px] leading-[1.3] font-bold break-words" x-text="del?.title"></h3>
            <p id="delNotifDesc" class="text-[14px] text-on-surface-muted" x-text="del?.desc"></p>

            <form method="POST" :action="del?.action" class="grid grid-cols-2 gap-2.5 mt-3.5">
                @csrf
                @method('DELETE')
                <button type="button" class="h-[46px] rounded-full border border-border bg-white text-on-surface text-[14px] font-bold" @click="del = null">
                    Batal
                </button>
                <button type="submit" class="h-[46px] rounded-full bg-error text-white text-[14px] font-bold" data-loading="Menghapus…">
                    Hapus
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
