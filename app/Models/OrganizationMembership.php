<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationMembership extends Model
{
    public const ROLE_OWNER = 'OWNER';

    public const ROLE_ADMIN = 'ADMIN';

    public const ROLE_STAFF = 'STAFF';

    public const ROLE_FINANCE = 'FINANCE';

    public const ROLE_PROCUREMENT = 'PROCUREMENT';

    public const ROLE_VIEWER = 'VIEWER';

    public const ALL_ROLES = [
        self::ROLE_OWNER,
        self::ROLE_ADMIN,
        self::ROLE_STAFF,
        self::ROLE_FINANCE,
        self::ROLE_PROCUREMENT,
        self::ROLE_VIEWER,
    ];

    protected $fillable = [
        'organization_id',
        'user_id',
        'organization_role',
        'is_active',
        'granted_by',
    ];

    protected function casts(): array
    {
        return [
            'organization_id' => 'integer',
            'user_id' => 'integer',
            'granted_by' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function grantor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }
}
