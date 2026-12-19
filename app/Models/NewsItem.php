<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NewsItem extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'source_id',
        'source_name',
        'source_url',
        'url',
        'url_hash',
        'title_hash',
        'title',
        'excerpt',
        'summary',
        'region',
        'topics',
        'published_at',
        'date_label',
        'fetched_at',
        'status',
        'approved_by',
        'approved_at',
        'origin',
    ];

    protected function casts(): array
    {
        return [
            'source_id' => 'integer',
            'approved_by' => 'integer',
            'published_at' => 'datetime',
            'fetched_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(NewsSource::class, 'source_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_APPROVED);
    }
}
