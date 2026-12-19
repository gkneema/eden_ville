<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailOutbox extends Model
{
    protected $table = 'email_outbox';

    public const STATUS_PENDING = 'PENDING';

    public const STATUS_PROCESSING = 'PROCESSING';

    public const STATUS_SENT = 'SENT';

    public const STATUS_FAILED = 'FAILED';

    protected $fillable = [
        'organization_id',
        'recipient_json',
        'subject',
        'body',
        'reply_to',
        'status',
        'attempts',
        'locked_at',
        'last_error',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'organization_id' => 'integer',
            'attempts' => 'integer',
            'locked_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * @return list<string>
     */
    public function recipients(): array
    {
        $decoded = json_decode((string) $this->recipient_json, true);

        return is_array($decoded) ? array_values(array_filter($decoded, 'is_string')) : [];
    }
}
