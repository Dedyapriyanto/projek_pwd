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
    // REGISTER MAHASISWA
    public function register(Request $r)
    {
        $d = $r->validate([
            'nama' => 'required|string|max:120',
            'nim_nip' => [
                'required',
                'string',
                'max:30',
                Rule::unique('pengguna', 'nim_nip'),
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('pengguna', 'email'),
            ],
            'password' => 'required|string|min:8|max:255',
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
            'message' => 'Registrasi berhasil.',
            'user' => $u->makeHidden(['password_hash']),
            'role' => $u->role,
            'redirect' => '/dashboard',
            'token' => JwtService::issue($u),
        ], 201);
    }

  
    // LOGIN
    public function login(Request $r)
    {
        $d = $r->validate([
            'login' => 'required|string|max:255',
            'password' => 'required|string|max:255',
        ]);

        $u = Pengguna::where(function ($query) use ($d) {
            $query->where('email', $d['login'])
                ->orWhere('nim_nip', $d['login']);
        })->first();

        if (!$u || !Hash::check($d['password'], $u->password_hash)) {
            return response()->json([
                'message' => 'Email/NIM/NIP atau kata sandi salah.',
            ], 401);
        }

        if (!in_array($u->role, ['admin', 'dosen', 'mahasiswa'], true)) {
            return response()->json([
                'message' => 'Role pengguna tidak dikenali.',
            ], 403);
        }

        $redirect = match ($u->role) {
            'admin' => '/admin/dashboard',
            'dosen' => '/dosen/dashboard',
            'mahasiswa' => '/dashboard',
        };

        return response()->json([
            'message' => 'Login berhasil.',
            'user' => $u->makeHidden(['password_hash']),
            'role' => $u->role,
            'redirect' => $redirect,
            'token' => JwtService::issue($u),
        ], 200);
    }


    // MELIHAT PROFIL DAN STATISTIK
    public function profile()
    {
        /** @var Pengguna|null $u */
        $u = auth('api')->user();

        if (!$u) {
            return response()->json([
                'message' => 'Unauthenticated.',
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
            'user' => $u->makeHidden(['password_hash']),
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
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $d = $r->validate([
            'nama' => 'required|string|max:120',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('pengguna', 'email')
                    ->ignore($u->id_pengguna, 'id_pengguna'),
            ],
            'id_prodi' => 'nullable|exists:prodi,id_prodi',
        ]);
        
        /** @var Pengguna|null $u */
        $u->update($d);

        return response()->json(
            $u->fresh()->makeHidden(['password_hash'])
        );
    }

    // UPDATE PASSWORD
    public function updatePassword(Request $r)
    {
        /** @var Pengguna|null $u */
        $u = auth('api')->user();

        if (!$u) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $d = $r->validate([
            'password_lama' => 'required|string',
            'password_baru' => 'required|string|min:8|max:255',
        ]);

        if (!Hash::check($d['password_lama'], $u->password_hash)) {
            return response()->json([
                'message' => 'Kata sandi lama salah.',
            ], 422);
        }

        $u->update([
            'password_hash' => Hash::make($d['password_baru']),
        ]);

        return response()->json([
            'message' => 'Kata sandi berhasil diperbarui.',
            'ok' => true,
        ]);
    }

    // ME
    public function me()
    {
        /** @var Pengguna|null $u */
        $u = auth('api')->user();

        if (!$u) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401);
        }

        return response()->json(
            $u->makeHidden(['password_hash'])
        );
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
                'message' => 'Email atau kata sandi salah.',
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
    /** @var Pengguna|null $u */
    public function jwtMe()
    {
        /** @var JwtGuard $guard */
        $guard = Auth::guard('api');

        $u = $guard->user();
        $p = $guard->payload();

        if (!$u || !$p) {
            return response()->json([
                'message' => 'Unauthenticated.',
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
                'message' => 'Unauthenticated.',
            ], 401);
        }

        JwtService::revoke($payload);

        return response()->json([
            'message' => 'Logout berhasil. Token sudah tidak berlaku.',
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
