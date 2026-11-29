<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Clergy extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'profile_image',
        'clergy_name',
        'birthdate',
        'sacerdotal_date',
        'clergy_role',
        'start_at',
        'end_at',
        'is_reassigned',
        'status',
    ];

    public function casts(): array
    {
        return [
            'birthdate' => 'date',
            'sacerdotal_date' => 'date',
            'start_at' => 'date',
            'end_at' => 'date',
            'is_reassigned' => 'boolean',
        ];
    }

    public function scopeActive (Builder $query): builder
    {
        return $query->where('status', 'active');
    }
}
