<?php

namespace App\Http;

use App\Models\User;

/**
 * Token Bearer firmado con HS256 usando JWT_SECRET, sin dependencias externas.
 * La API del laboratorio es stateless: el token viaja en Authorization y no usa sesiones.
 */
final class ApiToken
{
    public static function issue(User $user, ?int $ttl = null): string
    {
        $ttl ??= (int) config('app.jwt_ttl', 3600);
        $now = time();

        $segments = [
            self::encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT'], JSON_THROW_ON_ERROR)),
            self::encode(json_encode([
                'sub' => $user->id,
                'name' => $user->name,
                'role' => $user->role,
                'iat' => $now,
                'exp' => $now + $ttl,
            ], JSON_THROW_ON_ERROR)),
        ];

        $segments[] = self::encode(hash_hmac('sha256', implode('.', $segments), self::secret(), true));

        return implode('.', $segments);
    }

    public static function user(?string $token): ?User
    {
        if (! $token) {
            return null;
        }

        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$header, $payload, $signature] = $parts;
        $expected = self::encode(hash_hmac('sha256', $header.'.'.$payload, self::secret(), true));

        if (! hash_equals($expected, $signature)) {
            return null;
        }

        $claims = json_decode(self::decode($payload), true);
        if (! is_array($claims) || ($claims['exp'] ?? 0) < time()) {
            return null;
        }

        return User::query()->whereKey($claims['sub'] ?? 0)->first();
    }

    private static function secret(): string
    {
        $secret = (string) config('app.jwt_secret');

        if ($secret === '') {
            throw new \RuntimeException('JWT_SECRET no está configurado.');
        }

        return $secret;
    }

    private static function encode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private static function decode(string $value): string
    {
        return (string) base64_decode(strtr($value, '-_', '+/'), true);
    }
}
