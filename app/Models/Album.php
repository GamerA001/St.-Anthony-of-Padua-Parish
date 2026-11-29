<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Album extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'slug',
        'album_thumb',
        'album_title',
        'description',
        'img_count',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'img_count' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function galleries(): HasMany
    {
        return $this->hashMany(Gallery::class);
    }
}
