<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FavoriteRequest extends FormRequest
{
    protected $errorBag = 'favorite';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $isUpdate = $this->isMethod('PUT') || $this->isMethod('PATCH');

        return [
            'service_id' => $isUpdate ? ['sometimes', 'integer', 'exists:services,id'] : [
                'required',
                'integer',
                'exists:services,id',
                Rule::unique('favorites', 'service_id')->where('user_id', $this->user()->id),
            ],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'service_id.required' => 'Pilih jasa yang ingin disimpan.',
            'service_id.exists' => 'Jasa yang dipilih tidak tersedia.',
            'service_id.unique' => 'Jasa ini sudah ada di wishlist kamu.',
            'note.max' => 'Catatan pribadi maksimal 500 karakter.',
        ];
    }
}
