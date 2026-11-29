<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Chapel extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'area_id',
        'chapel_thumbnail',
        'chapel_name',
        'chapel_address',
        'chapel_coordinator',
        'est_at',
        'patron_st',
        'fiesta',
        'status',
    ];

    public function casts(): array
    {
        return [
            'est_at' => 'date',
        ];
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(ChapelArea::class);
    }

    public function scopePubliclyVisible(Builder $query): builder
    {
        return $query
            ->where('chapels.status', 'active')
            ->whereHas('area', fn (Builder $area) => $area->where('status', 'active'));
    }
}
