<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;
use ZipArchive;

class VaultFileService
{
    public const ALLOWED_EXTENSIONS = [
        'pdf' => 'application/pdf',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls' => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'dwg' => 'application/acad',
        'dxf' => 'application/dxf',
        'ifc' => 'application/x-step',
        'ifczip' => 'application/zip',
        'csv' => 'text/csv',
        'txt' => 'text/plain',
    ];

    public function __construct(private readonly MalwareScannerService $scanner)
    {
    }

    public function sanitizeDisplayName(string $name): string
    {
        $normalized = str_replace('\\', '/', $name);
        $base = basename($normalized);
        $cleaned = preg_replace('/[^A-Za-z0-9._-]+/', '_', $base) ?? 'upload';
        $trimmed = trim($cleaned, '._');

        return substr($trimmed !== '' ? $trimmed : 'upload', 0, 120);
    }

    /**
     * Validate magic bytes/containers, compute SHA-256, scan for malware, and store cleanly outside webroot.
     *
     * @return array{original_name: string, stored_name: string, mime_type: string, size_bytes: int, sha256: string, scan_status: string, scan_checked_at: mixed}
     */
    public function storeUpload(UploadedFile $file, string $ownerType, int $ownerId, string $errorField = 'file'): array
    {
        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                $errorField => 'The uploaded file failed to transfer cleanly.',
            ]);
        }

        $displayName = $this->sanitizeDisplayName((string) $file->getClientOriginalName());
        $ext = strtolower(pathinfo($displayName, PATHINFO_EXTENSION));

        if (! isset(self::ALLOWED_EXTENSIONS[$ext])) {
            throw ValidationException::withMessages([
                $errorField => "File extension '.{$ext}' is not permitted in the controlled vault.",
            ]);
        }

        $maxMb = max(1, (int) config('efios.max_upload_mb', 10));
        $maxBytes = $maxMb * 1024 * 1024;
        $sourcePath = $file->getRealPath();

        if (! $sourcePath || ! is_file($sourcePath)) {
            throw ValidationException::withMessages([
                $errorField => 'Unable to read temporary upload stream.',
            ]);
        }

        $size = filesize($sourcePath);
        if ($size === false || $size <= 0) {
            throw ValidationException::withMessages([
                $errorField => "Uploaded file '{$displayName}' is empty.",
            ]);
        }

        if ($size > $maxBytes) {
            throw ValidationException::withMessages([
                $errorField => "Uploaded file exceeds maximum allowed {$maxMb} MB limit.",
            ]);
        }

        $vaultDir = $this->vaultDirectory();
        if (! is_dir($vaultDir)) {
            File::makeDirectory($vaultDir, 0750, true);
        }

        $storedName = sprintf('%s-%d-%s.%s', $ownerType, $ownerId, bin2hex(random_bytes(16)), $ext);
        $destPath = $vaultDir.DIRECTORY_SEPARATOR.$storedName;
        $tempPath = $destPath.'.part';

        try {
            $copied = @copy($sourcePath, $tempPath);
            if (! $copied || ! @rename($tempPath, $destPath)) {
                throw new HttpException(500, 'Could not persist file inside controlled vault.');
            }
        } catch (Throwable $e) {
            @unlink($tempPath);
            @unlink($destPath);
            throw $e;
        }

        $head = @file_get_contents($destPath, false, null, 0, 65536);
        if (! is_string($head) || ! $this->validateContainer($ext, $destPath, $head)) {
            @unlink($destPath);
            throw ValidationException::withMessages([
                $errorField => "File contents do not match an authentic .{$ext} specification.",
            ]);
        }

        $sha256 = (string) hash_file('sha256', $destPath);

        try {
            $scanResult = $this->scanner->scanFile($destPath);
        } catch (Throwable $e) {
            @unlink($destPath);
            throw new HttpException(503, 'Malware scanner error; upload discarded safely.', $e);
        }

        $scanStatus = $scanResult['status'] ?? 'ERROR';
        $scanCheckedAt = $scanResult['checked_at'] ?? null;

        if ($scanStatus === 'INFECTED') {
            @unlink($destPath);
            throw ValidationException::withMessages([
                $errorField => 'The uploaded file was rejected by malware scanning.',
            ]);
        }

        if (in_array($scanStatus, ['PENDING', 'ERROR'], true) && config('efios.require_malware_scan')) {
            @unlink($destPath);
            throw new HttpException(503, 'Secure malware scanning is required in this environment but is currently unavailable.');
        }

        return [
            'original_name' => $displayName,
            'stored_name' => $storedName,
            'mime_type' => self::ALLOWED_EXTENSIONS[$ext],
            'size_bytes' => (int) $size,
            'sha256' => $sha256,
            'scan_status' => $scanStatus,
            'scan_checked_at' => $scanCheckedAt,
        ];
    }

    public function rescanStoredFile(string $storedName): array
    {
        $path = $this->resolveSafePath($storedName);
        if ($path === null || ! is_file($path)) {
            return ['status' => 'ERROR', 'checked_at' => null, 'missing' => true];
        }

        $result = $this->scanner->scanFile($path);
        $result['missing'] = false;

        return $result;
    }

    public function deleteStoredFile(?string $storedName): void
    {
        $path = $storedName ? $this->resolveSafePath($storedName) : null;
        if ($path !== null && is_file($path)) {
            @unlink($path);
        }
    }

    public function streamVerifiedDownload(string $storedName, string $downloadName, string $expectedSha256): BinaryFileResponse
    {
        $path = $this->resolveSafePath($storedName);
        if ($path === null || ! is_file($path)) {
            abort(404, 'Stored document binary is unavailable.');
        }

        $actualHash = (string) hash_file('sha256', $path);
        if (! hash_equals($expectedSha256, $actualHash)) {
            abort(409, 'Document integrity checksum mismatch; download blocked.');
        }

        $safeDownloadName = $this->sanitizeDisplayName($downloadName);

        return response()->download($path, $safeDownloadName, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function vaultDirectory(): string
    {
        return rtrim((string) config('efios.vault_dir', storage_path('app/vault')), '/\\');
    }

    private function resolveSafePath(string $storedName): ?string
    {
        $base = basename(str_replace('\\', '/', trim($storedName)));
        if ($base === '' || $base === '.' || $base === '..') {
            return null;
        }

        return $this->vaultDirectory().DIRECTORY_SEPARATOR.$base;
    }

    private function validateContainer(string $ext, string $path, string $head): bool
    {
        if (in_array($ext, ['docx', 'xlsx', 'ifczip'], true)) {
            return $this->validateZipPackage($ext, $path, $head);
        }

        if (in_array($ext, ['csv', 'txt'], true)) {
            return ! str_contains($head, "\x00") && mb_check_encoding($head, 'UTF-8');
        }

        if ($ext === 'ifc') {
            return str_contains($head, 'ISO-10303-21;');
        }

        if ($ext === 'doc' || $ext === 'xls') {
            return str_starts_with($head, "\xd0\xcf\x11\xe0");
        }

        if ($ext === 'webp') {
            return strlen($head) >= 12 && str_starts_with($head, 'RIFF') && substr($head, 8, 4) === 'WEBP';
        }

        if ($ext === 'dwg') {
            return in_array(substr($head, 0, 6), ['AC1012', 'AC1014', 'AC1015', 'AC1018', 'AC1021', 'AC1024', 'AC1027', 'AC1032'], true);
        }

        if ($ext === 'dxf') {
            $upper = strtoupper($head);

            return str_contains($upper, 'SECTION') || str_contains($upper, 'HEADER') || str_contains($upper, 'ENTITIES');
        }

        return match ($ext) {
            'pdf' => str_starts_with($head, '%PDF-'),
            'png' => str_starts_with($head, "\x89PNG\r\n\x1a\n"),
            'jpg', 'jpeg' => str_starts_with($head, "\xff\xd8\xff"),
            'gif' => str_starts_with($head, 'GIF87a') || str_starts_with($head, 'GIF89a'),
            default => false,
        };
    }

    private function validateZipPackage(string $ext, string $path, string $head): bool
    {
        if (! str_starts_with($head, "PK\x03\x04") || ! class_exists(ZipArchive::class)) {
            return false;
        }

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            return false;
        }

        try {
            $numFiles = $zip->numFiles;
            if ($numFiles < 1 || $numFiles > 10000) {
                return false;
            }

            $totalUncompressed = 0;
            $names = [];
            for ($i = 0; $i < $numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (! is_array($stat)) {
                    return false;
                }
                $name = str_replace('\\', '/', (string) ($stat['name'] ?? ''));
                if (str_starts_with($name, '/') || str_contains($name, '../')) {
                    return false;
                }

                $uncompSize = (int) ($stat['size'] ?? 0);
                $compSize = max(1, (int) ($stat['comp_size'] ?? 1));
                $totalUncompressed += $uncompSize;
                if ($totalUncompressed > 209715200 || ($uncompSize / $compSize) > 200) {
                    return false;
                }
                $names[$name] = true;
            }

            if ($ext === 'docx') {
                return isset($names['[Content_Types].xml'], $names['word/document.xml']);
            }
            if ($ext === 'xlsx') {
                return isset($names['[Content_Types].xml'], $names['xl/workbook.xml']);
            }

            foreach (array_keys($names) as $entryName) {
                if (str_ends_with(strtolower($entryName), '.ifc')) {
                    return true;
                }
            }

            return false;
        } finally {
            $zip->close();
        }
    }
}
