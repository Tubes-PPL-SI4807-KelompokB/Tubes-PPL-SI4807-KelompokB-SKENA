<?php

namespace App\Models\Concerns;

/** Accessor tampilan dan harga milik model Order (PBI-11). */
trait HasOrderAttributes
{
    /** Nomor pesanan tampilan, mis. #SKN-0007 (dipakai juga di PBI-13). */
    public function getCodeAttribute(): string
    {
        return '#SKN-' . str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    /** Alias seeker_id untuk modul pembayaran (PBI-13). */
    public function getBuyerIdAttribute(): ?int
    {
        return $this->seeker_id;
    }

    /** Harga jasa yang disepakati sebelum potongan voucher. */
    public function getHargaJasaAttribute(): int
    {
        return (int) round((float) ($this->harga_final ?? $this->service?->harga ?? 0));
    }

    /** Total yang harus dibayar = harga jasa − potongan voucher. */
    public function getFinalPriceAttribute(): int
    {
        return max(0, $this->harga_jasa - (int) $this->voucher_discount);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::LABELS[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getStatusToneAttribute(): array
    {
        return self::TONES[$this->status] ?? self::TONES[self::DIBATALKAN];
    }
}
