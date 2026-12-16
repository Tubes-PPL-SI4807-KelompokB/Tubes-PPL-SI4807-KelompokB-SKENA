<?php

namespace App\Http\Requests;

use App\Models\WorkProgress;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WorkProgressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'status'      => ['required', Rule::in(WorkProgress::STATUSES)],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status pengerjaan wajib dipilih.',
            'status.in'       => 'Status pengerjaan tidak valid.',
            'description.max' => 'Catatan progres maksimal 1000 karakter.',
        ];
    }
}
