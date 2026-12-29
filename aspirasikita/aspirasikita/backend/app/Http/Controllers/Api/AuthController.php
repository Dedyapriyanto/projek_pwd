<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Support\JwtService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AuthController extends Controller {
    public function register(Request $r) {
        $d = $r->validate([
            'nama' => 'required|string|max:120', 'nim_nip' => 'required|string|unique:pengguna',
            'email' => 'required|email|unique:pengguna', 'password' => 'required|min:8',
            'id_prodi' => 'nullable|exists:prodi,id_prodi',
        ]);
        $u = Pengguna::create([
            'nama' => $d['nama'], 'nim_nip' => $d['nim_nip'], 'email' => $d['email'],
            'id_prodi' => $d['id_prodi'] ?? null, 'password_hash' => Hash::make($d['password']), 'role' => 'mahasiswa',
        ]);
        return response()->json(['user' => $u, 'token' => JwtService::issue($u)], 201);
    }
    public function login(Request $r) {
        $d = $r->validate(['login' => 'required|string', 'password' => 'required|string']);
        $u = Pengguna::where('email', $d['login'])->orWhere('nim_nip', $d['login'])->first();
        if (!$u || !Hash::check($d['password'], $u->password_hash))
            return response()->json(['message' => 'Email/NIM atau kata sandi salah.'], 401);
        return response()->json(['user' => $u, 'token' => JwtService::issue($u)]);
    }
    public function profile() {
        $u = auth('api')->user();
        $stat = DB::table('pengaduan')
            ->where('id_pengguna', $u->id_pengguna)
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) as selesai")
            ->first();

        return response()->json([
            'user' => $u,
            'statistik' => [
                'aspirasi' => (int) $stat->total,
                'selesai' => (int) $stat->selesai,
                'dukungan' => DB::table('dukungan')
                    ->where('id_pengguna', $u->id_pengguna)
                    ->count(),
        ],
    ]);
    }

    public function updateProfile(Request $r) {
        $u = auth('api')->user();
        $d = $r->validate([
            'nama' => 'required|string|max:120',
            'email' => ['required', 'email', Rule::unique('pengguna', 'email')->ignore($u->id_pengguna, 'id_pengguna')],
            'id_prodi' => 'nullable|exists:prodi,id_prodi',
    ]);
    $u->update($d);
    return response()->json($u->fresh());
    }

    public function updatePassword(Request $r) {
    $u = auth('api')->user();
    $d = $r->validate(['password_lama' => 'required|string', 'password_baru' => 'required|string|min:8']);
    if (!Hash::check($d['password_lama'], $u->password_hash))
        return response()->json(['message' => 'Kata sandi lama salah.'], 422);
    $u->update(['password_hash' => Hash::make($d['password_baru'])]);
    return response()->json(['ok' => true]);
    }
    public function me() { return response()->json(auth('api')->user()); }

    /**
     * POST /api/login — autentikasi email + password, menghasilkan JWT.
     * Hanya email & password yang dibaca; field lain (mis. "role") diabaikan.
     */
    public function jwtLogin(Request $r) {
        $d = $r->validate(['email' => 'required|email', 'password' => 'required|string']);
        $u = Pengguna::where('email', $d['email'])->first();
        if (!$u || !Hash::check($d['password'], $u->password_hash))
            return response()->json(['message' => 'Email atau kata sandi salah.'], 401);
        return response()->json([
            'token_type' => 'Bearer',
            'access_token' => JwtService::issue($u),
            'expires_in' => JwtService::ttl(),
            'user' => $this->identity($u),
        ]);
    }

    /** GET /api/me — identitas & role pengguna dari token yang sedang dipakai. */
    public function jwtMe() {
        $u = auth('api')->user();
        $p = auth('api')->payload();
        return response()->json([
            'user' => $this->identity($u),
            'token' => ['jti' => $p->jti, 'issued_at' => $p->iat, 'expires_at' => $p->exp],
        ]);
    }

    /** POST /api/logout — mencabut token saat ini (jti masuk daftar revoked). */
    public function logout() {
        JwtService::revoke(auth('api')->payload());
        return response()->json(['message' => 'Logout berhasil. Token sudah tidak berlaku.']);
    }

    private function identity(Pengguna $u): array {
        return [
            'id_pengguna' => $u->id_pengguna, 'nama' => $u->nama, 'email' => $u->email,
            'nim_nip' => $u->nim_nip, 'role' => $u->accessRole(), 'role_detail' => $u->role,
        ];
    }
}
