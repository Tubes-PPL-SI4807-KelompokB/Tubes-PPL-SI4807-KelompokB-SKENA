<?php

namespace App\Listeners;

use App\Events\NegotiationAccepted;
use App\Models\Payment;

/**
 * PBI-13 Manajemen Pembayaran — menyelaraskan nominal tagihan dengan harga hasil
 * negosiasi (PBI-12) selama pembayaran belum diproses: masih menunggu pembayaran
 * atau buktinya ditolak dan perlu diunggah ulang.
 */
class SyncPaymentAmountWithNegotiation
{
    public function handle(NegotiationAccepted $event): void
    {
        $order = $event->order->fresh(['service', 'payment']);
        $payment = $order?->payment;

        if (! $payment || ! in_array($payment->status, [
            Payment::STATUS_MENUNGGU_PEMBAYARAN,
            Payment::STATUS_DITOLAK,
        ], true)) {
            return;
        }

        // Sama dengan perhitungan saat bukti diunggah: harga jasa − potongan voucher.
        $payment->update(['amount' => $order->final_price]);
    }
}
