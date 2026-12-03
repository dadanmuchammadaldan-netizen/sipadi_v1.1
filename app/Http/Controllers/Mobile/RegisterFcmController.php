<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mobile\RegisterFcmRequest;
use App\Models\MobileDeviceToken;
use App\Models\Karyawan;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RegisterFcmController extends Controller
{
    public function __invoke(RegisterFcmRequest $request): JsonResponse
    {
        return $this->store($request);
    }

    public function store(RegisterFcmRequest $request): JsonResponse
    {
        $user = Auth::user();

        abort_unless($user instanceof Karyawan && (int) $user->status_id === 1, 403, 'Akun tidak aktif.');

        $validated = $request->validated();
        $deviceToken = trim((string) ($validated['device_token'] ?? $validated['fcm_token'] ?? ''));
        $platform = trim((string) ($validated['platform'] ?? $validated['device_platform'] ?? 'android'));
        $deviceName = trim((string) ($validated['device_name'] ?? ''));

        abort_if($deviceToken === '', 422, 'Device token wajib diisi.');

        $created = false;

        $device = DB::transaction(function () use ($user, $deviceToken, $platform, $deviceName, &$created): MobileDeviceToken {
            $device = null;

            if ($deviceName !== '') {
                $device = MobileDeviceToken::query()
                    ->where('user_id', (int) $user->id_karyawan)
                    ->where('platform', $platform)
                    ->where('device_name', $deviceName)
                    ->lockForUpdate()
                    ->first();
            }

            if (! $device) {
                $device = MobileDeviceToken::query()
                    ->where('device_token', $deviceToken)
                    ->lockForUpdate()
                    ->first();
            }

            if (! $device) {
                $device = new MobileDeviceToken();
                $created = true;
            }

            $device->user_id = (int) $user->id_karyawan;
            $device->device_token = $deviceToken;
            $device->platform = $platform === '' ? 'android' : $platform;
            $device->device_name = $deviceName !== '' ? $deviceName : null;
            $device->last_used_at = now();
            $device->revoked_at = null;
            $device->save();

            return $device->fresh();
        });

        return response()->json([
            'message' => $created
                ? 'Device token registered successfully.'
                : 'Device token updated successfully.',
            'data' => [
                'id' => $device->id,
                'user_id' => $device->user_id,
                'device_token' => $device->device_token,
                'platform' => $device->platform,
                'device_name' => $device->device_name,
                'last_used_at' => $device->last_used_at?->toISOString(),
                'revoked_at' => $device->revoked_at?->toISOString(),
                'created_at' => $device->created_at?->toISOString(),
                'updated_at' => $device->updated_at?->toISOString(),
            ],
            'meta' => [
                'created' => $created,
            ],
        ], $created ? 201 : 200);
    }

    public function destroy(RegisterFcmRequest $request): JsonResponse
    {
        $user = Auth::user();

        abort_unless($user instanceof Karyawan && (int) $user->status_id === 1, 403, 'Akun tidak aktif.');

        $validated = $request->validated();
        $deviceToken = trim((string) ($validated['device_token'] ?? $validated['fcm_token'] ?? ''));

        abort_if($deviceToken === '', 422, 'Device token wajib diisi.');

        $revoked = MobileDeviceToken::query()
            ->where('user_id', (int) $user->id_karyawan)
            ->where('device_token', $deviceToken)
            ->update([
                'revoked_at' => now(),
                'updated_at' => now(),
            ]);

        return response()->json([
            'message' => $revoked > 0
                ? 'Device token revoked successfully.'
                : 'Device token not found.',
            'meta' => [
                'deleted' => $revoked > 0,
                'revoked' => $revoked > 0,
            ],
        ]);
    }
}
