{{--
    Panel brand kiri halaman masuk (TIM-B tb-1, FR-02).
    Jumlah mahasiswa aktif dihitung dari akun yang sudah terverifikasi (hanya baca).
--}}
@php
    $activeStudents = \App\Models\User::where('student_verification_status', 'verified')->count();
@endphp
<div class="hidden lg:flex relative flex-col rounded-[28px] overflow-hidden text-white px-12 pt-14 pb-10 min-h-[640px]"
     style="background:linear-gradient(160deg,#9CC3E0 0%,#5B8DB4 45%,#3F6F96 100%)">
    {{-- cahaya lembut di pojok kanan atas --}}
    <span class="pointer-events-none absolute -top-24 -right-24 w-72 h-72 rounded-full bg-white/10 blur-2xl" aria-hidden="true"></span>

    <div class="relative">
        <span class="inline-flex items-center gap-2 h-7 px-3.5 rounded-full bg-white/15 border border-white/20 text-[11px] font-bold tracking-[0.12em]">
            <span class="w-1.5 h-1.5 rounded-full bg-white" aria-hidden="true"></span>SELAMAT DATANG KEMBALI
        </span>

        <h1 class="mt-6 text-[52px] leading-[1.06] tracking-[-0.03em] font-bold">Masuk &amp;<br>Lanjutkan<br>Kolaborasi<br>Kampus</h1>

        <p class="mt-5 max-w-[400px] text-[15px] leading-[1.6] text-white/90">
            Akses ratusan jasa tugas, desain, tutor, dan proyek mahasiswa dari berbagai kampus tepercaya.
        </p>

        <ul class="mt-7 flex flex-col items-start gap-2.5">
            @foreach([['verified_user', 'Akses Instan & Aman'], ['account_balance', 'Terverifikasi Email Kampus'], ['swap_horiz', 'Satu Akun Dua Peran']] as [$ic, $label])
                <li class="h-9 px-4 rounded-full bg-white/15 border border-white/20 flex items-center gap-2 text-[13px] font-semibold">
                    <span class="msr" style="font-size:17px" aria-hidden="true">{{ $ic }}</span>{{ $label }}
                </li>
            @endforeach
        </ul>
    </div>

    {{-- lengkung dekoratif + kartu komunitas --}}
    <div class="relative mt-auto pt-12">
        <svg class="absolute left-0 right-0 top-0 w-full h-12 text-white/15" viewBox="0 0 400 48" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0 28 Q200 0 400 28 L400 48 L0 48 Z" fill="currentColor"/>
        </svg>
        <div class="relative flex items-center gap-3.5 px-4 py-3.5 rounded-[18px] bg-white/15 border border-white/25 backdrop-blur-sm">
            <span class="flex -space-x-2.5 flex-none" aria-hidden="true">
                @foreach(['school', 'palette', 'code'] as $ic)
                    <span class="w-9 h-9 rounded-full bg-tint text-primary border-2 border-white grid place-items-center">
                        <span class="msr" style="font-size:17px">{{ $ic }}</span>
                    </span>
                @endforeach
            </span>
            <span class="min-w-0">
                <b class="block text-[14px] leading-[1.3]">{{ number_format($activeStudents, 0, ',', '.') }} Mahasiswa Aktif</b>
                <span class="block text-[12px] leading-[1.4] text-white/85 truncate">Bergabung bersama di ekosistem SKENA</span>
            </span>
        </div>
    </div>
</div>
