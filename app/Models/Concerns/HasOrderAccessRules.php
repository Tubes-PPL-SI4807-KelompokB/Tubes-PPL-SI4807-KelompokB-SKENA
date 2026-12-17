<?php

namespace App\Models\Concerns;

use App\Models\Payment;
use App\Models\User;

/** Aturan akses pesanan untuk model Order (PBI-11). */
trait HasOrderAccessRules
{
    public function isSeeker(User $user): bool
    {
        return (int) $this->seeker_id === (int) $user->id;
    }

    public function isProvider(User $user): bool
    {
        return (int) $this->service?->provider_id === (int) $user->id;
    }

    public function isVisibleTo(User $user): bool
    {
        return $user->isAdmin() || $this->isSeeker($user) || $this->isProvider($user);
    }

    /**
     * Catatan & voucher hanya bisa diubah pencari selama pesanan masih berjalan
     * dan bukti bayar belum dikirim / sudah ditolak (desain p11-2: "sebelum pembayaran").
     */
    public function isEditableBy(User $user): bool
    {
        if (! $this->isSeeker($user) || ! in_array($this->status, [self::DIKERJAKAN, self::REVISI], true)) {
            return false;
        }

        $payment = $this->payment;

        return ! $payment || in_array($payment->status, [
            Payment::STATUS_MENUNGGU_PEMBAYARAN,
            Payment::STATUS_DITOLAK,
        ], true);
    }
}
