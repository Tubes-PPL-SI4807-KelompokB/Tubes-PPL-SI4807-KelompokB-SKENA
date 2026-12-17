<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Models\Profile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * ProfileController – PBI-01
 * PIC: Earliyanza
 */
class ProfileController extends Controller
{
    /** PBI-01 – Tampilkan Profil Pengguna */
    public function index()
    {
        $user = Auth::user()->load([
            'role', 'profile', 'experiences',
            'userSkills' => fn ($q) => $q->featured()->with('skill')->latest('updated_at'), // PBI-02: skill unggulan
        ]);

        return view('profile.index', compact('user'));
    }

    /** PBI-01 – Form Edit Profil: form sekarang menyatu dengan halaman profil */
    public function edit($id)
    {
        return redirect()->route('profile.index');
    }

    /** PBI-01 – Simpan Pembaruan Profil */
    public function update(UpdateProfileRequest $request)
    {
        $user = $request->user();

        $user->update($this->accountData($request));
        Profile::updateOrCreate(['user_id' => $user->id], $this->profileData($request));

        return redirect()->route('profile.index')->with('success', 'Profil berhasil diperbarui');
    }

    /** Kolom tabel users yang dikirim form, termasuk KTM baru bila ada. */
    private function accountData(UpdateProfileRequest $request): array
    {
        $data = ['name' => $request->validated('name')]
            + $this->sentFields($request, ['phone', 'university', 'major', 'angkatan', 'nim', 'faculty']);

        if ($request->hasFile('ktm')) {
            $data['ktm_path'] = $request->file('ktm')->store('ktm', 'public');
            $data['student_verification_status'] = 'pending';
            $data['verification_notes'] = 'KTM baru telah diunggah dan sedang ditinjau.';
        }

        return $data;
    }

    /** Kolom tabel profiles: isian teks, toggle "Terima Pesanan", dan foto profil. */
    private function profileData(UpdateProfileRequest $request): array
    {
        $data = $this->sentFields($request, ['headline', 'bio', 'city', 'website', 'instagram', 'linkedin', 'hourly_rate']);

        if ($request->exists('is_available')) {
            $data['is_available'] = $request->boolean('is_available');
        }

        if ($request->hasFile('avatar')) {
            $data['avatar'] = $this->replaceAvatar($request);
        }

        return $data;
    }

    /**
     * Hanya kolom yang dikirim form yang diperbarui (form desain PBI-01 tidak memuat
     * headline/kota/website/tarif/fakultas/NIM, jadi data lama itu tetap utuh).
     */
    private function sentFields(UpdateProfileRequest $request, array $keys): array
    {
        return collect($keys)
            ->filter(fn (string $key) => $request->exists($key))
            ->mapWithKeys(fn (string $key) => [$key => $request->validated($key)])
            ->all();
    }

    private function replaceAvatar(UpdateProfileRequest $request): string
    {
        $old = $request->user()->profile?->avatar;
        $path = $request->file('avatar')->store('avatars', 'public');

        if ($old) {
            Storage::disk('public')->delete($old);
        }

        return $path;
    }
}
