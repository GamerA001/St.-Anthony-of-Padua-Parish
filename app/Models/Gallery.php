<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Gallery extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'album_id',
        'photo_path',
        'uploaded_at',
    ];

    public function casts(): array
    {
        return [
            'uploaded_at' => 'datetime',
        ];
    }

    public function album(): BelongsTo
    {
        return $this->belongsTo(Album::class);
    }
}
