<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Review – PBI-16 Manajemen Review dan Rating (FR-22)
 * PIC: Aprilia
 *
 * Satu ulasan (rating 1–5 + komentar) dari pencari jasa untuk satu pesanan
 * yang sudah Selesai. Status mengikuti status moderasi proyek.
 */
class Review extends Model
{
    use HasFactory;

    public const TAMPIL        = 'tampil';
    public const DISEMBUNYIKAN = 'disembunyikan';
    public const DIHAPUS       = 'dihapus';

    /** Keterangan di bawah pilihan bintang (desain p16-2). */
    public const RATING_LABELS = [
        1 => 'Sangat kurang',
        2 => 'Kurang',
        3 => 'Cukup',
        4 => 'Bagus',
        5 => 'Sangat bagus',
    ];

    protected $table = 'reviews';

    protected $fillable = [
        'order_id',
        'reviewer_id',
        'reviewed_user_id',
        'rating',
        'comment',
        'status',
    ];

    protected function casts(): array
    {
        return ['rating' => 'integer'];
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function reviewedUser()
    {
        return $this->belongsTo(User::class, 'reviewed_user_id');
    }

    /** Ulasan yang tampil untuk publik (belum disembunyikan/dihapus moderasi). */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('status', self::TAMPIL);
    }
}
