<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Notification – PBI-17 (PIC: Aprilia)
 * Status dibaca: `is_read` (boolean) + `read_at` (waktu dibaca), selalu diisi bersamaan.
 */
class Notification extends Model
{
    use HasFactory;

    protected $table = 'notifications';

    protected $fillable = [
        'user_id',
        'title',
        'message',
        'type',
        'data',
        'is_read',
        'read_at',
    ];

    protected $casts = [
        'data'    => 'array',
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    /**
     * Kelompok jenis untuk filter halaman notifikasi. Kolom `type` diisi modul pengirim
     * (mis. `request_baru`, `pembayaran_lunas`), jadi tiap kelompok dicocokkan lewat awalan.
     * 'lainnya' = semua jenis yang tidak masuk kelompok mana pun.
     */
    public const CATEGORIES = [
        'pesanan'    => ['label' => 'Pesanan',    'prefixes' => ['request_', 'work_progress', 'pesanan', 'order']],
        'pembayaran' => ['label' => 'Pembayaran', 'prefixes' => ['pembayaran', 'payment']],
        'negosiasi'  => ['label' => 'Negosiasi',  'prefixes' => ['negosiasi', 'negotiation']],
        'pesan'      => ['label' => 'Pesan',      'prefixes' => ['message', 'pesan']],
        'lainnya'    => ['label' => 'Lainnya',    'prefixes' => []],
    ];

    /** Label yang ditampilkan untuk tiap jenis; jenis lain memakai versi rapi dari kodenya. */
    public const TYPE_LABELS = [
        'request_baru'          => 'Request Baru',
        'request_diterima'      => 'Request Diterima',
        'request_ditolak'       => 'Request Ditolak',
        'request_dibatalkan'    => 'Request Dibatalkan',
        'work_progress'         => 'Status Pengerjaan',
        'pembayaran_masuk'      => 'Pembayaran Masuk',
        'pembayaran_lunas'      => 'Pembayaran Lunas',
        'pembayaran_ditolak'    => 'Pembayaran Ditolak',
        'negosiasi_baru'        => 'Negosiasi Baru',
        'negosiasi_diperbarui'  => 'Negosiasi Diperbarui',
        'negosiasi_disepakati'  => 'Negosiasi Disepakati',
        'negosiasi_ditolak'     => 'Negosiasi Ditolak',
        'negosiasi_ditarik'     => 'Negosiasi Ditarik',
        'message'               => 'Pesan',
        'review'                => 'Ulasan',
        'report'                => 'Laporan',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->where('is_read', false);
    }

    /** Saring berdasarkan kelompok jenis (kunci CATEGORIES); kunci tak dikenal diabaikan. */
    public function scopeOfCategory(Builder $query, ?string $category): Builder
    {
        if (! $category || ! isset(self::CATEGORIES[$category])) {
            return $query;
        }

        $matchAny = function (Builder $q, array $prefixes) {
            foreach ($prefixes as $prefix) {
                $q->orWhere('type', 'like', $prefix . '%');
            }
        };

        if ($category === 'lainnya') {
            $known = collect(self::CATEGORIES)->pluck('prefixes')->flatten()->all();

            return $query->where(fn (Builder $q) => $q->whereNull('type')
                ->orWhereNot(fn (Builder $q) => $matchAny($q, $known)));
        }

        return $query->where(fn (Builder $q) => $matchAny($q, self::CATEGORIES[$category]['prefixes']));
    }

    public function getTypeLabelAttribute(): ?string
    {
        if (! $this->type) {
            return null;
        }

        return self::TYPE_LABELS[$this->type]
            ?? \Illuminate\Support\Str::of($this->type)->replace(['_', '.'], ' ')->title()->toString();
    }

    /**
     * Halaman tujuan notifikasi berdasarkan isi kolom data (null bila tidak ada).
     * Dipakai lonceng di header dan tombol "Lihat" di halaman notifikasi.
     */
    public function getUrlAttribute(): ?string
    {
        $data = $this->data ?? [];

        return match (true) {
            isset($data['review_id'])          => route('reviews.index', ['tab' => 'diterima']), // PBI-16
            isset($data['report_id'])          => route('reports.show', $data['report_id']),     // PBI-18
            isset($data['payment_id'])         => route('payments.show', $data['payment_id']),
            isset($data['order_id'])           => route('orders.show', $data['order_id']),
            isset($data['service_request_id']) => route('orders.index', ['peran' => 'penyedia', 'status' => 'baru']),
            isset($data['request_id'])         => route('requests.index'),
            default                            => null,
        };
    }

    public function markAsRead(): void
    {
        if (! $this->is_read) {
            $this->update(['is_read' => true, 'read_at' => now()]);
        }
    }
}
