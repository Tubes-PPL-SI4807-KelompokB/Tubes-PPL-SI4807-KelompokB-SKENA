<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi form Jasa (PBI-04)
 */
class ServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'exists:service_categories,id'],
            'judul' => ['required', 'string', 'max:255'],
            'deskripsi' => ['required', 'string'],
            'harga' => ['required', 'numeric', 'min:5000'],
            'durasi' => ['required', 'integer', 'min:1'],
            'status' => ['nullable', 'in:aktif,nonaktif'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required' => 'Kategori jasa wajib dipilih.',
            'category_id.exists' => 'Kategori yang dipilih tidak valid.',
            'judul.required' => 'Judul jasa wajib diisi.',
            'judul.max' => 'Judul jasa maksimal 255 karakter.',
            'deskripsi.required' => 'Deskripsi jasa wajib diisi.',
            'harga.required' => 'Harga jasa wajib diisi.',
            'harga.numeric' => 'Harga harus berupa angka.',
            'harga.min' => 'Harga minimal adalah Rp5.000.',
            'durasi.required' => 'Durasi pengerjaan wajib diisi.',
            'durasi.integer' => 'Durasi harus berupa angka (satuan hari).',
            'durasi.min' => 'Durasi minimal 1 hari.',
        ];
    }
}
