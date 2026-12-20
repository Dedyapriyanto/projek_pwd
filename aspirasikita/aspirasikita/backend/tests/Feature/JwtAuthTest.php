<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class JwtAuthTest extends TestCase
{
    use RefreshDatabase;

    private Pengguna $admin;
    private Pengguna $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = Pengguna::create(['nama' => 'Admin', 'nim_nip' => 'ADM1', 'email' => 'admin@test.id',
            'password_hash' => Hash::make('Admin123!'), 'role' => 'admin']);
        $this->user = Pengguna::create(['nama' => 'Mhs', 'nim_nip' => '2101', 'email' => 'mhs@test.id',
            'password_hash' => Hash::make('User1234!'), 'role' => 'mahasiswa']);
    }

    /** Kirim request baru dengan guard yang bersih (seperti request HTTP terpisah). */
    private function api(string $method, string $uri, ?string $token = null, array $data = [])
    {
        $this->app['auth']->forgetGuards();
        $headers = ['Accept' => 'application/json'];
        if ($token !== null) $headers['Authorization'] = "Bearer $token";
        return $this->json($method, $uri, $data, $headers);
    }

    private function login(string $email, string $password): string
    {
        return $this->api('POST', '/api/login', null, compact('email', 'password'))
            ->assertOk()->json('access_token');
    }

    private function decodePayload(string $jwt): array
    {
        return json_decode(JWT::urlsafeB64Decode(explode('.', $jwt)[1]), true);
    }

    public function test_login_admin_berhasil_dan_token_memuat_role(): void
    {
        $res = $this->api('POST', '/api/login', null, ['email' => 'admin@test.id', 'password' => 'Admin123!'])
            ->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.role', 'admin');

        $jwt = $res->json('access_token');
        $this->assertCount(3, explode('.', $jwt));
        $p = $this->decodePayload($jwt);
        $this->assertSame((string) $this->admin->id_pengguna, $p['sub']);
        $this->assertSame('admin', $p['access']);
        $this->assertSame('admin', $p['role']);
        $this->assertSame('admin@test.id', $p['email']);
        $this->assertArrayHasKey('jti', $p);
        $this->assertSame(3600, $p['exp'] - $p['iat']);
        $this->assertArrayNotHasKey('password_hash', $res->json('user'));
    }

    public function test_login_user_berhasil(): void
    {
        $jwt = $this->login('mhs@test.id', 'User1234!');
        $p = $this->decodePayload($jwt);
        $this->assertSame('user', $p['access']);
        $this->assertSame('mahasiswa', $p['role']);
    }

    public function test_password_salah_ditolak(): void
    {
        $this->api('POST', '/api/login', null, ['email' => 'admin@test.id', 'password' => 'salah'])
            ->assertStatus(401)->assertJsonMissingPath('access_token');
        $this->api('POST', '/api/login', null, ['email' => 'tidakada@test.id', 'password' => 'x'])
            ->assertStatus(401);
    }

    public function test_role_dari_request_login_diabaikan(): void
    {
        $res = $this->api('POST', '/api/login', null,
            ['email' => 'mhs@test.id', 'password' => 'User1234!', 'role' => 'admin', 'access' => 'admin'])
            ->assertOk()->assertJsonPath('user.role', 'user');
        $this->assertSame('user', $this->decodePayload($res->json('access_token'))['access']);
        $this->assertSame('mahasiswa', $this->user->fresh()->role);
    }

    public function test_me_menampilkan_identitas_dan_role_yang_benar(): void
    {
        $this->api('GET', '/api/me', $this->login('admin@test.id', 'Admin123!'))
            ->assertOk()
            ->assertJsonPath('user.id_pengguna', $this->admin->id_pengguna)
            ->assertJsonPath('user.email', 'admin@test.id')
            ->assertJsonPath('user.role', 'admin');

        $this->api('GET', '/api/me', $this->login('mhs@test.id', 'User1234!'))
            ->assertOk()
            ->assertJsonPath('user.id_pengguna', $this->user->id_pengguna)
            ->assertJsonPath('user.role', 'user')
            ->assertJsonPath('user.role_detail', 'mahasiswa');
    }

    public function test_endpoint_admin_menolak_user_dan_menerima_admin(): void
    {
        $this->api('GET', '/api/admin/users', $this->login('mhs@test.id', 'User1234!'))->assertStatus(403);
        $this->api('GET', '/api/admin/users', $this->login('admin@test.id', 'Admin123!'))->assertOk();
    }

    public function test_petugas_tetap_dianggap_user_bukan_admin(): void
    {
        Pengguna::create(['nama' => 'Ptg', 'nim_nip' => 'P1', 'email' => 'ptg@test.id',
            'password_hash' => Hash::make('Petugas1!'), 'role' => 'petugas']);
        $t = $this->login('ptg@test.id', 'Petugas1!');
        $this->api('GET', '/api/admin/activity', $t)->assertStatus(403);
        $this->api('GET', '/api/user/ringkasan', $t)->assertOk();
    }

    public function test_endpoint_user_menolak_admin_dan_menerima_user(): void
    {
        $this->api('GET', '/api/user/ringkasan', $this->login('admin@test.id', 'Admin123!'))->assertStatus(403);
        $this->api('GET', '/api/user/ringkasan', $this->login('mhs@test.id', 'User1234!'))
            ->assertOk()->assertJsonPath('total_aspirasi', 0);
    }

    public function test_request_tanpa_token_ditolak_401(): void
    {
        foreach (['/api/me', '/api/admin/users', '/api/user/ringkasan', '/api/auth/me'] as $uri) {
            $this->api('GET', $uri)->assertStatus(401);
        }
        $this->api('POST', '/api/logout')->assertStatus(401);
    }

    public function test_token_palsu_ditolak_401(): void
    {
        $this->api('GET', '/api/me', 'bukan.token.jwt')->assertStatus(401);

        // Tanda tangan dengan kunci lain.
        $forged = JWT::encode(['iss' => config('app.url'), 'sub' => (string) $this->user->id_pengguna,
            'jti' => 'x', 'iat' => time(), 'exp' => time() + 600, 'role' => 'admin'],
            str_repeat('k', 40), 'HS256');
        $this->api('GET', '/api/me', $forged)->assertStatus(401);

        // Payload diubah (role dinaikkan ke admin) tanpa tanda tangan ulang.
        [$h, , $s] = explode('.', $this->login('mhs@test.id', 'User1234!'));
        $p = JWT::urlsafeB64Encode(json_encode(['sub' => (string) $this->admin->id_pengguna, 'role' => 'admin',
            'access' => 'admin', 'jti' => 'y', 'iss' => config('app.url'), 'iat' => time(), 'exp' => time() + 600]));
        $this->api('GET', '/api/admin/users', "$h.$p.$s")->assertStatus(401);

        // Algoritma "none".
        $none = JWT::urlsafeB64Encode('{"alg":"none","typ":"JWT"}') . '.' . $p . '.';
        $this->api('GET', '/api/me', $none)->assertStatus(401);
    }

    public function test_token_kedaluwarsa_ditolak_401(): void
    {
        $expired = JWT::encode(['iss' => config('app.url'), 'sub' => (string) $this->user->id_pengguna,
            'jti' => 'exp-1', 'iat' => time() - 7200, 'nbf' => time() - 7200, 'exp' => time() - 3600],
            config('app.jwt_secret'), 'HS256');
        $this->api('GET', '/api/me', $expired)->assertStatus(401);
    }

    public function test_token_dari_penerbit_lain_ditolak_401(): void
    {
        $t = JWT::encode(['iss' => 'https://evil.example', 'sub' => (string) $this->user->id_pengguna,
            'jti' => 'iss-1', 'iat' => time(), 'exp' => time() + 600], config('app.jwt_secret'), 'HS256');
        $this->api('GET', '/api/me', $t)->assertStatus(401);
    }

    public function test_logout_menginvalidasi_token(): void
    {
        $t = $this->login('mhs@test.id', 'User1234!');
        $this->api('GET', '/api/me', $t)->assertOk();

        $this->api('POST', '/api/logout', $t)->assertOk();
        $this->assertDatabaseCount('jwt_revoked_tokens', 1);

        $this->api('GET', '/api/me', $t)->assertStatus(401);
        $this->api('GET', '/api/auth/me', $t)->assertStatus(401);
        $this->api('POST', '/api/logout', $t)->assertStatus(401);

        // Token lain milik user yang sama tetap berlaku (logout per-token).
        $t2 = $this->login('mhs@test.id', 'User1234!');
        $this->api('GET', '/api/me', $t2)->assertOk();
    }

    public function test_endpoint_lama_tetap_berjalan(): void
    {
        $res = $this->api('POST', '/api/auth/login', null, ['login' => '2101', 'password' => 'User1234!'])
            ->assertOk()->assertJsonStructure(['user', 'token']);
        $this->api('GET', '/api/auth/me', $res->json('token'))
            ->assertOk()->assertJsonPath('role', 'mahasiswa');
        $this->api('GET', '/api/auth/profile', $res->json('token'))->assertOk();

        $this->api('POST', '/api/auth/register', null, ['nama' => 'Baru', 'nim_nip' => '9999',
            'email' => 'baru@test.id', 'password' => 'Rahasia123', 'role' => 'admin'])
            ->assertCreated()->assertJsonPath('user.role', 'mahasiswa');
    }

    public function test_tanpa_token_dan_tanpa_header_accept_json_tetap_401(): void
    {
        $this->app['auth']->forgetGuards();
        $this->get('/api/me')->assertStatus(401);
        $this->get('/api/admin/users', ['Authorization' => 'Bearer palsu'])->assertStatus(401);
    }
}
