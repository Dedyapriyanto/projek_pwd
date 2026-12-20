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
    private const ALG = 'HS256';

    /** Kunci HMAC dari config/app.php (JWT_SECRET). HS256 butuh minimal 32 byte. */
    private static function secret(): string {
        $secret = (string) config('app.jwt_secret');
        if (strlen($secret) < 32) {
            throw new RuntimeException('JWT_SECRET belum diatur atau kurang dari 32 karakter.');
        }
        return $secret;
    }

    public static function ttl(): int {
        return max(60, (int) config('app.jwt_ttl', 28800));
    }

    /**
     * Terbitkan JWT. Role SELALU diambil dari database (model Pengguna),
     * tidak pernah dari input request.
     */
    public static function issue(Pengguna $u): string {
        $now = time();
        return JWT::encode([
            'iss' => config('app.url'),
            'sub' => (string) $u->id_pengguna,
            'jti' => (string) Str::uuid(),
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + self::ttl(),
            'nama' => $u->nama,
            'email' => $u->email,
            'role' => $u->role,               // role asli: mahasiswa|petugas|admin
            'access' => $u->accessRole(),     // level RBAC: admin|user
        ], self::secret(), self::ALG);
    }

    /**
     * Verifikasi tanda tangan, masa berlaku (exp/nbf), penerbit, dan status pencabutan.
     *
     * @throws \Throwable jika token tidak valid
     */
    public static function decode(string $token): object {
        $payload = JWT::decode($token, new Key(self::secret(), self::ALG));
        if (($payload->iss ?? null) !== config('app.url')) {
            throw new UnexpectedValueException('Penerbit token tidak valid.');
        }
        if (empty($payload->sub) || empty($payload->jti) || empty($payload->exp)) {
            throw new UnexpectedValueException('Klaim token tidak lengkap.');
        }
        if (self::isRevoked($payload->jti)) {
            throw new UnexpectedValueException('Token sudah dicabut (logout).');
        }
        return $payload;
    }

    public static function isRevoked(string $jti): bool {
        return DB::table('jwt_revoked_tokens')->where('jti', $jti)->exists();
    }

    /** Cabut token (logout). Token tetap ditolak sampai masa berlakunya habis. */
    public static function revoke(object $payload): void {
        DB::table('jwt_revoked_tokens')->insertOrIgnore([
            'jti' => $payload->jti,
            'id_pengguna' => (int) $payload->sub,
            'expires_at' => date('Y-m-d H:i:s', (int) $payload->exp),
            'revoked_at' => now(),
        ]);
        // Bersihkan entri yang tokennya sudah kedaluwarsa (tidak perlu disimpan lagi).
        DB::table('jwt_revoked_tokens')->where('expires_at', '<', now())->delete();
    }
}
