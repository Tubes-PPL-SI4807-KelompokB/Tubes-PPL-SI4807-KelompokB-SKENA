<?php

namespace App\Events;

use App\Models\Negotiation;
use App\Models\Order;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * PBI-12 Manajemen Negosiasi Harga — dipicu saat sebuah penawaran disepakati
 * dan harga final pesanan sudah diperbarui. Modul lain (mis. PBI-13 Pembayaran)
 * menanggapi lewat listener, sehingga negosiasi tidak menulis ke tabel milik PBI lain.
 */
class NegotiationAccepted
{
    use Dispatchable;

    public function __construct(
        public readonly Order $order,
        public readonly Negotiation $negotiation,
    ) {}
}
