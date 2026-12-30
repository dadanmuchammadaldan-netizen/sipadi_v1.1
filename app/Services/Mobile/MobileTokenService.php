<?php

namespace App\Services\Mobile;

use App\Models\Karyawan;
use Illuminate\Support\Str;

class MobileTokenService
{
    public const DEFAULT_TTL_SECONDS = 2592000; // 30 hari

    /**
     * Issue a stateless HMAC-SHA256 signed Bearer token for a Karyawan.
     */
    public function issue(Karyawan $karyawan, int $ttlSeconds = self::DEFAULT_TTL_SECONDS): string
    {
        $now = time();
        $payload = [
            'sub' => (int) $karyawan->id_karyawan,
            'nik' => (string) $karyawan->nik,
            'iat' => $now,
            'exp' => $now + max(60, $ttlSeconds),
            'jti' => bin2hex(random_bytes(8)),
        ];

        $encodedPayload = $this->base64UrlEncode(json_encode($payload, JSON_THROW_ON_ERROR));
        $signature = $this->sign($encodedPayload);

        return $encodedPayload . '.' . $signature;
    }

    /**
     * Verify token signature and expiration, returning the decoded payload or null.
     *
     * @return array<string, mixed>|null
     */
    public function verify(?string $token): ?array
    {
        if (! is_string($token) || trim($token) === '') {
            return null;
        }

        $parts = explode('.', trim($token));
        if (count($parts) !== 2) {
            return null;
        }

        [$encodedPayload, $providedSignature] = $parts;
        if ($encodedPayload === '' || $providedSignature === '') {
            return null;
        }

        $expectedSignature = $this->sign($encodedPayload);
        if (! hash_equals($expectedSignature, $providedSignature)) {
            return null;
        }

        $decoded = $this->base64UrlDecode($encodedPayload);
        if ($decoded === null) {
            return null;
        }

        $payload = json_decode($decoded, true);
        if (! is_array($payload) || ! isset($payload['sub'], $payload['exp'])) {
            return null;
        }

        if ((int) $payload['exp'] < time()) {
            return null;
        }

        return $payload;
    }

    private function sign(string $encodedPayload): string
    {
        return $this->base64UrlEncode(
            hash_hmac('sha256', $encodedPayload, $this->resolveSigningKey(), true)
        );
    }

    private function resolveSigningKey(): string
    {
        $key = (string) config('app.key', '');

        if (Str::startsWith($key, 'base64:')) {
            $decoded = base64_decode(substr($key, 7), true);
            if ($decoded !== false && $decoded !== '') {
                return $decoded;
            }
        }

        return $key !== '' ? $key : hash('sha256', __FILE__, true);
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): ?string
    {
        $padded = strtr($data, '-_', '+/');
        $remainder = strlen($padded) % 4;
        if ($remainder > 0) {
            $padded .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode($padded, true);

        return $decoded === false ? null : $decoded;
    }
}
