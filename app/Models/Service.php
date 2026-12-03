<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * PBI-04: Manajemen Jasa (Sprint 1)
 */
class Service extends Model
{
    use HasFactory;

    protected $table = 'services';

    protected $fillable = [
        'provider_id',
        'category_id',
        'judul',
        'deskripsi',
        'harga',
        'durasi',
        'status',
    ];

    protected $casts = [
        'harga' => 'decimal:2',
    ];

    public function getServiceIdAttribute(): int
    {
        return (int) $this->id;
    }

    public function getUserIdAttribute(): int
    {
        return (int) $this->provider_id;
    }

    public function setUserIdAttribute($value): void
    {
        $this->attributes['provider_id'] = $value;
    }

    public function provider()
    {
        return $this->belongsTo(User::class, 'provider_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'provider_id', 'id');
    }

    public function category()
    {
        return $this->belongsTo(ServiceCategory::class, 'category_id', 'id');
    }

    public function portfolios()
    {
        return $this->hasMany(Portfolio::class, 'service_id', 'id');
    }

    public function serviceRequests()
    {
        return $this->hasMany(ServiceRequest::class, 'service_id', 'id');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'service_id', 'id');
    }

    public function hasTransactions(): bool
    {
        return $this->serviceRequests()->exists() || $this->orders()->exists();
    }

    public function getDurasiLabelAttribute(): string
    {
        $duration = trim((string) $this->durasi);

        return ctype_digit($duration) ? $duration . ' hari' : $duration;
    }

    public function getHargaLabelAttribute(): string
    {
        $label = $this->formatted_harga;

        return str_contains((string) $this->durasi, 'jam') ? $label . '/jam' : $label;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }

    public function toggleStatus(): bool
    {
        $this->status = $this->status === 'aktif' ? 'nonaktif' : 'aktif';

        return $this->save();
    }

    public function aktifkan(): bool
    {
        return $this->toggleStatus();
    }

    public function getFormattedHargaAttribute(): string
    {
        return 'Rp' . number_format((float) $this->harga, 0, ',', '.');
    }
}
