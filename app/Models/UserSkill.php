<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * UserSkill – PBI-02 Manajemen Skill (FR-08)
 * PIC: Earliyanza
 *
 * Skill milik seorang mahasiswa: tingkat kemahiran, lama pengalaman,
 * bukti keahlian, dan tanda unggulan (tampil di profil & detail jasa).
 */
class UserSkill extends Model
{
    use HasFactory;

    public const LEVELS = [
        'pemula'   => 'Pemula',
        'menengah' => 'Menengah',
        'mahir'    => 'Mahir',
    ];

    protected $table = 'user_skills';

    protected $fillable = [
        'user_id',
        'skill_id',
        'proficiency',
        'experience_years',
        'experience_months',
        'proof_path',
        'proof_name',
        'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'is_featured'       => 'boolean',
            'experience_months' => 'integer',
            'experience_years'  => 'float',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function skill()
    {
        return $this->belongsTo(Skill::class);
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    /** Isi kolom bulan sekaligus kolom tahun lama agar keduanya selalu sama. */
    public function setExperience(int $months): self
    {
        $this->experience_months = $months;
        $this->experience_years = round($months / 12, 1);

        return $this;
    }

    public function getLevelLabelAttribute(): string
    {
        return self::LEVELS[$this->proficiency] ?? 'Pemula';
    }

    /** 1 = Pemula, 2 = Menengah, 3 = Mahir (jumlah ruas indikator yang terisi). */
    public function getLevelRankAttribute(): int
    {
        return (array_search($this->proficiency, array_keys(self::LEVELS), true) ?: 0) + 1;
    }

    public function getExperienceLabelAttribute(): string
    {
        $m = (int) $this->experience_months;
        if ($m < 1) {
            return 'Baru mulai';
        }

        $years = intdiv($m, 12);
        $rest  = $m % 12;
        $parts = array_filter([$years ? "{$years} tahun" : null, $rest ? "{$rest} bulan" : null]);

        return implode(' ', $parts) . ' pengalaman';
    }

    /** Nilai awal form: angka + satuan (Tahun jika habis dibagi 12). */
    public function getExperienceFormAttribute(): array
    {
        $m = (int) $this->experience_months;

        return $m > 0 && $m % 12 === 0
            ? ['amount' => $m / 12, 'unit' => 'tahun']
            : ['amount' => $m, 'unit' => 'bulan'];
    }

    public function getProofUrlAttribute(): ?string
    {
        return $this->proof_path ? Storage::disk('public')->url($this->proof_path) : null;
    }

    public function getProofIsImageAttribute(): bool
    {
        return (bool) preg_match('/\.(jpe?g|png)$/i', (string) $this->proof_path);
    }
}
