<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * PBI-16 — validasi form beri/ubah ulasan (modal p16-2).
 * Galat disimpan di bag "review" agar modal terbuka lagi dengan isian lama.
 */
class ReviewRequest extends FormRequest
{
    protected $errorBag = 'review';

    public function authorize(): bool
    {
        return true; // kepemilikan pesanan/ulasan dicek di controller & ReviewPolicy
    }

    public function rules(): array
    {
        return [
            'order_id' => [$this->isMethod('POST') ? 'required' : 'prohibited', 'integer', 'exists:orders,id'],
            'rating'   => ['required', 'integer', 'between:1,5'],
            'comment'  => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'order_id.required' => 'Pilih pesanan yang ingin diulas.',
            'order_id.exists'   => 'Pesanan tidak ditemukan. Muat ulang halaman lalu coba lagi.',
            'rating.required'   => 'Pilih rating 1 sampai 5 bintang.',
            'rating.integer'    => 'Pilih rating 1 sampai 5 bintang.',
            'rating.between'    => 'Pilih rating 1 sampai 5 bintang.',
            'comment.max'       => 'Ulasan maksimal 1.000 karakter.',
        ];
    }
}
