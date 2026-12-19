<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuditLogger
{
    private const REDACTED_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'new_password',
        'password_hash',
        'temporarypassword',
        'temp_password',
        'token',
        'secret',
        'api_key',
        'authorization',
        'cookie',
        'csrf',
    ];

    public function record(
        ?int $organizationId,
        string $action,
        string $entityType,
        int|string|null $entityId = null,
        array $detail = [],
        ?int $actorUserId = null,
        ?Request $request = null
    ): AuditLog {
        $sanitized = self::sanitize($detail);
        $detailJson = $sanitized === []
            ? null
            : json_encode($sanitized, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $timestamp = now()->utc()->format('Y-m-d H:i:s');
        $ipAddress = $request?->ip();
        $userAgent = $request ? substr((string) $request->userAgent(), 0, 255) : null;
        $entityIdStr = $entityId !== null ? (string) $entityId : null;

        return DB::transaction(function () use (
            $organizationId,
            $actorUserId,
            $action,
            $entityType,
            $entityIdStr,
            $detailJson,
            $ipAddress,
            $userAgent,
            $timestamp
        ) {
            $prevHash = AuditLog::query()->orderByDesc('id')->value('event_hash');
            $eventHash = self::computeHash(
                $prevHash,
                $organizationId,
                $actorUserId,
                $action,
                $entityType,
                $entityIdStr,
                $detailJson,
                $timestamp
            );

            return AuditLog::query()->create([
                'organization_id' => $organizationId,
                'actor_user_id' => $actorUserId,
                'action' => $action,
                'entity_type' => $entityType,
                'entity_id' => $entityIdStr,
                'detail_json' => $detailJson,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'prev_hash' => $prevHash,
                'event_hash' => $eventHash,
                'created_at' => $timestamp,
            ]);
        });
    }

    /**
     * Verify sequential cryptographic tamper-evidence across stored audit rows.
     *
     * @return array{valid: bool, checked: int, broken_id: int|null}
     */
    public static function verifyChain(): array
    {
        $prevHash = null;
        $checked = 0;

        foreach (AuditLog::query()->orderBy('id')->cursor() as $row) {
            $checked++;
            $timestamp = $row->created_at?->utc()->format('Y-m-d H:i:s') ?? '';
            $expected = self::computeHash(
                $prevHash,
                $row->organization_id,
                $row->actor_user_id,
                $row->action,
                $row->entity_type,
                $row->entity_id,
                $row->detail_json,
                $timestamp
            );

            if ($row->prev_hash !== $prevHash || ! hash_equals($expected, (string) $row->event_hash)) {
                return [
                    'valid' => false,
                    'checked' => $checked,
                    'broken_id' => $row->id,
                ];
            }

            $prevHash = $row->event_hash;
        }

        return [
            'valid' => true,
            'checked' => $checked,
            'broken_id' => null,
        ];
    }

    public static function computeHash(
        ?string $prevHash,
        ?int $organizationId,
        ?int $actorUserId,
        string $action,
        string $entityType,
        ?string $entityId,
        ?string $detailJson,
        string $timestamp
    ): string {
        $payload = implode('|', [
            $prevHash ?? 'GENESIS',
            (string) ($organizationId ?? ''),
            (string) ($actorUserId ?? ''),
            $action,
            $entityType,
            (string) ($entityId ?? ''),
            (string) ($detailJson ?? ''),
            $timestamp,
        ]);

        return hash('sha256', $payload);
    }

    private static function sanitize(array $data): array
    {
        $clean = [];

        foreach ($data as $key => $value) {
            $lowerKey = strtolower((string) $key);
            if (in_array($lowerKey, self::REDACTED_KEYS, true)) {
                $clean[$key] = '[REDACTED]';
                continue;
            }

            if (is_array($value)) {
                $clean[$key] = self::sanitize($value);
                continue;
            }

            $clean[$key] = $value;
        }

        return $clean;
    }
}
