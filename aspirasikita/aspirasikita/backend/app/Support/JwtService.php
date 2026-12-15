<?php
namespace App\Support;
use App\Models\Pengguna;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JwtService {
    public static function issue(Pengguna $u): string {
        $now = time();
        return JWT::encode([
        'iss' => config('app.url'), 'sub' => $u->id_pengguna, 'role' => $u->role,
        'iat' => $now, 'exp' => $now + config('app.jwt_ttl'),
    ], config('app.jwt_secret'), 'HS256');
    }
    public static function decode(string $token): object {
        return JWT::decode($token, new Key(config('app.jwt_secret'), 'HS256'));
}
}
