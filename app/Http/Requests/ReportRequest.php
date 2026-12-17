<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'content_type' => 'required|string|max:100',
            'content_id' => 'required|integer|min:1',
            'reason' => 'required|string|max:255',
            'description' => 'required|string|max:2000',
        ];
    }
}