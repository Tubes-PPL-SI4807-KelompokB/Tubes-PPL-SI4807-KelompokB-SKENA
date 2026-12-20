{{--
    Layout "lembar" SKENA (DESIGN.md): lembar putih mengambang di atas kanvas gradien,
    header dengan logo di tengah, navigasi lewat drawer kiri dari hamburger.
    Acuan: PPL DESIGN CONSEP/skena-dashboard-v2.html

    Dipakai langsung oleh dashboard, dan lewat layouts.app (halaman PBI, beranda)
    serta layouts.admin (panel admin).

    Slot:
      @section('drawer-nav')  isi menu drawer (bawaan: menu mahasiswa / tamu)
      @section('page-head')   judul halaman di atas konten (opsional)
      @section('content')     isi halaman
--}}
@php
    $authUser = auth()->user();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SKENA')</title>
    <link rel="preload" href="{{ asset('fonts/outfit-400.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/outfit-700.woff2') }}" as="font" type="font/woff2" crossorigin>
    {{-- ?v= berubah setiap file diubah, agar browser tidak memakai CSS/JS lama dari cache --}}
    <link rel="stylesheet" href="{{ asset('css/skena-sheet.css') }}?v={{ filemtime(public_path('css/skena-sheet.css')) }}">
    {{-- Ikon Material Symbols Rounded (sama dengan Claude Design) --}}
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,300,0,0&display=block">
    @stack('styles')
    {{--
        Muat halaman lebih awal saat link di-hover/ditekan agar perpindahan terasa instan (Chromium).
        Dikecualikan: logout, unduhan, chat (membuka chat menandai pesan terbaca), dan link [data-no-prefetch].
    --}}
    <script type="speculationrules">
    {"prefetch":[{"where":{"and":[
        {"href_matches":"/*"},
        {"not":{"href_matches":"/logout"}},
        {"not":{"href_matches":"/messages*"}},
        {"not":{"href_matches":"/*/unduh*"}},
        {"not":{"selector_matches":"[data-no-prefetch], [download], [target=_blank]"}}
    ]},"eagerness":"moderate"}]}
    </script>
</head>
<body>

@include('layouts.partials.sheet-icons')

@if(session('success') || session('error'))
    @php
        $sticky = str_contains((string) session('success'), 'Kata sandi awal');
    @endphp
    <div class="toast {{ session('error') ? 'err' : '' }}" role="status" data-toast @if($sticky) data-sticky @endif>
        <span class="ti msr">{{ session('error') ? 'error' : 'check' }}</span>
        <span>{{ session('success') ?? session('error') }}</span>
        @if($sticky)<button type="button" class="msr text-on-surface-muted" style="font-size:20px" aria-label="Tutup" data-toast-close>close</button>@endif
    </div>
@endif

{{-- DRAWER NAVIGASI (Claude Design: Header.dc.html) --}}
@php
    $navItem = fn ($label, $icon, $href, $on = false, $badge = 0) =>
        '<a class="'.($on ? 'on' : '').'" href="'.e($href).'"'.($on ? ' aria-current="page"' : '').'><span class="msr" aria-hidden="true">'.$icon.'</span>'.e($label)
        .($badge > 0 ? '<em aria-label="'.(int) $badge.' belum dibaca">'.($badge > 99 ? '99+' : (int) $badge).'</em>' : '').'</a>';
@endphp
<div class="scrim" id="scrim"></div>
<aside class="drawer" id="drawer" aria-label="Menu utama" aria-hidden="true">
    <div class="dh">
        <a class="logo" href="{{ route('dashboard') }}">SKENA</a>
        <button class="circ" id="closeDrawer" aria-label="Tutup menu"><span class="msr">close</span></button>
    </div>
    @auth
        @php
            $drawerInitials = collect(preg_split('/\s+/', trim($authUser->name)))->filter()->take(2)
                ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
            $drawerAvatar = $authUser->profile?->avatar ? asset('storage/'.$authUser->profile->avatar) : null;
            [$drawerBadge, $drawerTone] = $authUser->isAdmin()
                ? ['Akses Penuh', 'blue']
                : match ($authUser->student_verification_status) {
                    'verified' => ['Mahasiswa Aktif', 'green'],
                    'pending'  => ['Menunggu Verifikasi', 'amber'],
                    'rejected' => ['Verifikasi Ditolak', 'red'],
                    default    => ['Belum Terverifikasi', 'gray'],
                };
            $drawerRole = match ($authUser->role?->name) {
                'admin'      => 'Administrator',
                'freelancer' => 'Pencari & Penyedia',
                'client'     => 'Pencari Jasa',
                default      => $authUser->role?->display_name ?? '-',
            };
        @endphp
        <a class="dprof" href="{{ route('profile.index') }}" aria-label="Profil {{ $authUser->name }}">
            <span class="dp-top">
                @if($drawerAvatar)
                    <img class="dp-ava" src="{{ $drawerAvatar }}" alt="">
                @else
                    <span class="dp-ava" aria-hidden="true">{{ $drawerInitials }}</span>
                @endif
                <span class="dp-who">
                    <b>{{ $authUser->name }}</b>
                    <span>{{ $authUser->nim ? 'NIM: '.$authUser->nim : $authUser->email }}</span>
                    <i class="dp-badge {{ $drawerTone }}">{{ $drawerBadge }}</i>
                </span>
            </span>
            <span class="dp-role"><small>Peran saat ini</small><em>{{ $drawerRole }}</em></span>
        </a>
    @endauth
    <nav>
        @section('drawer-nav')
            @auth
                @php
                    // Badge Chat: pesan belum dibaca dari lawan bicara di pesanan milik pengguna (PBI-15).
                    $chatUnread = \App\Models\Message::whereNull('read_at')
                        ->where('sender_id', '!=', $authUser->id)
                        ->whereIn('order_id', \App\Models\Order::where('seeker_id', $authUser->id)
                            ->orWhereHas('service', fn ($q) => $q->where('provider_id', $authUser->id))
                            ->select('id'))
                        ->count();
                @endphp
                {!! $navItem('Beranda', 'home', route('dashboard'), request()->routeIs('dashboard')) !!}
                {!! $navItem('Jelajahi Jasa', 'explore', route('home'), request()->routeIs('home', 'services.show')) !!}
                {!! $navItem('Wishlist', 'favorite', route('favorites.index'), request()->routeIs('favorites.*')) !!}
                {!! $navItem('Pencarian Tersimpan', 'bookmark', route('saved-searches.index'), request()->routeIs('saved-searches.*')) !!}

                <span class="grp">Transaksi</span>
                {!! $navItem('Request Saya', 'assignment', route('requests.index'), request()->routeIs('requests.*')) !!}
                {!! $navItem('Pesanan', 'receipt_long', route('orders.index'), request()->routeIs('orders.*')) !!}
                {!! $navItem('Negosiasi Harga', 'handshake', route('negotiations.dashboard'), request()->routeIs('negotiations.*', 'orders.negotiations.*')) !!}
                {!! $navItem('Pembayaran', 'payments', route('payments.index'), request()->routeIs('payments.*')) !!}
                {!! $navItem('Status Pengerjaan', 'pending_actions', route('work-progress.index'), request()->routeIs('work-progress.*')) !!}
                {!! $navItem('Chat', 'chat_bubble', route('messages.index'), request()->routeIs('messages.*'), $chatUnread) !!}
                {!! $navItem('Ulasan', 'reviews', route('reviews.index'), request()->routeIs('reviews.*')) !!}
                {!! $navItem('Laporan Saya', 'flag', route('reports.index'), request()->routeIs('reports.*')) !!}

                <span class="grp">Toko Saya</span>
                {!! $navItem('Jasa Saya', 'storefront', route('services.index'), request()->routeIs('services.index', 'services.create', 'services.edit')) !!}
                {!! $navItem('Skill', 'workspace_premium', route('skills.index'), request()->routeIs('skills.*')) !!}
                {!! $navItem('Portofolio', 'folder_open', route('portfolios.index'), request()->routeIs('portfolios.*')) !!}
                {!! $navItem('Penghasilan', 'trending_up', route('transactions.index'), request()->routeIs('transactions.*')) !!}

                <hr class="sep">
                {!! $navItem('Profil', 'person', route('profile.index'), request()->routeIs('profile.*')) !!}
            @else
                {!! $navItem('Beranda', 'home', route('dashboard'), request()->routeIs('dashboard')) !!}
                {!! $navItem('Jelajahi Jasa', 'search', route('home'), request()->routeIs('home')) !!}
                {!! $navItem('Masuk', 'login', route('login'), request()->routeIs('login')) !!}
                {!! $navItem('Daftar Akun', 'person_add', route('register'), request()->routeIs('register')) !!}
            @endauth
        @show
        @auth
            <form method="POST" action="{{ route('logout') }}" data-confirm-logout>
                @csrf
                <button type="submit"><span class="msr">logout</span>Keluar</button>
            </form>
        @endauth
    </nav>
</aside>

<div class="sheet">

    {{-- TOP BAR --}}
    <header class="topbar">
        <div>
            <button class="circ" id="openDrawer" aria-label="Buka menu" aria-controls="drawer" aria-expanded="false">
                <span class="msr" style="font-size:22px">menu</span>
            </button>
        </div>
        <a class="logo" href="{{ route('dashboard') }}" aria-label="SKENA">SKENA</a>
        <div class="top-right">
            <a class="lnk" href="#">Bantuan</a>
            @auth
                @php
                    // PBI-17: lonceng membaca notifikasi belum dibaca milik pengguna.
                    $bellItems = \App\Models\Notification::where('user_id', $authUser->id)->unread()->latest()->take(5)->get();
                    $unread = $bellItems->count() < 5 ? $bellItems->count() : \App\Models\Notification::where('user_id', $authUser->id)->unread()->count();
                    $initials = collect(preg_split('/\s+/', trim($authUser->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
                    $userMeta = $authUser->isAdmin()
                        ? $authUser->email
                        : (collect([$authUser->major, $authUser->angkatan])->filter()->implode(' · ') ?: $authUser->email);
                @endphp
                <a class="lnk" href="{{ route('notifications.index') }}">Notifikasi</a>
                <div class="menu-wrap">
                    <button class="circ" id="bellBtn" aria-label="Notifikasi" aria-haspopup="true" aria-expanded="false" aria-controls="bellMenu">
                        <span class="msr" style="font-size:21px">notifications</span>
                        @if($unread > 0)<span class="badge">{{ $unread }}</span>@endif
                    </button>
                    <div class="dropdown bell" id="bellMenu">
                        <div class="bh"><b>Notifikasi</b><span>{{ $unread }} belum dibaca</span></div>
                        @forelse($bellItems as $n)
                            <form method="POST" action="{{ route('notifications.update', $n->id) }}" class="bitem">
                                @csrf @method('PATCH')
                                <input type="hidden" name="buka" value="1">
                                <button type="submit"><b>{{ $n->title }}</b><span>{{ \Illuminate\Support\Str::limit($n->message, 90) }}</span><small>{{ $n->created_at?->diffForHumans() }}</small></button>
                            </form>
                        @empty
                            <div class="bempty">Belum ada notifikasi baru.</div>
                        @endforelse
                        <a class="ball" href="{{ route('notifications.index') }}">Lihat Semua</a>
                    </div>
                </div>
                <div class="menu-wrap">
                    <button class="circ ava-btn" id="profileBtn" aria-label="Akun" aria-haspopup="true" aria-expanded="false" aria-controls="profileMenu">{{ $initials }}</button>
                    <div class="dropdown" id="profileMenu">
                        <div class="who">
                            <b>{{ $authUser->name }}</b>
                            <span>{{ $userMeta }}</span>
                        </div>
                        <a href="{{ route('profile.index') }}"><span class="msr">person</span>Profil Saya</a>
                        <form method="POST" action="{{ route('logout') }}" data-confirm-logout>
                            @csrf
                            <button type="submit"><span class="msr">logout</span>Keluar</button>
                        </form>
                    </div>
                </div>
            @endauth
        </div>
    </header>

    <main class="sheet-main">
        @yield('page-head')
        @yield('content')
    </main>

    <footer>
        <span class="logo">SKENA</span>
        <nav>
            <a href="{{ route('dashboard') }}">Tentang</a>
            <a href="#">Syarat &amp; Ketentuan</a>
            <a href="#">Bantuan</a>
        </nav>
        <span>&copy; {{ date('Y') }} SKENA · Skill Exchange Network</span>
    </footer>
</div>

{{-- TIM-B tb-3: konfirmasi keluar (dibuka oleh form[data-confirm-logout]) --}}
@auth
@php
    $logoutAvatar = $authUser->profile?->avatar ? asset('storage/'.$authUser->profile->avatar) : null;
    $logoutMeta = $authUser->isAdmin()
        ? $authUser->email
        : collect([$authUser->nim ? 'NIM '.$authUser->nim : null, $authUser->major])->filter()->implode(' • ');
    // Pesanan yang masih berjalan, sebagai pencari maupun penyedia jasa (PBI-11, hanya dibaca).
    $ongoingOrders = $authUser->isAdmin() ? 0 : \App\Models\Order::whereIn('status', [\App\Models\Order::DIKERJAKAN, \App\Models\Order::REVISI])
        ->where(fn ($q) => $q->where('seeker_id', $authUser->id)
            ->orWhereHas('service', fn ($s) => $s->where('provider_id', $authUser->id)))
        ->count();
@endphp
<div class="dialog-wrap" id="logoutDialog" hidden>
    <div class="dialog logout" role="alertdialog" aria-modal="true" aria-labelledby="logoutTitle" aria-describedby="logoutDesc">
        <span class="di"><svg class="ic" style="width:24px;height:24px" aria-hidden="true"><use href="#i-out"/></svg></span>
        <h2 id="logoutTitle">Yakin Ingin Keluar?</h2>
        <p id="logoutDesc">Kamu bisa masuk lagi kapan saja menggunakan emailmu.</p>

        <div class="lo-card">
            <div class="lo-user">
                @if($logoutAvatar)
                    <img class="lo-ava" src="{{ $logoutAvatar }}" alt="Foto profil {{ $authUser->name }}">
                @else
                    <span class="lo-ava" aria-hidden="true">{{ $initials ?? '' }}</span>
                @endif
                <div class="lo-who">
                    <b>
                        {{ $authUser->name }}
                        @if($authUser->isVerifiedStudent())
                            <svg class="lo-verified" viewBox="0 0 24 24" role="img" aria-label="Mahasiswa terverifikasi"><path fill="currentColor" d="m12 1.5 2.6 1.9 3.2-.1 1 3 2.6 1.9-1 3 1 3-2.6 1.9-1 3-3.2-.1L12 22.5l-2.6-1.9-3.2.1-1-3L2.6 15.8l1-3-1-3 2.6-1.9 1-3 3.2.1z"/><path d="m8.5 12 2.5 2.5 4.5-5" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        @endif
                    </b>
                    @if($logoutMeta)<span>{{ $logoutMeta }}</span>@endif
                    @if($authUser->university)<small>{{ $authUser->university }}</small>@endif
                </div>
            </div>
            @if($ongoingOrders > 0)
                <div class="lo-note">
                    <i class="lo-dot" aria-hidden="true"></i>
                    <span><b>{{ $ongoingOrders }} Pesanan Sedang Berjalan</b> akan tetap aman di sistem.</span>
                </div>
            @endif
        </div>

        <div class="acts">
            <button type="button" class="btn-line" data-cancel>Batal</button>
            <button type="button" class="btn-primary" data-ok>Keluar <span class="msr" aria-hidden="true" style="font-size:18px">arrow_forward</span></button>
        </div>
        <p class="lo-foot"><svg class="ic" style="width:14px;height:14px" aria-hidden="true"><use href="#i-lock"/></svg> Sesi browser di perangkat ini akan ditutup secara aman.</p>
    </div>
</div>
@endauth

<script src="{{ asset('js/skena-sheet.js') }}?v={{ filemtime(public_path('js/skena-sheet.js')) }}" defer></script>
@stack('scripts')
</body>
</html>
