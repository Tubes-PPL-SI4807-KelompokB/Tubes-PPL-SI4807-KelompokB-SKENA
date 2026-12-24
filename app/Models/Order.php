<?php

namespace App\Models;

use App\Models\Concerns\HasOrderAccessRules;
use App\Models\Concerns\HasOrderAttributes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * PBI-11 Manajemen Pesanan (tabel orders).
 *
 * Pesanan dibuat saat penyedia menerima request jasa (PBI-10). harga_final berisi
 * harga jasa saat diterima dan dapat diubah oleh negosiasi (PBI-12); voucher_discount
 * diisi saat pencari menerapkan voucher (PBI-09). Total yang dibayar (PBI-13) dibaca
 * lewat accessor final_price.
 */
class Order extends Model
{
    use HasFactory;
    use HasOrderAccessRules;
    use HasOrderAttributes;

    public const DIKERJAKAN = 'dikerjakan';
    public const REVISI     = 'revisi';
    public const SELESAI    = 'selesai';
    public const DIBATALKAN = 'dibatalkan';

    /** Label tampilan sesuai desain PBI-11. */
    public const LABELS = [
        self::DIKERJAKAN => 'Dikerjakan',
        self::REVISI     => 'Revisi Klien',
        self::SELESAI    => 'Selesai',
        self::DIBATALKAN => 'Dibatalkan',
    ];

    /** Warna badge [latar, teks, titik] sesuai desain PBI-11. */
    public const TONES = [
        self::DIKERJAKAN => ['#E0ECF6', '#346284', '#3F749C'],
        self::REVISI     => ['#FEF3C7', '#B45309', '#F59E0B'],
        self::SELESAI    => ['#DCFCE7', '#047857', '#10B981'],
        self::DIBATALKAN => ['#F1F5F9', '#475569', '#94A3B8'],
    ];

    protected $table = 'orders';

    protected static function booted(): void
    {
        // Harga berubah (mis. negosiasi disepakati) → potongan voucher dihitung ulang dari
        // harga baru, agar voucher persen tetap sesuai dan nominal tidak melebihi harga.
        static::saving(function (Order $order) {
            if ($order->voucher_id && $order->isDirty('harga_final') && ! $order->isDirty('voucher_discount')) {
                $voucher = $order->relationLoaded('voucher') ? $order->voucher : Voucher::find($order->voucher_id);
                $order->voucher_discount = $voucher ? $voucher->discountFor($order->harga_jasa) : 0;
            }
        });
    }

    protected $fillable = [
        'request_id',
        'seeker_id',
        'service_id',
        'voucher_id',
        'voucher_discount',
        'harga_final',
        'maks_revisi',
        'catatan',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'harga_final'      => 'decimal:2',
            'maks_revisi'      => 'integer',
            'voucher_discount' => 'integer',
        ];
    }

    // ── Relasi ───────────────────────────────────────────────

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    /** Pencari jasa (nama lama dipertahankan agar kode lain tetap jalan). */
    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seeker_id');
    }

    public function seeker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seeker_id');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class, 'order_id');
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class, 'voucher_id');
    }

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class, 'request_id');
    }

    public function negotiations(): HasMany
    {
        return $this->hasMany(Negotiation::class, 'order_id');
    }

    public function workProgresses(): HasMany
    {
        return $this->hasMany(WorkProgress::class, 'order_id')->latest()->orderByDesc('id');
    }

    public function latestWorkProgress(): HasOne
    {
        return $this->hasOne(WorkProgress::class, 'order_id')->latestOfMany();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'order_id')->orderBy('created_at');
    }

    /** PBI-16: ulasan pencari jasa untuk pesanan ini. */
    public function review(): HasOne
    {
        return $this->hasOne(Review::class, 'order_id');
    }

    // ── Scope ────────────────────────────────────────────────

    /** Pesanan yang dibuat pengguna sebagai pencari jasa. */
    public function scopeAsSeeker(Builder $q, int $userId): Builder
    {
        return $q->where('seeker_id', $userId);
    }

    /** Pesanan atas jasa milik pengguna (sebagai penyedia jasa). */
    public function scopeAsProvider(Builder $q, int $userId): Builder
    {
        return $q->whereHas('service', fn ($s) => $s->where('provider_id', $userId));
    }
}
