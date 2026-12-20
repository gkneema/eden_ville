<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attachment extends Model
{
    protected $fillable = [
        'organization_id',
        'owner_type',
        'owner_id',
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
            'owner_id' => 'integer',
            'size_bytes' => 'integer',
            'scan_checked_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
