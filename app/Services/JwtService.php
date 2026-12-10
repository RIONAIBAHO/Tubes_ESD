<?php

namespace App\Services;

use App\Models\User;
use RuntimeException;

/**
 * Layanan JSON Web Token (HS256) untuk autentikasi API stateless (PRD 5.4.1).
 * Access token berlaku 60 menit; Refresh token berlaku 7 hari.
 */
class JwtService
{
    public const ACCESS_TTL = 3600;      // 60 menit
    public const REFRESH_TTL = 604800;   // 7 hari

    public function issueAccessToken(User $user): string
    {
        $now = time();

        return $this->encode([
            'sub' => $user->id_user,
            'id_user' => $user->id_user,
            'role' => $user->role,
            'id_cabang' => $user->id_cabang,
            'type' => 'access',
            'iat' => $now,
            'exp' => $now + self::ACCESS_TTL,
        ]);
    }

    public function issueRefreshToken(User $user): string
    {
        $now = time();

        return $this->encode([
            'sub' => $user->id_user,
            'type' => 'refresh',
            'iat' => $now,
            'exp' => $now + self::REFRESH_TTL,
        ]);
    }

    public function decode(string $token, string $expectedType = 'access'): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new RuntimeException('Format token tidak valid.');
        }

        [$headerB64, $payloadB64, $sigB64] = $parts;
        $expectedSig = $this->base64UrlEncode(
            hash_hmac('sha256', "{$headerB64}.{$payloadB64}", $this->secret(), true)
        );

        if (! hash_equals($expectedSig, $sigB64)) {
            throw new RuntimeException('Tanda tangan token tidak valid.');
        }

        $payload = json_decode($this->base64UrlDecode($payloadB64), true);
        if (! is_array($payload) || ($payload['exp'] ?? 0) < time()) {
            throw new RuntimeException('Token telah kedaluwarsa.');
        }
        if (($payload['type'] ?? null) !== $expectedType) {
            throw new RuntimeException('Tipe token tidak sesuai.');
        }

        return $payload;
    }

    private function encode(array $payload): string
    {
        $header = $this->base64UrlEncode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $body = $this->base64UrlEncode(json_encode($payload));
        $sig = $this->base64UrlEncode(hash_hmac('sha256', "{$header}.{$body}", $this->secret(), true));

        return "{$header}.{$body}.{$sig}";
    }

    private function secret(): string
    {
        $key = (string) config('app.key');
        if (str_starts_with($key, 'base64:')) {
            $decoded = base64_decode(substr($key, 7), true);
            if ($decoded !== false) {
                return $decoded;
            }
        }

        return $key;
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): string
    {
        $pad = strlen($data) % 4;
        if ($pad > 0) {
            $data .= str_repeat('=', 4 - $pad);
        }

        return (string) base64_decode(strtr($data, '-_', '+/'));
    }
}
