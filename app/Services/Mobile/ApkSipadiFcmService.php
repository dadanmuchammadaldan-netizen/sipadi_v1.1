<?php

namespace App\Services\Mobile;

use App\Models\ApkSipadiFcm;
use App\Models\Karyawan;
use Illuminate\Support\Facades\DB;

class ApkSipadiFcmService
{
    /**
     * @param array{installation_uuid:string,fcm_token:string,device_platform:string,device_brand?:string|null,device_model?:string|null,android_version?:string|null,app_version?:string|null} $payload
     *
     * @return array{device:ApkSipadiFcm,created:bool,matched_by_token:bool,token_rotated:bool}
     */
    public function register(Karyawan $user, array $payload): array
    {
        $now = now();
        $tokenHash = hash('sha256', $payload['fcm_token']);

        return DB::transaction(function () use ($user, $payload, $now, $tokenHash): array {
            $device = ApkSipadiFcm::query()
                ->where('installation_uuid', $payload['installation_uuid'])
                ->lockForUpdate()
                ->first();

            $matchedByToken = false;

            if (! $device) {
                $device = ApkSipadiFcm::query()
                    ->where('token_hash', $tokenHash)
                    ->lockForUpdate()
                    ->first();

                $matchedByToken = $device instanceof ApkSipadiFcm;
            }

            $created = false;

            if (! $device) {
                $device = new ApkSipadiFcm();
                $device->installation_uuid = $payload['installation_uuid'];
                $created = true;
            }

            $previousTokenHash = $device->token_hash;

            $device->id_karyawan = (int) $user->id_karyawan;
            $device->installation_uuid = $payload['installation_uuid'];
            $device->device_platform = 'android';
            $device->device_brand = $payload['device_brand'] ?? null;
            $device->device_model = $payload['device_model'] ?? null;
            $device->android_version = $payload['android_version'] ?? null;
            $device->app_version = $payload['app_version'] ?? null;
            $device->fcm_token = $payload['fcm_token'];
            $device->token_hash = $tokenHash;
            $device->is_active = true;
            $device->last_seen_at = $now;
            $device->revoked_at = null;
            $device->revoked_reason = null;

            if ($created) {
                $device->bound_at = $now;
            }

            $tokenRotated = $created || $previousTokenHash !== $tokenHash;

            if ($tokenRotated) {
                $device->last_token_refresh_at = $now;
            }

            $device->save();

            return [
                'device' => $device->fresh(),
                'created' => $created,
                'matched_by_token' => $matchedByToken,
                'token_rotated' => $tokenRotated,
            ];
        }, 3);
    }
}
