<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'email_address',
        'ip_address',
        'device_model',
        'target_table',
        'action',
        'logged_at',
    ];

    public function casts(): array
    {
        return [
            'logged_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Audit logs are read-only.');
        });

        static::deleting(function (): void {
            throw new LogicException('Audit logs are read-only.');
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
