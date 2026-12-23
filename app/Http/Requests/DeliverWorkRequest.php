<?php

namespace App\Http\Requests;

use App\Models\WorkProgress;
use Illuminate\Foundation\Http\FormRequest;

/**
 * PBI-14: penyedia mengirim hasil pekerjaan untuk ditinjau pencari jasa.
 * Otorisasi (penyedia pesanan & pembayaran lunas) dicek di controller.
 */
class DeliverWorkRequest extends FormRequest
{
    /** Cek peran lebih dulu supaya pihak lain mendapat 403, bukan pesan validasi. */
    public function authorize(): bool
    {
        $order = \App\Models\Order::with('service')->find($this->route('order'));

        return $this->user() !== null && ($order === null || $this->user()->isAdmin() || $order->isProvider($this->user()));
    }

    protected function failedAuthorization(): void
    {
        throw new \Illuminate\Auth\Access\AuthorizationException('Hanya penyedia jasa terkait yang dapat mengirim hasil pekerjaan.');
    }

    public function rules(): array
    {
        return [
            'description' => ['required', 'string', 'min:5', 'max:1000'],
            'file'        => [
                'nullable',
                'file',
                'mimes:' . implode(',', WorkProgress::ATTACHMENT_MIMES),
                'max:' . WorkProgress::ATTACHMENT_MAX_KB,
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'description.required' => 'Jelaskan hasil yang kamu kirim, atau tempel tautan file (mis. Google Drive).',
            'description.min'      => 'Keterangan hasil minimal 5 karakter.',
            'description.max'      => 'Keterangan hasil maksimal 1000 karakter.',
            'file.file'            => 'File hasil tidak valid. Coba unggah ulang.',
            'file.mimes'           => 'Format file harus ' . strtoupper(implode(', ', WorkProgress::ATTACHMENT_MIMES)) . '.',
            'file.max'             => 'Ukuran file maksimal 10 MB. Untuk file lebih besar, tempel tautannya di keterangan.',
            'file.uploaded'        => 'File gagal diunggah. Pastikan ukurannya maksimal 10 MB lalu coba lagi.',
        ];
    }
}
