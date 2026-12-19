<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Application extends Model
{
    public const CAREER_AREAS = [
        'Engineering',
        'Architecture',
        'Quantity surveying',
        'Project management',
        'Site operations',
        'Commercial',
        'Procurement',
        'Administration',
        'Digital / technology',
        'Other',
    ];

    public const STATUSES = [
        'NEW',
        'REVIEWING',
        'SHORTLISTED',
        'INTERVIEWING',
        'OFFERED',
        'HIRED',
        'REJECTED',
        'WITHDRAWN',
    ];

    protected $fillable = [
        'organization_id',
        'ref',
        'name',
        'email',
        'phone',
        'area',
        'cover_note',
        'status',
        'notes',
        'consent_at',
        'consent_version',
        'ip_hash',
    ];

    protected function casts(): array
    {
        return [
            'organization_id' => 'integer',
            'consent_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
