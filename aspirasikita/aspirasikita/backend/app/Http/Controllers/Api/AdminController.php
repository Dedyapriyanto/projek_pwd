<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
        $d = $r->validate(['role' => 'required|in:mahasiswa,petugas,admin']);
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
}