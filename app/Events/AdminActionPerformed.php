<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * PBI-03 Manajemen Log Admin — dipicu modul admin setiap kali admin melakukan aksi.
 * Modul lain cukup memicu event ini; penulisan ke tabel admin_logs (milik PBI-03)
 * dilakukan oleh listener RecordAdminLog, sesuai aturan "tulis lintas tabel lewat event".
 *
 * Contoh: AdminActionPerformed::dispatch($admin, 'kategori.tambah', 'Menambah kategori "Desain"', $category);
 */
class AdminActionPerformed
{
    use Dispatchable;

    public function __construct(
        public User $admin,
        public string $action,
        public string $description,
        public ?Model $target = null,
    ) {}
}
