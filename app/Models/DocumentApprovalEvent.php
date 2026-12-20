<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

class DocumentApprovalEvent extends Model
{
    public $timestamps = false;

    public const ACTIONS = [
        'SUBMITTED',
        'REVIEWER_ASSIGNED',
        'STARTED_REVIEW',
        'REQUESTED_CHANGES',
        'APPROVED',
        'REJECTED',
        'RELEASED',
        'RECALLED',
    ];

    protected $fillable = [
        'document_id',
        'actor_user_id',
        'action',
        'from_status',
        'to_status',
        'comments',
        'previous_hash',
        'event_hash',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'document_id' => 'integer',
            'actor_user_id' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new RuntimeException('Document approval events are append-only and cannot be modified.');
        });

        static::deleting(function () {
            throw new RuntimeException('Document approval events are append-only and cannot be deleted.');
        });
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    public static function computeHash(
        int $documentId,
        int $actorUserId,
        string $action,
        ?string $fromStatus,
        ?string $toStatus,
        ?string $comments,
        string $createdAt,
        string $previousHash
    ): string {
        $payload = json_encode([
            'action' => $action,
            'actor' => $actorUserId,
            'comments' => $comments,
            'createdAt' => $createdAt,
            'documentId' => $documentId,
            'from' => $fromStatus,
            'previous' => $previousHash,
            'to' => $toStatus,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return hash('sha256', (string) $payload);
    }

    public static function verifyChainForDocument(int $documentId): bool
    {
        $events = self::query()
            ->where('document_id', $documentId)
            ->orderBy('id')
            ->get();

        $previous = 'GENESIS';
        foreach ($events as $event) {
            if ($event->previous_hash !== $previous) {
                return false;
            }

            $timestamp = $event->created_at?->utc()->format('Y-m-d H:i:s') ?? '';
            $expected = self::computeHash(
                $event->document_id,
                $event->actor_user_id,
                $event->action,
                $event->from_status,
                $event->to_status,
                $event->comments,
                $timestamp,
                $event->previous_hash
            );

            if (! hash_equals($expected, (string) $event->event_hash)) {
                return false;
            }

            $previous = $event->event_hash;
        }

        return true;
    }
}
