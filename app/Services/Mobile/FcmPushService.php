<?php

namespace App\Services\Mobile;

use App\Models\MobileDeviceToken;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmPushService
{
    /**
     * Send push notification to all registered devices of a Karyawan.
     * Safe no-op when Firebase Service Account JSON is not yet configured.
     *
     * @param  array<string, string>  $data
     */
    public function sendToUser(int $karyawanId, string $title, string $body, array $data = []): bool
    {
        $credentials = $this->loadCredentials();
        if ($credentials === null) {
            return false;
        }

        $tokens = MobileDeviceToken::query()
            ->where('user_id', $karyawanId)
            ->pluck('device_token')
            ->filter(fn ($t) => is_string($t) && trim($t) !== '')
            ->unique()
            ->values()
            ->all();

        if ($tokens === []) {
            return false;
        }

        $accessToken = $this->fetchAccessToken($credentials);
        if ($accessToken === null) {
            return false;
        }

        $projectId = (string) ($credentials['project_id'] ?? '');
        if ($projectId === '') {
            return false;
        }

        $endpoint = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";
        $sentAny = false;

        foreach ($tokens as $token) {
            $response = Http::withToken($accessToken)
                ->timeout(8)
                ->post($endpoint, [
                    'message' => [
                        'token' => $token,
                        'notification' => [
                            'title' => $title,
                            'body' => $body,
                        ],
                        'data' => array_map('strval', $data),
                    ],
                ]);

            if ($response->successful()) {
                $sentAny = true;
            } else {
                Log::warning('FCM push failed', [
                    'user_id' => $karyawanId,
                    'status' => $response->status(),
                ]);
            }
        }

        return $sentAny;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function loadCredentials(): ?array
    {
        $configuredPath = (string) env('FIREBASE_CREDENTIALS', storage_path('app/firebase-service-account.json'));
        if ($configuredPath === '' || ! is_file($configuredPath)) {
            return null;
        }

        $decoded = json_decode((string) file_get_contents($configuredPath), true);

        return is_array($decoded) && isset($decoded['client_email'], $decoded['private_key'], $decoded['project_id'])
            ? $decoded
            : null;
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    private function fetchAccessToken(array $credentials): ?string
    {
        $now = time();
        $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT'], JSON_THROW_ON_ERROR));
        $claimSet = $this->base64UrlEncode(json_encode([
            'iss' => $credentials['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        ], JSON_THROW_ON_ERROR));

        $signature = '';
        $signed = openssl_sign($header . '.' . $claimSet, $signature, (string) $credentials['private_key'], OPENSSL_ALGO_SHA256);
        if (! $signed) {
            return null;
        }

        $jwt = $header . '.' . $claimSet . '.' . $this->base64UrlEncode($signature);

        $response = Http::asForm()
            ->timeout(8)
            ->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

        if (! $response->successful()) {
            return null;
        }

        $token = $response->json('access_token');

        return is_string($token) && $token !== '' ? $token : null;
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
