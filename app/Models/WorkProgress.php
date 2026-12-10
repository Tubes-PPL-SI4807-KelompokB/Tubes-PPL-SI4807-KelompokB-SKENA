<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkProgress extends Model
{
    use HasFactory;

    protected $table = 'work_progress';

    public const STATUS_MENUNGGU   = 'menunggu';
    public const STATUS_DIKERJAKAN = 'dikerjakan';
    public const STATUS_REVISI     = 'revisi';
    public const STATUS_SELESAI    = 'selesai';

    public const STATUSES = [
        self::STATUS_MENUNGGU,
        self::STATUS_DIKERJAKAN,
        self::STATUS_REVISI,
        self::STATUS_SELESAI,
    ];

    public const LABELS = [
        self::STATUS_MENUNGGU   => 'Menunggu',
        self::STATUS_DIKERJAKAN => 'Dikerjakan',
        self::STATUS_REVISI     => 'Revisi',
        self::STATUS_SELESAI    => 'Selesai',
    ];

    public const TONES = [
        self::STATUS_MENUNGGU   => ['bg-tint text-on-surface-variant', '#64748B'],
        self::STATUS_DIKERJAKAN => ['bg-tint-strong text-primary-hover', '#3F749C'],
        self::STATUS_REVISI     => ['bg-warning-container text-on-warning-container', '#B45309'],
        self::STATUS_SELESAI    => ['bg-success-container text-on-success-container', '#047857'],
    ];

    protected $fillable = [
        'order_id',
        'updated_by',
        'title',
        'description',
        'status',
        'attachment_path',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function statusLabel(): string
    {
        return self::LABELS[$this->status] ?? ucfirst((string) $this->status);
    }

    public function statusTone(): array
    {
        return self::TONES[$this->status] ?? self::TONES[self::STATUS_MENUNGGU];
    }

    public function stepNumber(): int
    {
        return match ($this->status) {
            self::STATUS_MENUNGGU   => 1,
            self::STATUS_DIKERJAKAN => 2,
            self::STATUS_REVISI     => 3,
            self::STATUS_SELESAI    => 4,
            default                 => 1,
        };
    }
}
