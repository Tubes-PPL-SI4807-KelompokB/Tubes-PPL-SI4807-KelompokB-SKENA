<?php

namespace App\Http\Requests;

use App\Models\ModerasiKonten;
use App\Models\Report;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** PBI-18: validasi buat & ubah laporan oleh pelapor. */
class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'content_type' => ['required', Rule::in(array_keys(ModerasiKonten::TYPES))],
            'content_id'   => ['required', 'integer', 'min:1'],
            'reason'       => ['required', 'string', Rule::in(Report::REASONS)],
            'description'  => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->hasAny(['content_type', 'content_id'])) {
                    return;
                }

                $type = $this->input('content_type');
                $id   = (int) $this->input('content_id');
                [$label, $class] = ModerasiKonten::TYPES[$type];

                if (! $class::whereKey($id)->exists()) {
                    $validator->errors()->add('content_id', "{$label} #{$id} tidak ditemukan. Periksa kembali ID kontennya.");

                    return;
                }

                // Satu pelapor cukup punya satu laporan aktif untuk konten yang sama.
                $current = $this->route('report');
                $duplicate = Report::ownedBy($this->user()->id)
                    ->where('content_type', $type)
                    ->where('content_id', $id)
                    ->whereIn('status', [Report::BARU, Report::DIPROSES, 'pending'])
                    ->when($current, fn ($q) => $q->whereKeyNot(is_object($current) ? $current->getKey() : $current))
                    ->exists();

                if ($duplicate) {
                    $validator->errors()->add('content_id', "Kamu sudah melaporkan {$label} #{$id} dan laporannya masih ditinjau admin.");
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'content_type.required' => 'Pilih jenis konten yang dilaporkan.',
            'content_type.in'       => 'Jenis konten tidak dikenal. Pilih Jasa, Portofolio, atau Ulasan.',
            'content_id.required'   => 'Isi ID konten yang dilaporkan.',
            'content_id.integer'    => 'ID konten harus berupa angka.',
            'content_id.min'        => 'ID konten harus berupa angka.',
            'reason.required'       => 'Pilih alasan laporan.',
            'reason.in'             => 'Pilih salah satu alasan yang tersedia.',
            'description.required'  => 'Ceritakan masalahnya agar admin bisa menindaklanjuti.',
            'description.min'       => 'Jelaskan masalahnya minimal 10 karakter.',
            'description.max'       => 'Penjelasan maksimal 2000 karakter.',
        ];
    }
}
