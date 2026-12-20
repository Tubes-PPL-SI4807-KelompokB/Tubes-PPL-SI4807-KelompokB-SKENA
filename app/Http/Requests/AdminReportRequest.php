<?php

namespace App\Http\Requests;

use App\Models\Report;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** PBI-18: admin memperbarui status penanganan laporan. */
class AdminReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'status'           => ['required', Rule::in([Report::DIPROSES, Report::SELESAI])],
            'resolution_notes' => [Rule::requiredIf($this->input('status') === Report::SELESAI), 'nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required'           => 'Pilih status penanganan.',
            'status.in'                 => 'Status hanya bisa diubah menjadi Diproses atau Selesai.',
            'resolution_notes.required' => 'Tulis hasil tindak lanjut sebelum menandai laporan Selesai.',
            'resolution_notes.max'      => 'Catatan tindak lanjut maksimal 1000 karakter.',
        ];
    }
}
