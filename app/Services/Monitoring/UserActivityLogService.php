<?php

namespace App\Services\Monitoring;

use App\Models\Karyawan;
use App\Models\UserActivityLog;
use Illuminate\Support\Facades\Auth;
use Throwable;

class UserActivityLogService
{
    public function log(
        string $modul,
        string $aksi,
        ?string $deskripsi = null,
        $karyawan = null,
        bool $isSuccess = true,
        ?string $subjectType = null,
        ?string $subjectId = null,
    ): ?UserActivityLog {
        try {
            $actor = $karyawan instanceof Karyawan ? $karyawan : Auth::user();

            if (! $actor instanceof Karyawan) {
                $actor = null;
            }

            return UserActivityLog::query()->create([
                'karyawan_id' => $actor?->id_karyawan,
                'nama_karyawan_snapshot' => $actor?->nama_karyawan,
                'modul' => $modul,
                'aksi' => $aksi,
                'deskripsi' => $deskripsi,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'ip_address' => $this->currentIpAddress(),
                'user_agent' => $this->currentUserAgent(),
                'is_success' => $isSuccess,
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }

    private function currentIpAddress(): ?string
    {
        try {
            return request()->ip();
        } catch (Throwable) {
            return null;
        }
    }

    private function currentUserAgent(): ?string
    {
        try {
            return request()->userAgent();
        } catch (Throwable) {
            return null;
        }
    }
}
