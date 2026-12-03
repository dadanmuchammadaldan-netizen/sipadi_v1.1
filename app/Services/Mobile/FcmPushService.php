<?php

namespace App\Services\Mobile;

use App\Models\Karyawan;
use App\Models\MobileDeviceToken;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmPushService
{
    public function send(Karyawan $user, string $title, string $body, array $data = []): int
    {
        if (! (bool) config('services.fcm.enabled', false)) {
            return 0;
        }

        $projectId = trim((string) config('services.fcm.project_id', ''));
        $clientEmail = trim((string) config('services.fcm.client_email', ''));
        $privateKey = trim((string) config('services.fcm.private_key', ''));

        $useHttpV1 = $projectId !== '' && $clientEmail !== '' && $privateKey !== '';

        if (! $useHttpV1) {
            return $this->sendLegacy($user, $title, $body, $data);
        }

        $accessToken = $this->accessToken($clientEmail, $privateKey);
        if ($accessToken === '') {
            return $this->sendLegacy($user, $title, $body, $data);
        }

        $tokens = MobileDeviceToken::query()
            ->where('user_id', (int) $user->id_karyawan)
            ->whereNull('revoked_at')
            ->pluck('device_token')
            ->filter(fn($token) => is_string($token) && trim($token) !== '')
            ->unique()
            ->values()
            ->all();

        if ($tokens === []) {
            return 0;
        }

        $sent = 0;

        foreach ($tokens as $token) {
            try {
                $response = Http::withToken($accessToken)->post(
                    sprintf('https://fcm.googleapis.com/v1/projects/%s/messages:send', $projectId),
                    [
                        'message' => [
                            'token' => $token,
                            'notification' => [
                                'title' => $title,
                                'body' => $body,
                            ],
                            'android' => [
                                'priority' => 'HIGH',
                                'notification' => [
                                    'channel_id' => 'sipadi_notifications',
                                ],
                            ],
                            'data' => $this->stringifyData(array_merge([
                                'title' => $title,
                                'body' => $body,
                            ], $data)),
                        ],
                    ]
                );

                if ($response->successful()) {
                    $sent++;
                } else {
                    Log::warning('FCM push delivery failed.', [
                        'user_id' => $user->id_karyawan,
                        'device_token' => $token,
                        'status' => $response->status(),
                        'body' => $response->body(),
                    ]);
                }
            } catch (\Throwable $exception) {
                Log::warning('FCM push delivery threw an exception.', [
                    'user_id' => $user->id_karyawan,
                    'device_token' => $token,
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        return $sent;
    }

    private function sendLegacy(Karyawan $user, string $title, string $body, array $data = []): int
    {
        $serverKey = (string) config('services.fcm.server_key', '');
        if ($serverKey === '') {
            return 0;
        }

        $tokens = MobileDeviceToken::query()
            ->where('user_id', (int) $user->id_karyawan)
            ->whereNull('revoked_at')
            ->pluck('device_token')
            ->filter(fn($token) => is_string($token) && trim($token) !== '')
            ->unique()
            ->values()
            ->all();

        $sent = 0;

        foreach ($tokens as $token) {
            try {
                $response = Http::withHeaders([
                    'Authorization' => 'key=' . $serverKey,
                    'Content-Type' => 'application/json',
                ])->post('https://fcm.googleapis.com/fcm/send', [
                    'to' => $token,
                    'priority' => 'high',
                    'notification' => [
                        'title' => $title,
                        'body' => $body,
                    ],
                    'data' => array_merge([
                        'title' => $title,
                        'body' => $body,
                    ], $data),
                ]);

                if ($response->successful()) {
                    $sent++;
                }
            } catch (\Throwable $exception) {
                Log::warning('FCM legacy push delivery threw an exception.', [
                    'user_id' => $user->id_karyawan,
                    'device_token' => $token,
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        return $sent;
    }

    private function accessToken(string $clientEmail, string $privateKey): string
    {
        $cacheKey = sprintf('fcm.access_token.%s', hash('sha256', (string) config('services.fcm.project_id', 'default')));

        return Cache::remember($cacheKey, now()->addMinutes(50), function () use ($clientEmail, $privateKey): string {
            $jwt = $this->buildJwt($clientEmail, $privateKey);
            if ($jwt === '') {
                return '';
            }

            $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            if (! $response->successful()) {
                Log::warning('Unable to fetch Firebase access token.', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return '';
            }

            return (string) $response->json('access_token', '');
        });
    }

    private function buildJwt(string $clientEmail, string $privateKey): string
    {
        $issuedAt = time();
        $payload = [
            'iss' => $clientEmail,
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $issuedAt,
            'exp' => $issuedAt + 3600,
        ];

        $header = [
            'alg' => 'RS256',
            'typ' => 'JWT',
        ];

        $signingInput = $this->base64UrlEncode(json_encode($header, JSON_UNESCAPED_SLASHES) ?: '')
            . '.'
            . $this->base64UrlEncode(json_encode($payload, JSON_UNESCAPED_SLASHES) ?: '');

        $signature = '';
        $normalizedPrivateKey = str_replace('\n', "\n", trim($privateKey));
        $resource = openssl_pkey_get_private($normalizedPrivateKey);

        if ($resource === false) {
            Log::warning('Unable to load Firebase private key.');

            return '';
        }

        $signed = openssl_sign($signingInput, $signature, $resource, OPENSSL_ALGO_SHA256);
        openssl_pkey_free($resource);

        if (! $signed) {
            return '';
        }

        return $signingInput . '.' . $this->base64UrlEncode($signature);
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function stringifyData(array $data): array
    {
        $normalized = [];

        foreach ($data as $key => $value) {
            if (is_bool($value)) {
                $normalized[$key] = $value ? 'true' : 'false';

                continue;
            }

            if (is_scalar($value) || $value === null) {
                $normalized[$key] = (string) $value;

                continue;
            }

            $normalized[$key] = json_encode($value, JSON_UNESCAPED_SLASHES) ?: '';
        }

        return $normalized;
    }
}
