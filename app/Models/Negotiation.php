<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Negotiation extends Model
{
    use HasFactory;

    // Status setiap penawaran
    public const STATUS_PENDING = 'pending';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_WITHDRAWN = 'withdrawn';

    protected $table = 'negotiations';

    protected $fillable = [
        'order_id',
        'pengaju_id',
        'harga_tawar',
        'catatan',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'harga_tawar' => 'decimal:2',
        ];
    }

    // Relasi ke pesanan
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    // Relasi ke pengguna yang mengajukan penawaran
    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengaju_id');
    }

    // Memeriksa apakah penawaran masih menunggu tanggapan
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    // Memeriksa apakah penawaran dibuat oleh pengguna tertentu
    public function isOwnedBy(User $user): bool
    {
        return (int) $this->pengaju_id === (int) $user->id;
    }

    // Label status untuk tampilan
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Menunggu',
            self::STATUS_ACCEPTED => 'Disepakati',
            self::STATUS_REJECTED => 'Ditolak',
            self::STATUS_WITHDRAWN => 'Ditarik',
            default => ucfirst((string) $this->status),
        };
    }
}
