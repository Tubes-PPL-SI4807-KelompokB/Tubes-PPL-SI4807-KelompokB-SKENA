<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SavedSearch extends Model
{
    use HasFactory;

    protected $table = 'saved_searches';

    protected $fillable = [
        'user_id',
        'name',
        'keyword',
        'filters',
    ];

    protected function casts(): array
    {
        return ['filters' => 'array'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
