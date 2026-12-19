<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'ADMIN';

    public const ROLE_STAFF = 'STAFF';

    public const ROLE_FINANCE = 'FINANCE';

    public const ROLE_PROCUREMENT = 'PROCUREMENT';

    public const ROLE_CLIENT = 'CLIENT';

    public const ROLE_CONSULTANT = 'CONSULTANT';

    public const ROLE_PROJECT_MANAGER = 'PROJECT_MANAGER';

    public const ROLE_SUPPLIER = 'SUPPLIER';

    public const ALL_ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_STAFF,
        self::ROLE_FINANCE,
        self::ROLE_PROCUREMENT,
        self::ROLE_CLIENT,
        self::ROLE_CONSULTANT,
        self::ROLE_PROJECT_MANAGER,
        self::ROLE_SUPPLIER,
    ];

    public const INTERNAL_ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_STAFF,
    ];

    public const ORGANIZATION_PROJECT_ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_STAFF,
        self::ROLE_FINANCE,
        self::ROLE_PROCUREMENT,
    ];

    protected $fillable = [
        'name',
        'email',
        'role',
        'password',
        'is_active',
        'session_version',
        'failed_login_attempts',
        'locked_until',
        'last_login_at',
        'last_login_ip',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'session_version' => 'integer',
            'failed_login_attempts' => 'integer',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function organizationMemberships(): HasMany
    {
        return $this->hasMany(OrganizationMembership::class);
    }

    public function projectMemberships(): HasMany
    {
        return $this->hasMany(ProjectMembership::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'actor_user_id');
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    public function isInternalOrgRole(): bool
    {
        return in_array($this->role, self::ORGANIZATION_PROJECT_ROLES, true);
    }
}
