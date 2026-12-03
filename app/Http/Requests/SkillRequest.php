<?php

namespace App\Http\Requests;

use App\Models\Skill;
use App\Models\UserSkill;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * PBI-02 Manajemen Skill — validasi form tambah/ubah skill (slide-over p02-2).
 * Galat disimpan di bag "skill" agar slide-over terbuka lagi dengan isian lama.
 */
class SkillRequest extends FormRequest
{
    protected $errorBag = 'skill';

    public function authorize(): bool
    {
        return true; // kepemilikan skill dicek di UserSkillPolicy lewat controller
    }

    public function rules(): array
    {
        return [
            'name'              => ['required', 'string', 'max:100'],
            'category'          => ['required', Rule::in(Skill::CATEGORIES)],
            'proficiency'       => ['required', Rule::in(array_keys(UserSkill::LEVELS))],
            'experience_amount' => ['required', 'integer', 'min:0', 'max:99'],
            'experience_unit'   => ['required', Rule::in(['bulan', 'tahun'])],
            'proof'             => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'is_featured'       => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'              => 'Nama skill wajib diisi.',
            'name.max'                   => 'Nama skill maksimal 100 karakter.',
            'category.required'          => 'Pilih kategori skill.',
            'category.in'                => 'Pilih salah satu kategori yang tersedia.',
            'proficiency.required'       => 'Pilih tingkat kemahiran.',
            'proficiency.in'             => 'Pilih Pemula, Menengah, atau Mahir.',
            'experience_amount.required' => 'Isi lama pengalaman, tulis 0 jika baru mulai.',
            'experience_amount.integer'  => 'Lama pengalaman harus berupa angka bulat.',
            'experience_amount.min'      => 'Lama pengalaman tidak boleh negatif.',
            'experience_amount.max'      => 'Lama pengalaman maksimal 99.',
            'experience_unit.in'         => 'Pilih satuan Bulan atau Tahun.',
            'proof.mimes'                => 'Bukti keahlian harus berformat PDF, JPG, atau PNG.',
            'proof.max'                  => 'Ukuran bukti keahlian maksimal 2 MB. Perkecil berkas lalu unggah lagi.',
            'proof.uploaded'             => 'Bukti keahlian gagal diunggah. Coba berkas lain maksimal 2 MB.',
        ];
    }

    /** Satu mahasiswa tidak boleh punya skill yang sama (nama + kategori) dua kali. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->hasAny(['name', 'category'])) {
                    return;
                }

                $skill = Skill::where('category', $this->input('category'))
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower(Skill::normalizeName((string) $this->input('name')))])
                    ->first();

                $current = $this->route('skill');
                $taken = $skill && UserSkill::where('user_id', $this->user()->id)
                    ->where('skill_id', $skill->id)
                    ->when($current, fn ($q) => $q->whereKeyNot($current->id))
                    ->exists();

                if ($taken) {
                    $validator->errors()->add('name', 'Skill ini sudah ada di daftarmu. Ubah skill yang sudah ada atau pakai nama lain.');
                }
            },
        ];
    }

    /** Lama pengalaman dalam bulan. */
    public function experienceMonths(): int
    {
        $amount = (int) $this->validated('experience_amount');

        return $this->validated('experience_unit') === 'tahun' ? $amount * 12 : $amount;
    }
}
