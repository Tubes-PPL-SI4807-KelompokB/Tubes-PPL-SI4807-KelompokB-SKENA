<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Portfolio – PBI-06 Manajemen Portfolio (FR-12)
 *
 * Contoh hasil kerja penyedia untuk satu jasa miliknya. Bukti berupa berkas
 * (PDF/JPG/PNG) atau tautan; status tampil/disembunyikan menentukan apakah
 * portofolio terlihat di detail jasa.
 */
class Portfolio extends Model
{
    use HasFactory;

    public const TAMPIL        = 'tampil';
    public const DISEMBUNYIKAN = 'disembunyikan';

    public const FILTERS = ['semua' => 'Semua', self::TAMPIL => 'Tampil', self::DISEMBUNYIKAN => 'Disembunyikan'];

    protected $table = 'portfolios';

    protected $fillable = [
        'service_id',
        'title',
        'description',
        'file_path',
        'external_url',
        'status',
    ];

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    /** Portofolio milik penyedia tertentu (lewat jasa terkait). */
    public function scopeOwnedBy(Builder $query, int $userId): Builder
    {
        return $query->whereHas('service', fn ($q) => $q->where('provider_id', $userId));
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('status', self::TAMPIL);
    }

    public function isVisible(): bool
    {
        return $this->status === self::TAMPIL;
    }

    /** "berkas" atau "tautan". */
    public function getKindAttribute(): string
    {
        return $this->file_path ? 'berkas' : 'tautan';
    }

    public function getFileUrlAttribute(): ?string
    {
        return $this->file_path ? Storage::disk('public')->url($this->file_path) : null;
    }

    /** Tautan untuk membuka bukti: berkas di storage atau tautan luar. */
    public function getProofUrlAttribute(): ?string
    {
        return $this->file_url ?? $this->external_url;
    }

    public function getIsImageAttribute(): bool
    {
        return (bool) preg_match('/\.(jpe?g|png)$/i', (string) $this->file_path);
    }

    /** Nama berkas tanpa folder, untuk ditampilkan di form ubah. */
    public function getFileNameAttribute(): ?string
    {
        return $this->file_path ? basename($this->file_path) : null;
    }
}
