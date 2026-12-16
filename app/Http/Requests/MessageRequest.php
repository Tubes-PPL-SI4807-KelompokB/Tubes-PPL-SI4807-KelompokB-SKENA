<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'message'  => ['required', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'order_id.required' => 'Pesanan tujuan wajib dipilih.',
            'order_id.exists'   => 'Pesanan tidak ditemukan.',
            'message.required'  => 'Pesan tidak boleh kosong.',
            'message.max'       => 'Pesan maksimal 2000 karakter.',
        ];
    }
}
