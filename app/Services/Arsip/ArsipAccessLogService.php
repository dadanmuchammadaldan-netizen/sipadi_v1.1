<?php

namespace App\Services\Arsip;

use App\Models\ArsipAccessLog;

class ArsipAccessLogService
{
    /**
     * TODO: standardize logging payload validation and retention hooks.
     *
     * @param array<string, mixed> $payload
     */
    public function log(array $payload): ArsipAccessLog
    {
        return ArsipAccessLog::query()->create($payload);
    }

    public function logPreviewSuccess(int $arsipId, ?int $arsipFileId, ?int $karyawanId, ?string $ipAddress, ?string $userAgent, ?string $requestId = null): ArsipAccessLog
    {
        return $this->log([
            'arsip_id' => $arsipId,
            'arsip_file_id' => $arsipFileId,
            'karyawan_id' => $karyawanId,
            'aksi' => 'preview',
            'is_success' => true,
            'failure_reason' => null,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'request_id' => $requestId,
            'created_at' => now(),
        ]);
    }

    public function logPreviewFailed(int $arsipId, ?int $arsipFileId, ?int $karyawanId, string $failureReason, ?string $ipAddress, ?string $userAgent, ?string $requestId = null): ArsipAccessLog
    {
        return $this->log([
            'arsip_id' => $arsipId,
            'arsip_file_id' => $arsipFileId,
            'karyawan_id' => $karyawanId,
            'aksi' => 'preview',
            'is_success' => false,
            'failure_reason' => $failureReason,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'request_id' => $requestId,
            'created_at' => now(),
        ]);
    }

    public function logDownloadSuccess(int $arsipId, ?int $arsipFileId, ?int $karyawanId, ?string $ipAddress, ?string $userAgent, ?string $requestId = null): ArsipAccessLog
    {
        return $this->log([
            'arsip_id' => $arsipId,
            'arsip_file_id' => $arsipFileId,
            'karyawan_id' => $karyawanId,
            'aksi' => 'download',
            'is_success' => true,
            'failure_reason' => null,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'request_id' => $requestId,
            'created_at' => now(),
        ]);
    }

    public function logDownloadFailed(int $arsipId, ?int $arsipFileId, ?int $karyawanId, string $failureReason, ?string $ipAddress, ?string $userAgent, ?string $requestId = null): ArsipAccessLog
    {
        return $this->log([
            'arsip_id' => $arsipId,
            'arsip_file_id' => $arsipFileId,
            'karyawan_id' => $karyawanId,
            'aksi' => 'download',
            'is_success' => false,
            'failure_reason' => $failureReason,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'request_id' => $requestId,
            'created_at' => now(),
        ]);
    }
}
