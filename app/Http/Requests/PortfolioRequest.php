<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Validasi form Portfolio (PBI-06)
 * Sesuai Mockup Gambar 4.5.7: JPG, PNG, atau PDF - maks. 5 MB, atau tautan eksternal.
 */
class PortfolioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $serviceRule = Auth::check()
            ? Rule::exists('services', 'id')->where('provider_id', Auth::id())
            : 'exists:services,id';

        return [
            'judul' => ['required', 'string', 'max:255'],
            'service_id' => ['nullable', $serviceRule],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'berkas' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'], // 5MB
            'tautan_eksternal' => ['nullable', 'url', 'max:500'],
            'status_tampil' => ['nullable', 'boolean'],
            'hapus_berkas' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'judul.required' => 'Judul karya wajib diisi.',
            'judul.max' => 'Judul karya maksimal 255 karakter.',
            'service_id.exists' => 'Jasa yang dipilih tidak valid atau bukan milik Anda.',
            'berkas.mimes' => 'Berkas harus berformat JPG, PNG, atau PDF.',
            'berkas.max' => 'Ukuran berkas maksimal 5 MB.',
            'tautan_eksternal.url' => 'Format tautan eksternal harus berupa URL valid (contoh: https://...).',
        ];
    }
}
