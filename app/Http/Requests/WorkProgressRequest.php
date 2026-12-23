<?php

namespace App\Http\Requests;

use App\Models\WorkProgress;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WorkProgressRequest extends FormRequest
{
    /** Cek peran lebih dulu supaya pihak lain mendapat 403, bukan pesan validasi. */
    public function authorize(): bool
    {
        $order = \App\Models\Order::with('service')->find($this->route('work_progress'));

        return $this->user() !== null && ($order === null || $this->user()->isAdmin() || $order->isProvider($this->user()));
    }

    protected function failedAuthorization(): void
    {
        throw new \Illuminate\Auth\Access\AuthorizationException('Hanya penyedia jasa terkait yang dapat memperbarui status pengerjaan.');
    }

    public function rules(): array
    {
        return [
            'status'      => ['required', Rule::in(WorkProgress::PROVIDER_STATUSES)],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status pengerjaan wajib dipilih.',
            'status.in'       => 'Pilih Menunggu atau Dikerjakan. Untuk menyerahkan hasil, gunakan Kirim Hasil.',
            'description.max' => 'Catatan progres maksimal 1000 karakter.',
        ];
    }
}
