<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SavedSearchRequest extends FormRequest
{
    protected $errorBag = 'savedSearch';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'keyword' => ['nullable', 'string', 'max:255'],
            'filters' => ['nullable', 'array'],
            'filters.category_id' => ['nullable', 'integer', 'exists:service_categories,id'],
            'filters.min_price' => ['nullable', 'numeric', 'min:0'],
            'filters.max_price' => ['nullable', 'numeric', 'min:0', 'gte:filters.min_price'],
            'filters.min_rating' => ['nullable', 'integer', 'between:1,5'],
            'filters.duration' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama pencarian wajib diisi.',
            'name.max' => 'Nama pencarian maksimal 150 karakter.',
            'filters.category_id.exists' => 'Kategori yang dipilih tidak tersedia.',
            'filters.min_price.min' => 'Harga minimum tidak boleh negatif.',
            'filters.max_price.gte' => 'Harga maksimum harus sama atau lebih besar dari harga minimum.',
            'filters.min_rating.between' => 'Rating minimum harus berada di antara 1 sampai 5.',
        ];
    }
}
