<?php

namespace App\Support;

use App\Models\Pengguna;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use UnexpectedValueException;

class JwtService {
    public static function issue(Pengguna $u): string {
        $now = time();

        return JWT::encode([
            'iss' => config('app.url'), 'sub' => $u->id_pengguna, 'role' => $u->role,
            'iat' => $now, 'exp' => $now + (int) env('JWT_TTL', 28800),
        ], env('JWT_SECRET'), 'HS256');
    }
    public static function decode(string $token): object {
        return JWT::decode($token, new Key(env('JWT_SECRET'), 'HS256'));
    }
}
