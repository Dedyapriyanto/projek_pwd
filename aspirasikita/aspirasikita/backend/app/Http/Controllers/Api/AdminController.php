<?php
namespace App\Http\Controllers\Api;
use Illuminate\Support\Facades\Hash;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;


class AdminController extends Controller {
    private function admin(): void {
        abort_unless(auth('api')->user()->role === 'admin', 403, 'Hanya admin.');
    }

    public function users(Request $r) {
        $this->admin();
        $q = DB::table('pengguna as u')
            ->leftJoin('prodi as p', 'p.id_prodi', '=', 'u.id_prodi')
            ->selectRaw('u.id_pengguna, u.nama, u.nim_nip, u.email, u.role, u.created_at, p.nama_prodi,
                (select count(*) from pengaduan x where x.id_pengguna = u.id_pengguna) as total_aspirasi')
            ->orderByDesc('u.created_at');
        if ($r->filled('q')) {
            $s = '%' . mb_strtolower($r->q) . '%';
            $q->where(fn ($w) => $w->whereRaw('lower(u.nama) like ?', [$s])
                ->orWhereRaw('lower(u.email) like ?', [$s])
                ->orWhereRaw('lower(u.nim_nip) like ?', [$s]));
        }
        return response()->json($q->paginate(20));
    }

    public function updateRole(Request $r, int $id) {
        $this->admin();
        $d = $r->validate([
            'role' => 'required|in:mahasiswa,dosen,petugas,admin'
        ]);
        abort_if($id === (int) auth('api')->id(), 422, 'Anda tidak dapat mengubah peran akun sendiri.');
        abort_unless(DB::table('pengguna')->where('id_pengguna', $id)->exists(), 404, 'Pengguna tidak ditemukan.');
        DB::table('pengguna')->where('id_pengguna', $id)->update(['role' => $d['role']]);
        return response()->json(['role' => $d['role']]);
    }

        public function activity() {
        $this->admin();
        return response()->json(
            DB::table('riwayat_status as h')
                ->join('pengaduan as p', 'p.id_pengaduan', '=', 'h.id_pengaduan')
                ->join('pengguna as u', 'u.id_pengguna', '=', 'h.id_pengguna')
                ->orderByDesc('h.waktu')
                ->selectRaw("h.id_riwayat, h.id_pengaduan, h.status_lama, h.status_baru, h.waktu,
                    p.kode_tiket, p.judul,
                    case when p.is_anonim and h.id_pengguna = p.id_pengguna then 'Anonim' else u.nama end as pelaku,
                    case when p.is_anonim and h.id_pengguna = p.id_pengguna then null else u.role end as role")
                ->paginate(30)
        );
    }

    public function kategoriIndex() {
        $this->admin();
        return response()->json(
            DB::table('kategori as k')
                ->leftJoin('unit_kerja as u', 'u.id_unit', '=', 'k.id_unit')
                ->orderBy('k.nama_kategori')
                ->get(['k.id_kategori', 'k.nama_kategori', 'k.id_unit', 'u.nama_unit'])
        );
    }

    public function kategoriStore(Request $r) {
        $this->admin();
        $d = $r->validate([
            'nama_kategori' => 'required|string|max:100|unique:kategori,nama_kategori',
            'id_unit' => 'required|exists:unit_kerja,id_unit',
        ]);
        $id = DB::table('kategori')->insertGetId($d, 'id_kategori');
        return response()->json(['id_kategori' => $id], 201);
    }

    public function kategoriUpdate(Request $r, int $id) {
        $this->admin();
        abort_unless(DB::table('kategori')->where('id_kategori', $id)->exists(), 404, 'Kategori tidak ditemukan.');
        $d = $r->validate([
            'nama_kategori' => ['sometimes', 'required', 'string', 'max:100',
                Rule::unique('kategori', 'nama_kategori')->ignore($id, 'id_kategori')],
            'id_unit' => 'sometimes|required|exists:unit_kerja,id_unit',
        ]);
        if ($d) DB::table('kategori')->where('id_kategori', $id)->update($d);
        return response()->json(['message' => 'Kategori diperbarui']);
    }

    public function kategoriDestroy(int $id) {
        $this->admin();
        abort_unless(DB::table('kategori')->where('id_kategori', $id)->exists(), 404, 'Kategori tidak ditemukan.');
        abort_if(DB::table('pengaduan')->where('id_kategori', $id)->exists(), 409,
            'Kategori masih dipakai pengaduan, tidak bisa dihapus.');
        DB::table('kategori')->where('id_kategori', $id)->delete();
        return response()->noContent();
    }
    public function storeDosen(Request $r)
    {
        $this->admin();

        $d = $r->validate([
            'nama' => 'required|string|max:120',
            'nim_nip' => 'required|string|max:30|unique:pengguna,nim_nip',
            'email' => 'required|email|max:255|unique:pengguna,email',
            'password' => 'required|string|min:8|max:255',
        ]);

        $id = DB::table('pengguna')->insertGetId([
            'nama' => $d['nama'],
            'nim_nip' => $d['nim_nip'],
            'email' => $d['email'],
            'password_hash' => Hash::make($d['password']),
            'role' => 'dosen',
        ]);

        return response()->json([
            'message' => 'Akun dosen berhasil dibuat.',
            'id_pengguna' => $id,
            'role' => 'dosen',
        ], 201);
    }
}
