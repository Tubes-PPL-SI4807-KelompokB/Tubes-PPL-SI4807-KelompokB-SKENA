<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * PBI-14: pencari jasa meminta revisi atas hasil yang dikirim penyedia.
 * Otorisasi & sisa kuota revisi dicek di controller.
 */
class RevisionRequest extends FormRequest
{
    /** Cek peran lebih dulu supaya pihak lain mendapat 403, bukan pesan validasi. */
    public function authorize(): bool
    {
        $order = \App\Models\Order::with('service')->find($this->route('order'));

        return $this->user() !== null && ($order === null || (int) $order->seeker_id === (int) $this->user()->id);
    }

    protected function failedAuthorization(): void
    {
        throw new \Illuminate\Auth\Access\AuthorizationException('Hanya pencari jasa pesanan ini yang dapat meminta revisi.');
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'Tuliskan bagian mana yang perlu direvisi agar penyedia bisa memperbaikinya.',
            'reason.min'      => 'Jelaskan revisinya minimal 10 karakter supaya penyedia paham.',
            'reason.max'      => 'Permintaan revisi maksimal 1000 karakter.',
        ];
    }
}
