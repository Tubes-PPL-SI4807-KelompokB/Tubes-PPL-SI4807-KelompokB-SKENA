<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validasi pembaruan profil – PBI-01 (FR-07). Hanya pemilik profil. */
class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (int) $this->route('profile') === (int) $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'headline' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:100'],
            'website' => ['nullable', 'url', 'max:255'],
            'instagram' => ['nullable', 'string', 'max:100'],
            'linkedin' => ['nullable', 'string', 'max:100'],
            'hourly_rate' => ['nullable', 'numeric', 'min:0'],
            'university' => ['nullable', 'string', 'max:255'],
            'faculty' => ['nullable', 'string', 'max:255'],
            'major' => ['nullable', 'string', 'max:255'],
            'angkatan' => ['nullable', 'integer', 'between:2000,'.(date('Y') + 1)],
            'is_available' => ['nullable', 'boolean'],
            'nim' => ['nullable', 'string', 'max:50'],
            'ktm' => ['nullable', 'file', 'mimes:jpeg,png,jpg,pdf', 'max:4096'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':Attribute wajib diisi.',
            'max.string' => ':Attribute maksimal :max karakter.',
            'max.file' => ':Attribute maksimal :max KB.',
            'url' => ':Attribute harus berupa URL lengkap (https://...).',
            'numeric' => ':Attribute harus berupa angka.',
            'integer' => ':Attribute harus berupa angka.',
            'min.numeric' => ':Attribute tidak boleh negatif.',
            'between.numeric' => ':Attribute harus antara :min dan :max.',
            'image' => ':Attribute harus berupa gambar.',
            'mimes' => ':Attribute harus berformat :values.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama', 'phone' => 'kontak', 'city' => 'kota', 'hourly_rate' => 'tarif per jam',
            'university' => 'kampus', 'faculty' => 'fakultas', 'major' => 'program studi',
            'ktm' => 'file KTM', 'avatar' => 'foto profil',
        ];
    }
}
