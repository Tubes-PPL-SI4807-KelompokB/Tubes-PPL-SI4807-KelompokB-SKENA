<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    use HasFactory;

    protected $table = 'messages';

    protected $fillable = [
        'order_id',
        'sender_id',
        'message',
        'attachment_path',
        'read_at',
        'edited_at',
        'deleted_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at'    => 'datetime',
            'edited_at'  => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function isEdited(): bool
    {
        return $this->edited_at !== null && $this->deleted_at === null;
    }

    public function isDeleted(): bool
    {
        return $this->deleted_at !== null;
    }

    /** Label pemisah tanggal di room chat (WIB): Hari ini, Kemarin, atau tanggalnya. */
    public function chatDateLabel(): string
    {
        $at = $this->created_at?->timezone('Asia/Jakarta');

        if (!$at) {
            return '';
        }

        return $at->isToday() ? 'Hari ini' : ($at->isYesterday() ? 'Kemarin' : $at->translatedFormat('d M Y'));
    }

    public function displayText(): string
    {
        return $this->isDeleted() ? 'Pesan dihapus' : (string) $this->message;
    }
}
