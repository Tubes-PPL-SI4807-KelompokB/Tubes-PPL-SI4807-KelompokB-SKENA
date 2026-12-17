<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * PBI-18 Manajemen Laporan/Pengaduan (FR-24) — PIC: Aprilia.
 * Laporan pengguna atas konten (jasa, portofolio, ulasan) yang ditindaklanjuti admin
 * lewat Moderasi Konten (PBI-03).
 */
class Report extends Model
{
    use HasFactory;

    // Status laporan (CLAUDE.md: baru, diproses, selesai)
    public const BARU     = 'baru';
    public const DIPROSES = 'diproses';
    public const SELESAI  = 'selesai';

    public const STATUSES = [self::BARU, self::DIPROSES, self::SELESAI];

    public const STATUS_LABELS = [
        self::BARU     => 'Baru',
        self::DIPROSES => 'Diproses',
        self::SELESAI  => 'Selesai',
    ];

    public const STATUS_TONES = [
        self::BARU     => 'bg-tint text-primary-hover',
        self::DIPROSES => 'bg-warning-container text-on-warning-container',
        self::SELESAI  => 'bg-success-container text-on-success-container',
    ];

    /** Alasan baku yang bisa dipilih pelapor. */
    public const REASONS = [
        'Penipuan atau informasi menyesatkan',
        'Transaksi di luar platform',
        'Konten tidak pantas atau kasar',
        'Plagiat atau melanggar hak cipta',
        'Spam',
        'Lainnya',
    ];

    protected $fillable = [
        'reporter_id',
        'content_type',
        'content_id',
        'reason',
        'description',
        'status',
        'handled_by',
        'handled_at',
        'resolution_notes',
    ];

    protected function casts(): array
    {
        return [
            'handled_at' => 'datetime',
        ];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    /** Keputusan moderasi yang ditautkan admin ke laporan ini (PBI-03, hanya dibaca). */
    public function moderations(): HasMany
    {
        return $this->hasMany(ModerasiKonten::class, 'report_id')->latest('id');
    }

    /** Konten yang dilaporkan (jenis konten sama dengan Moderasi Konten). */
    public function content(): ?Model
    {
        [, $class] = ModerasiKonten::TYPES[$this->content_type] ?? [null, null];

        return $class ? $class::find($this->content_id) : null;
    }

    public function contentTitle(): ?string
    {
        return ModerasiKonten::describe($this->content(), (string) $this->content_type);
    }

    /** Status lama 'pending' (default migrasi) diperlakukan sebagai 'baru'. */
    public function getStateAttribute(): string
    {
        return in_array($this->status, self::STATUSES, true) ? $this->status : self::BARU;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->state];
    }

    public function getStatusToneAttribute(): string
    {
        return self::STATUS_TONES[$this->state];
    }

    public function getTypeLabelAttribute(): string
    {
        return ModerasiKonten::TYPES[$this->content_type][0] ?? ucfirst((string) $this->content_type);
    }

    public function getCodeAttribute(): string
    {
        return '#LPR-' . str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    /** Pelapor hanya bisa mengubah atau menarik laporan selama belum diproses admin. */
    public function isEditableBy(User $user): bool
    {
        return (int) $this->reporter_id === (int) $user->id && $this->state === self::BARU;
    }

    public function scopeOwnedBy($query, int $userId)
    {
        return $query->where('reporter_id', $userId);
    }
}
