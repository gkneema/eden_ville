<?php

namespace App\Services;

use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\DB;
use Throwable;

class SchemaReadinessService
{
    /**
     * Check database connectivity and verify that all migrations on disk are applied.
     * Never exposes internal hostnames, credentials, or raw SQL errors.
     *
     * @return array{ready: bool, reason: string, pending: array<int, string>}
     */
    public function status(): array
    {
        try {
            DB::connection()->select('SELECT 1');
        } catch (Throwable) {
            return [
                'ready' => false,
                'reason' => 'database_unavailable',
                'pending' => [],
            ];
        }

        try {
            /** @var Migrator $migrator */
            $migrator = app('migrator');
            $repository = $migrator->getRepository();

            if (! $repository->repositoryExists()) {
                return [
                    'ready' => false,
                    'reason' => 'schema_not_initialized',
                    'pending' => array_keys($migrator->getMigrationFiles(database_path('migrations'))),
                ];
            }

            $files = $migrator->getMigrationFiles(database_path('migrations'));
            $ran = $repository->getRan();
            $pending = array_values(array_diff(array_keys($files), $ran));

            if ($pending !== []) {
                return [
                    'ready' => false,
                    'reason' => 'pending_migrations',
                    'pending' => $pending,
                ];
            }
        } catch (Throwable) {
            return [
                'ready' => false,
                'reason' => 'schema_check_failed',
                'pending' => [],
            ];
        }

        return [
            'ready' => true,
            'reason' => 'current',
            'pending' => [],
        ];
    }
}
