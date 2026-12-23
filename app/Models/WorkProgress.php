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
    public const STATUS_DIKIRIM    = 'dikirim';
    public const STATUS_REVISI     = 'revisi';
    public const STATUS_SELESAI    = 'selesai';

    public const STATUSES = [
        self::STATUS_MENUNGGU,
        self::STATUS_DIKERJAKAN,
        self::STATUS_DIKIRIM,
        self::STATUS_REVISI,
        self::STATUS_SELESAI,
    ];

    /**
     * Status yang boleh dipilih penyedia lewat form "Perbarui Progres".
     * dikirim = lewat "Kirim Hasil"; revisi & selesai = keputusan pencari jasa.
     */
    public const PROVIDER_STATUSES = [
        self::STATUS_MENUNGGU,
        self::STATUS_DIKERJAKAN,
    ];

    public const LABELS = [
        self::STATUS_MENUNGGU   => 'Menunggu',
        self::STATUS_DIKERJAKAN => 'Dikerjakan',
        self::STATUS_DIKIRIM    => 'Menunggu Persetujuan',
        self::STATUS_REVISI     => 'Revisi Diminta',
        self::STATUS_SELESAI    => 'Selesai',
    ];

    public const TONES = [
        self::STATUS_MENUNGGU   => ['bg-tint text-on-surface-variant', '#64748B'],
        self::STATUS_DIKERJAKAN => ['bg-tint-strong text-primary-hover', '#3F749C'],
        self::STATUS_DIKIRIM    => ['bg-tint-strong text-primary-hover', '#3F749C'],
        self::STATUS_REVISI     => ['bg-warning-container text-on-warning-container', '#B45309'],
        self::STATUS_SELESAI    => ['bg-success-container text-on-success-container', '#047857'],
    ];

    /** File hasil pekerjaan disimpan privat (disk local), hanya bisa diunduh pihak pesanan. */
    public const ATTACHMENT_DISK = 'local';
    public const ATTACHMENT_DIR  = 'work-results';
    public const ATTACHMENT_MIMES = ['pdf', 'jpg', 'jpeg', 'png', 'zip', 'rar', 'docx', 'xlsx', 'pptx', 'mp4'];
    public const ATTACHMENT_MAX_KB = 10240;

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
            self::STATUS_DIKERJAKAN,
            self::STATUS_REVISI     => 2,
            self::STATUS_DIKIRIM    => 3,
            self::STATUS_SELESAI    => 4,
            default                 => 1,
        };
    }

    public function hasAttachment(): bool
    {
        return (bool) $this->attachment_path;
    }

    /** Nama file saat diunduh, mis. hasil-SKN-0008.pdf. */
    public function attachmentDownloadName(): string
    {
        $ext = pathinfo((string) $this->attachment_path, PATHINFO_EXTENSION);

        return 'hasil-' . ltrim((string) ($this->order?->code ?? $this->order_id), '#') . ($ext ? ".{$ext}" : '');
    }

    /** Catatan progres boleh diubah/dihapus penyedia hanya untuk entri progres biasa miliknya. */
    public function isEditableNote(): bool
    {
        return in_array($this->status, self::PROVIDER_STATUSES, true);
    }

    /** Batas revisi pesanan: salinan saat request diterima, atau batas jasa untuk pesanan lama. */
    public static function revisionLimit(Order $order): int
    {
        return (int) ($order->maks_revisi ?? $order->service?->maks_revisi ?? 0);
    }

    public static function revisionsUsed(Order $order): int
    {
        return self::where('order_id', $order->id)->where('status', self::STATUS_REVISI)->count();
    }

    /** Status pesanan (tabel orders) yang mengikuti status pengerjaan terbaru. */
    public static function orderStatusFor(?string $status): string
    {
        return match ($status) {
            self::STATUS_SELESAI => Order::SELESAI,
            self::STATUS_REVISI  => Order::REVISI,
            default              => Order::DIKERJAKAN,
        };
    }
}
