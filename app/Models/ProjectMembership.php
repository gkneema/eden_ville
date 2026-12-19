<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectMembership extends Model
{
    public const ROLE_CLIENT = 'CLIENT';

    public const ROLE_CONSULTANT = 'CONSULTANT';

    public const ROLE_ENGINEER = 'ENGINEER';

    public const ROLE_PROJECT_MANAGER = 'PROJECT_MANAGER';

    public const ROLE_PROCUREMENT = 'PROCUREMENT';

    public const ROLE_SUPPLIER = 'SUPPLIER';

    public const ROLE_VIEWER = 'VIEWER';

    public const ALL_ROLES = [
        self::ROLE_CLIENT,
        self::ROLE_CONSULTANT,
        self::ROLE_ENGINEER,
        self::ROLE_PROJECT_MANAGER,
        self::ROLE_PROCUREMENT,
        self::ROLE_SUPPLIER,
        self::ROLE_VIEWER,
    ];

    protected $fillable = [
        'project_id',
        'user_id',
        'project_role',
        'is_active',
        'granted_by',
    ];

    protected function casts(): array
    {
        return [
            'project_id' => 'integer',
            'user_id' => 'integer',
            'granted_by' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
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
