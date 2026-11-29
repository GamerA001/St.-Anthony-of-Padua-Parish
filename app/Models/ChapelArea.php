<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChapelArea extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'area_name',
        'chapel_count',
        'status',
    ];

    public function casts(): array
    {
        return [
            'chapel_count' => 'integer',
        ];
    }

    public function chapels(): HasMany
    {
        return $this->hasMany(Chapel::class, 'area_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }
}