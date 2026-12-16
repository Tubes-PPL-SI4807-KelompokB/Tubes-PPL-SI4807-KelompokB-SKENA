<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * AdminLog – PBI-03 Manajemen Log Admin (FR-09)
 * PIC: Earliyanza
 *
 * Satu baris = satu aksi admin. Diisi otomatis oleh listener RecordAdminLog
 * setiap kali modul admin memicu event AdminActionPerformed.
 */
class AdminLog extends Model
{
    use HasFactory;

    protected $table = 'admin_logs';

    protected $fillable = [
        'admin_id',
        'action',
        'description',
        'target_type',
        'target_id',
        'ip_address',
        'user_agent',
    ];

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
