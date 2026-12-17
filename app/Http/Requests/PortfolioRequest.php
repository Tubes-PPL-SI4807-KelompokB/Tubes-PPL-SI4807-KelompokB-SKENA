<?php

namespace App\Http\Requests;

use App\Models\Portfolio;
use App\Models\Service;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PBI-06 — validasi form tambah/ubah portofolio (p06-2).
 * Bukti berupa berkas (PDF/JPG/PNG, maks. 10 MB) atau tautan http/https.
 */
class PortfolioRequest extends FormRequest
{
    public const MAX_KB = 10240;

    /** Ubah: cek kepemilikan (PortfolioPolicy) sebelum validasi, agar orang lain dapat 403. */
    public function authorize(): bool
    {
        $portfolio = $this->route('portfolio');

        return ! $portfolio || $this->user()->can('update', $portfolio);
    }

    public function rules(): array
    {
        /** @var Portfolio|null $current */
        $current = $this->route('portfolio');
        $needsFile = $this->input('kind') === 'berkas' && ! $current?->file_path;

        return [
            'title'        => ['required', 'string', 'max:150'],
            'description'  => ['nullable', 'string', 'max:1000'],
            'service_id'   => ['required', 'integer', Rule::exists('services', 'id')->where('provider_id', $this->user()->id)],
            'kind'         => ['required', Rule::in(['berkas', 'tautan'])],
            'file'         => [$needsFile ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:' . self::MAX_KB],
            'external_url' => [Rule::requiredIf($this->input('kind') === 'tautan'), 'nullable', 'url:http,https', 'max:2048'],
            'visible'      => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'        => 'Judul portofolio wajib diisi.',
            'title.max'             => 'Judul maksimal 150 karakter.',
            'description.max'       => 'Deskripsi maksimal 1.000 karakter.',
            'service_id.required'   => 'Pilih jasa yang terkait dengan portofolio ini.',
            'service_id.exists'     => 'Pilih salah satu jasa milikmu.',
            'kind.in'               => 'Pilih jenis bukti: Unggah Berkas atau Tautan.',
            'file.required'         => 'Unggah berkas bukti, atau pilih Tautan bila hasilnya ada di web.',
            'file.mimes'            => 'Berkas harus berformat PDF, JPG, atau PNG.',
            'file.max'              => 'Ukuran berkas maksimal 10 MB. Perkecil berkas lalu coba lagi.',
            'file.uploaded'         => 'Berkas gagal diunggah. Coba pilih berkas lain.',
            'external_url.required' => 'Isi tautan hasil kerja, misalnya tautan Google Drive atau YouTube.',
            'external_url.url'      => 'Tautan harus diawali http:// atau https://.',
        ];
    }

    /** Jasa milik pengguna (aman dipakai setelah validasi). */
    public function service(): Service
    {
        return Service::findOrFail($this->validated('service_id'));
    }
}
