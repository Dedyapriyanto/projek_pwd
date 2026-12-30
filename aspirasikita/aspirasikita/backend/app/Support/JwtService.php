<?php

namespace App\Support;

use App\Models\Pengguna;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class JwtService
{
    /**
     * Mengambil secret JWT dari konfigurasi.
     */
    private static function secret(): string
    {
        $secret = config('jwt.secret');

        if (!is_string($secret) || $secret === '') {
            throw new RuntimeException('JWT_SECRET belum dikonfigurasi.');
        }

        return $secret;
    }

    /**
     * Masa berlaku token dalam detik.
     */
    public static function ttl(): int
    {
        return (int) config('jwt.ttl', 28800);
    }

    /**
     * Membuat token JWT baru.
     */
    public static function issue(Pengguna $u): string
    {
        $now = time();

        return JWT::encode([
            'iss' => config('app.url'),
            'sub' => $u->id_pengguna,
            'jti' => (string) Str::uuid(),
            'role' => $u->role,
            'iat' => $now,
            'exp' => $now + self::ttl(),
        ], self::secret(), 'HS256');
    }

    /**
     * Memeriksa dan membaca token JWT.
     */
    public static function decode(string $token): object
    {
        $payload = JWT::decode(
            $token,
            new Key(self::secret(), 'HS256')
        );

        if (empty($payload->jti)) {
            throw new RuntimeException('Token tidak memiliki ID.');
        }

        $revoked = DB::table('jwt_revoked_tokens')
            ->where('jti', $payload->jti)
            ->exists();

        if ($revoked) {
            throw new RuntimeException('Token sudah dicabut.');
        }

        return $payload;
    }

    /**
     * Mencabut token JWT.
     */
    public static function revoke(object $payload): void
    {
        if (empty($payload->jti) || empty($payload->exp)) {
            throw new RuntimeException('Payload token tidak valid.');
        }

        // Membersihkan token blacklist yang sudah kedaluwarsa.
        DB::table('jwt_revoked_tokens')
            ->where('expires_at', '<=', now())
            ->delete();

        DB::table('jwt_revoked_tokens')->updateOrInsert(
            ['jti' => $payload->jti],
            [
                'expires_at' => date('Y-m-d H:i:s', $payload->exp),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }
}
