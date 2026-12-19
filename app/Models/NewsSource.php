<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NewsSource extends Model
{
    public const REGIONS = [
        'kenya',
        'africa',
        'middle-east',
        'europe',
        'asia',
        'north-america',
        'south-america',
        'oceania',
        'global',
    ];

    protected $fillable = [
        'name',
        'url',
        'default_region',
        'enabled',
        'auto_approve',
        'relevance_filter',
        'last_fetched_at',
        'last_status',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'auto_approve' => 'boolean',
            'relevance_filter' => 'boolean',
            'last_fetched_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(NewsItem::class, 'source_id');
    }
}
