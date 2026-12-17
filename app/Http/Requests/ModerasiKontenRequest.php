<?php

namespace App\Http\Requests;

use App\Models\ModerasiKonten;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validasi tambah/ubah keputusan moderasi – PBI-03 (FR-09). Hanya admin.
 * Saat mengubah, jenis & ID konten dikunci; yang bisa diubah hanya status, alasan, dan laporan terkait.
 */
class ModerasiKontenRequest extends FormRequest
{
    /** Error di bag terpisah agar slide-over terbuka lagi setelah gagal simpan. */
    protected $errorBag = 'moderasi';

    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'reason'    => trim((string) $this->input('reason')) ?: null,
            'report_id' => $this->input('report_id') ?: null,
        ]);
    }

    private function isUpdate(): bool
    {
        return $this->route('moderasi') !== null;
    }

    public function rules(): array
    {
        $creating = ! $this->isUpdate();

        return [
            'content_type' => [Rule::requiredIf($creating), Rule::in(array_keys(ModerasiKonten::TYPES))],
            'content_id'   => [Rule::requiredIf($creating), 'integer', 'min:1'],
            'status'       => ['required', Rule::in(ModerasiKonten::STATUSES)],
            'reason'       => [
                Rule::requiredIf(fn () => in_array($this->input('status'), [ModerasiKonten::DISEMBUNYIKAN, ModerasiKonten::DIHAPUS], true)),
                'nullable', 'string', 'max:500',
            ],
            'report_id'    => ['nullable', 'integer', Rule::exists('reports', 'id')],
        ];
    }

    /** Konten yang dipilih harus benar-benar ada. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->isUpdate() || $validator->errors()->hasAny(['content_type', 'content_id'])) {
                    return;
                }

                [, $class] = ModerasiKonten::TYPES[$this->input('content_type')];

                if (! $class::whereKey((int) $this->input('content_id'))->exists()) {
                    $label = ModerasiKonten::TYPES[$this->input('content_type')][0];
                    $validator->errors()->add('content_id', "{$label} dengan ID {$this->input('content_id')} tidak ditemukan. Periksa lagi ID-nya.");
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'content_type.required' => 'Pilih jenis konten yang dimoderasi.',
            'content_type.in'       => 'Jenis konten tidak dikenal. Pilih Jasa, Portofolio, atau Ulasan.',
            'content_id.required'   => 'Masukkan ID konten yang dimoderasi.',
            'content_id.integer'    => 'ID konten berupa angka, misalnya 12.',
            'content_id.min'        => 'ID konten berupa angka, misalnya 12.',
            'status.required'       => 'Pilih keputusan moderasi.',
            'status.in'             => 'Pilih Tampil, Disembunyikan, atau Dihapus.',
            'reason.required'       => 'Tulis alasan saat menyembunyikan atau menghapus konten, agar pemilik konten paham.',
            'reason.max'            => 'Alasan maksimal 500 karakter.',
            'report_id.exists'      => 'Laporan yang dipilih tidak ditemukan. Pilih laporan lain atau kosongkan.',
        ];
    }
}
