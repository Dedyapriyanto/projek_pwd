<?php

namespace App\Support;

use App\Models\Pengguna;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JwtService
{
    private static function secret(): string
    {
        $secret = config('jwt.secret');

        if (!is_string($secret) || $secret === '') {
            throw new \RuntimeException('JWT_SECRET belum dikonfigurasi.');
        }

        return $secret;
    }

    public static function issue(Pengguna $u): string
    {
        $now = time();

        return JWT::encode([
            'iss' => config('app.url'),
            'sub' => $u->id_pengguna,
            'role' => $u->role,
            'iat' => $now,
            'exp' => $now + (int) config('jwt.ttl', 28800),
        ], self::secret(), 'HS256');
    }

    public static function decode(string $token): object
    {
        return JWT::decode(
            $token,
            new Key(self::secret(), 'HS256')
        );
    }
}
