<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'organization_id',
        'actor_user_id',
        'action',
        'entity_type',
        'entity_id',
        'detail_json',
        'ip_address',
        'user_agent',
        'prev_hash',
        'event_hash',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'organization_id' => 'integer',
            'actor_user_id' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new RuntimeException('Audit log entries are append-only and cannot be modified.');
        });

        static::deleting(function () {
            throw new RuntimeException('Audit log entries are append-only and cannot be deleted.');
        });
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
