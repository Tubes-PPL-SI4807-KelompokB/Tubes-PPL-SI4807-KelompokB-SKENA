<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * LoginController – FR-02
 * Fondasi Bersama Autentikasi
 */
class LoginController extends Controller
{
    /** Akun demo dari UserSeeder untuk login cepat. Admin & akun pending hanya di lokal. */
    public const DEMO_ACCOUNTS = [
        'klien'    => ['label' => 'Klien',         'icon' => 'person_search',        'email' => 'rizal@student.telkomuniversity.ac.id'],
        'penyedia' => ['label' => 'Penyedia Jasa', 'icon' => 'storefront',           'email' => 'earliyanza@student.telkomuniversity.ac.id'],
        'admin'    => ['label' => 'Admin',         'icon' => 'admin_panel_settings', 'email' => 'admin@skena.id', 'local' => true],
        'pending'  => ['label' => 'Mahasiswa (pending)', 'icon' => 'school',        'email' => 'dinda@student.telkomuniversity.ac.id', 'local' => true],
    ];

    public function showLoginForm()
    {
        return view('auth.login', ['demoAccounts' => self::demoAccounts()]);
    }

    /** Akun login cepat yang boleh dipakai di lingkungan ini (kosong bila fitur mati). */
    public static function demoAccounts(): array
    {
        $local = app()->environment('local');

        if (! $local && ! config('skena.demo_login')) {
            return [];
        }

        return array_filter(self::DEMO_ACCOUNTS, fn ($akun) => $local || empty($akun['local']));
    }

    /** Login cepat ke akun demo tanpa mengetik email & kata sandi. */
    public function demoLogin(Request $request, string $peran)
    {
        $akun = self::demoAccounts()[$peran] ?? abort(404);
        $user = User::where('email', $akun['email'])->first();

        if (! $user || $user->status !== 'active') {
            return back()->withErrors([
                'email' => 'Akun demo ' . $akun['label'] . ' belum tersedia. Masuk dengan email dan kata sandi, atau minta admin menjalankan seeder.',
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard')->with('success', 'Masuk sebagai akun demo Admin.');
        }

        return redirect()->route('dashboard')->with('success', 'Masuk sebagai akun demo ' . $akun['label'] . ' (' . $user->name . ').');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $user = Auth::user();

            // Cek status banned/inactive (TIM-E: akun nonaktif tidak bisa masuk)
            if ($user->status !== 'active') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'Akun kamu sedang dinonaktifkan oleh admin. Hubungi dukungan SKENA untuk mengaktifkannya kembali.',
                ])->onlyInput('email');
            }

            $request->session()->regenerate();

            // Role-based redirect
            if ($user->isAdmin()) {
                return redirect()->intended(route('admin.dashboard'))->with('success', 'Selamat datang kembali, Administrator!');
            }

            return redirect()->intended(route('dashboard'))->with('success', 'Selamat datang kembali di SKENA, ' . $user->name . '!');
        }

        return back()->withErrors([
            'email' => 'Email atau kata sandi belum cocok.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda berhasil keluar dari akun.');
    }
}
