<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Role;
use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * RegisterController – FR-01
 * Fondasi Bersama Autentikasi (bebas domain email)
 */
class RegisterController extends Controller
{
    public function showRegistrationForm()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $email = strtolower(trim((string) $request->input('email')));

        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'nim'      => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'terms'    => ['accepted'],
        ], [
            'name.required'      => 'Masukkan nama lengkap kamu.',
            'email.required'     => 'Masukkan email kamu.',
            'email.email'        => 'Tulis email lengkap, misalnya nama@email.com.',
            'email.unique'       => 'Email ini sudah terdaftar. Masuk dengan email tersebut.',
            'nim.required'       => 'Masukkan NIM sesuai data kampus.',
            'password.required'  => 'Buat kata sandi untuk akunmu.',
            'password.min'       => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi belum sama.',
            'terms.accepted'     => 'Centang persetujuan Syarat & Ketentuan untuk melanjutkan.',
        ]);

        // Satu akun mahasiswa = penyedia sekaligus pencari jasa
        $roleModel = Role::firstOrCreate(['name' => 'freelancer'], ['display_name' => 'Freelancer Mahasiswa']);

        // Buat User Baru
        $user = User::create([
            'role_id'                     => $roleModel->id,
            'name'                        => $validated['name'],
            'email'                       => $email,
            'password'                    => Hash::make($validated['password']),
            'status'                      => 'active',
            'student_verification_status' => 'unverified',
            'nim'                         => $validated['nim'],
            'university'                  => 'Telkom University',
        ]);

        // Buat Profil Kosong
        Profile::create(['user_id' => $user->id]);

        Auth::login($user);

        return redirect()->route('dashboard')->with('success', 'Akun berhasil dibuat. Selamat datang di SKENA!');
    }
}
