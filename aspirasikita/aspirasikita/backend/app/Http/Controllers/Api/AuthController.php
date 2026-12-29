<?php

namespace App\Http\Controllers\Api;

use App\Auth\JwtGuard;
use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Support\JwtService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    // REGISTER
    public function register(Request $r)
    {
        $d = $r->validate([
            'nama' => 'required|string|max:120',
            'nim_nip' => 'required|string|unique:pengguna',
            'email' => 'required|email|unique:pengguna',
            'password' => 'required|string|min:8',
            'id_prodi' => 'nullable|exists:prodi,id_prodi',
        ]);

        $u = Pengguna::create([
            'nama' => $d['nama'],
            'nim_nip' => $d['nim_nip'],
            'email' => $d['email'],
            'id_prodi' => $d['id_prodi'] ?? null,
            'password_hash' => Hash::make($d['password']),
            'role' => 'mahasiswa',
        ]);

        return response()->json([
            'user' => $u,
            'token' => JwtService::issue($u),
        ], 201);
    }

    // LOGIN
    public function login(Request $r)
    {
        $d = $r->validate([
            'login' => 'required|string',
            'password' => 'required|string',
        ]);

        $u = Pengguna::where('email', $d['login'])
            ->orWhere('nim_nip', $d['login'])
            ->first();

        if (!$u || !Hash::check($d['password'], $u->password_hash)) {
            return response()->json([
                'message' => 'Email/NIM atau kata sandi salah.'
            ], 401);
        }

        return response()->json([
            'user' => $u,
            'token' => JwtService::issue($u),
        ]);
    }

    // PROFILE
    public function profile()
    {
        $u = auth('api')->user();

        if (!$u) {
            return response()->json([
                'message' => 'Unauthenticated.'
            ], 401);
        }

        $stat = DB::table('pengaduan')
            ->where('id_pengguna', $u->id_pengguna)
            ->selectRaw("
                COUNT(*) as total,
                SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) as selesai
            ")
            ->first();

        return response()->json([
            'user' => $u,
            'statistik' => [
                'aspirasi' => (int) ($stat->total ?? 0),
                'selesai' => (int) ($stat->selesai ?? 0),
                'dukungan' => DB::table('dukungan')
                    ->where('id_pengguna', $u->id_pengguna)
                    ->count(),
            ],
        ]);
    }

    // UPDATE PROFILE
    public function updateProfile(Request $r)
    {
        /** @var Pengguna|null $u */
        $u = auth('api')->user();

        if (!$u) {
            return response()->json([
                'message' => 'Unauthenticated.'
            ], 401);
        }

        $d = $r->validate([
            'nama' => 'required|string|max:120',
            'email' => [
                'required',
                'email',
                Rule::unique('pengguna', 'email')
                    ->ignore($u->id_pengguna, 'id_pengguna'),
            ],
            'id_prodi' => 'nullable|exists:prodi,id_prodi',
        ]);

        $u->update($d);

        return response()->json($u->fresh());
    }

    // UPDATE PASSWORD
    public function updatePassword(Request $r)
    {
        /** @var Pengguna|null $u */
        $u = auth('api')->user();

        if (!$u) {
            return response()->json([
                'message' => 'Unauthenticated.'
            ], 401);
        }

        $d = $r->validate([
            'password_lama' => 'required|string',
            'password_baru' => 'required|string|min:8',
        ]);

        if (!Hash::check($d['password_lama'], $u->password_hash)) {
            return response()->json([
                'message' => 'Kata sandi lama salah.'
            ], 422);
        }

        $u->update([
            'password_hash' => Hash::make($d['password_baru']),
        ]);

        return response()->json([
            'ok' => true
        ]);
    }

    // ME
    public function me()
    {
        return response()->json(auth('api')->user());
    }

    // JWT LOGIN
    public function jwtLogin(Request $r)
    {
        $d = $r->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $u = Pengguna::where('email', $d['email'])->first();

        if (!$u || !Hash::check($d['password'], $u->password_hash)) {
            return response()->json([
                'message' => 'Email atau kata sandi salah.'
            ], 401);
        }

        return response()->json([
            'token_type' => 'Bearer',
            'access_token' => JwtService::issue($u),
            'expires_in' => JwtService::ttl(),
            'user' => $this->identity($u),
        ]);
    }

    // JWT ME
    public function jwtMe()
    {
        /** @var JwtGuard $guard */
        $guard = Auth::guard('api');

        $u = $guard->user();
        $p = $guard->payload();

        if (!$u || !$p) {
            return response()->json([
                'message' => 'Unauthenticated.'
            ], 401);
        }

        return response()->json([
            'user' => $this->identity($u),
            'token' => [
                'jti' => $p->jti,
                'issued_at' => $p->iat,
                'expires_at' => $p->exp,
            ],
        ]);
    }

    // LOGOUT
    public function logout()
    {
        /** @var JwtGuard $guard */
        $guard = Auth::guard('api');

        $payload = $guard->payload();

        if (!$payload) {
            return response()->json([
                'message' => 'Unauthenticated.'
            ], 401);
        }

        JwtService::revoke($payload);

        return response()->json([
            'message' => 'Logout berhasil. Token sudah tidak berlaku.'
        ]);
    }

    // IDENTITY
    private function identity(Pengguna $u): array
    {
        return [
            'id_pengguna' => $u->id_pengguna,
            'nama' => $u->nama,
            'email' => $u->email,
            'nim_nip' => $u->nim_nip,
            'role' => $u->accessRole(),
            'role_detail' => $u->role,
        ];
    }
}
