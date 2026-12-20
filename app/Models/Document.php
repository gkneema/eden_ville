<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Document extends Model
{
    public const STATUSES = [
        'DRAFT',
        'FOR REVIEW',
        'FOR APPROVAL',
        'FOR TENDER',
        'FOR CONSTRUCTION',
        'SUPERSEDED',
        'ARCHIVED',
    ];

    public const APPROVAL_STATES = [
        'DRAFT',
        'SUBMITTED',
        'IN_REVIEW',
        'CHANGES_REQUIRED',
        'APPROVED',
        'REJECTED',
        'RELEASED',
    ];

    public const ACCESS_LEVELS = [
        'public',
        'client',
        'consultant',
        'project_manager',
        'procurement',
        'supplier',
        'internal',
    ];

    public const CLASSIFICATIONS = [
        'PUBLIC',
        'CLIENT_CONFIDENTIAL',
        'CONFIDENTIAL',
        'RESTRICTED',
        'INTERNAL',
    ];

    public const DOCUMENT_TYPES = [
        'GENERAL',
        'ARCHITECTURAL',
        'STRUCTURAL',
        'CIVIL',
        'MEP',
        'GEOTECHNICAL',
        'ENGINEERING',
        'CONTRACT',
        'BOQ',
        'HSE',
        'PROCUREMENT',
    ];

    public const SCAN_STATUSES = [
        'PENDING',
        'CLEAN',
        'INFECTED',
        'ERROR',
    ];

    protected $fillable = [
        'organization_id',
        'project_id',
        'title',
        'doc_number',
        'revision',
        'document_type',
        'status',
        'approval_state',
        'access_level',
        'classification',
        'prepared_by',
        'reviewed_by',
        'approved_by',
        'uploaded_by',
        'review_user_id',
        'approved_user_id',
        'released_user_id',
        'superseded_by',
        'issue_date',
        'description',
        'original_name',
        'stored_name',
        'mime_type',
        'size_bytes',
        'sha256',
        'scan_status',
        'scan_checked_at',
    ];

    protected function casts(): array
    {
        return [
            'organization_id' => 'integer',
            'project_id' => 'integer',
            'uploaded_by' => 'integer',
            'review_user_id' => 'integer',
            'approved_user_id' => 'integer',
            'released_user_id' => 'integer',
            'superseded_by' => 'integer',
            'size_bytes' => 'integer',
            'issue_date' => 'date',
            'scan_checked_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'review_user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_user_id');
    }

    public function releaser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_user_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(DocumentApprovalEvent::class)->orderBy('id');
    }
}
