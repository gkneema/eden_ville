<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lead extends Model
{
    public const CATEGORIES = [
        'Private client',
        'Developer',
        'Corporate',
        'Government / procurement',
        'Consultant or supplier',
        'Materials / packages',
    ];

    public const PROJECT_TYPES = [
        'Residential',
        'Commercial',
        'Institutional',
        'Industrial',
        'Hospitality',
        'Retail',
        'Infrastructure',
        'Renovation',
        'Other',
    ];

    public const STAGES = [
        'Concept',
        'Feasibility',
        'Design',
        'Ready to tender',
        'Under construction',
        'Other',
    ];

    public const STATUSES = [
        'NEW',
        'CONTACTED',
        'QUALIFIED',
        'SITE_VISIT',
        'PROPOSAL',
        'NEGOTIATION',
        'WON',
        'LOST',
        'ON_HOLD',
    ];

    protected $fillable = [
        'organization_id',
        'ref',
        'source',
        'category',
        'name',
        'company',
        'email',
        'phone',
        'whatsapp',
        'location',
        'project_type',
        'stage',
        'budget',
        'services_json',
        'items_json',
        'description',
        'status',
        'assigned_to',
        'notes',
        'follow_up_date',
        'consent_at',
        'consent_version',
        'ip_hash',
        'referrer',
    ];

    protected function casts(): array
    {
        return [
            'organization_id' => 'integer',
            'assigned_to' => 'integer',
            'follow_up_date' => 'date',
            'consent_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * @return list<string>
     */
    public function servicesList(): array
    {
        $decoded = json_decode((string) $this->services_json, true);

        return is_array($decoded) ? array_values(array_filter($decoded, 'is_string')) : [];
    }

    /**
     * @return list<string>
     */
    public function itemsList(): array
    {
        $decoded = json_decode((string) $this->items_json, true);

        return is_array($decoded) ? array_values(array_filter($decoded, 'is_string')) : [];
    }
}
