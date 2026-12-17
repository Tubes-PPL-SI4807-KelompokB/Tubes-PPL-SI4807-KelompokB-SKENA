<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fondasi Bersama (FR-02) — akun yang KTM-nya masih ditinjau atau ditolak admin tidak boleh
 * bertransaksi. Email tidak perlu diverifikasi; halaman lihat-saja dan admin selalu lolos.
 */
class EnsureVerifiedStudent
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $status = $user?->student_verification_status;

        if (! $user || $user->isAdmin() || ! in_array($status, ['pending', 'rejected'], true)) {
            return $next($request);
        }

        $message = $status === 'pending'
            ? 'Akunmu masih menunggu verifikasi admin. Setelah diverifikasi, kamu bisa memesan dan menawarkan jasa.'
            : 'Verifikasi KTM-mu ditolak. Unggah ulang KTM di halaman Profil agar bisa memesan atau menawarkan jasa.';

        return $request->isMethod('GET')
            ? redirect()->route('dashboard')->with('error', $message)
            : back()->with('error', $message);
    }
}
