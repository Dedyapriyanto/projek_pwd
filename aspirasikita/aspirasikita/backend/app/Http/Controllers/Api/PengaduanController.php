<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PengaduanController extends Controller {
    private function base() {
        return DB::table('pengaduan as p')
            ->join('kategori as k', 'k.id_kategori', '=', 'p.id_kategori')
            ->join('pengguna as u', 'u.id_pengguna', '=', 'p.id_pengguna')
            ->selectRaw('p.id_pengaduan, p.id_kategori, p.kode_tiket, p.judul, p.isi, p.lokasi, p.status, p.created_at, k.nama_kategori,
                case when p.is_anonim then null else u.nama end as pelapor,
                (select count(*) from dukungan d where d.id_pengaduan = p.id_pengaduan) as total_dukungan');
    }
    private function staff(): bool { return in_array(auth('api')->user()->role, ['admin', 'petugas']); }

    public function index(Request $r) {
        $q = $this->base()->orderByDesc('p.created_at');
        if ($r->filled('status')) $q->where('p.status', $r->status);
        if ($r->boolean('mine')) $q->where('p.id_pengguna', auth('api')->id());
        return response()->json($q->paginate(20));
    }

    public function store(Request $r) {
        $d = $r->validate([
            'judul' => 'required|max:200', 'isi' => 'required', 'lokasi' => 'nullable|max:200',
            'id_kategori' => 'required|exists:kategori,id_kategori', 'is_anonim' => 'boolean',
        ]);
        $uid = auth('api')->id();
        $dup = DB::table('pengaduan')->where('id_pengguna', $uid)->where('judul', $d['judul'])
            ->where('isi', $d['isi'])->where('created_at', '>', now()->subSeconds(30))->value('id_pengaduan');
        if ($dup) return response()->json(['id_pengaduan' => $dup, 'duplikat' => true], 200);
        $id = DB::table('pengaduan')->insertGetId($d + [
            'kode_tiket' => 'ASP-' . date('ymd') . '-' . Str::upper(Str::random(5)),
            'id_pengguna' => $uid, 'status' => 'diajukan', 'created_at' => now(),
        ], 'id_pengaduan');
        ActivityLogger::status($id, $uid, null, 'diajukan');
        return response()->json(['id_pengaduan' => $id], 201);
    }

    public function show(int $id) {
        $p = $this->base()->where('p.id_pengaduan', $id)->first();
        abort_if(!$p, 404, 'Aspirasi tidak ditemukan.');
        $p->sudah_dukung = DB::table('dukungan')->where(['id_pengaduan' => $id, 'id_pengguna' => auth('api')->id()])->exists();
        $p->tanggapan = DB::table('tanggapan as t')->join('pengguna as u', 'u.id_pengguna', '=', 't.id_pengguna')
            ->where('t.id_pengaduan', $id)->orderBy('t.created_at')->get(['t.isi', 't.created_at', 'u.nama', 'u.role']);
        $p->riwayat = DB::table('riwayat_status')->where('id_pengaduan', $id)->orderBy('waktu')->get(['status_lama', 'status_baru', 'waktu']);
        $p->lampiran = DB::table('lampiran')->where('id_pengaduan', $id)->orderBy('id_lampiran')->get(['id_lampiran', 'nama_file', 'tipe_file']);
        $p->milik_saya = DB::table('pengaduan')->where('id_pengaduan', $id)->where('id_pengguna', auth('api')->id())->exists();
        return response()->json($p);
    }

    private function bolehUbah(int $id) {
        $p = DB::table('pengaduan')->where('id_pengaduan', $id)->first();
        abort_if(!$p, 404, 'Aspirasi tidak ditemukan.');
        $u = auth('api')->user();
        $staff = in_array($u->role, ['admin', 'petugas']);
        abort_unless($staff || (int) $p->id_pengguna === (int) $u->id_pengguna, 403, 'Bukan aspirasi Anda.');
        abort_if(!$staff && $p->status !== 'diajukan', 409, 'Aspirasi yang sudah diproses tidak dapat diubah atau dihapus.');
        return $p;
    }

    public function update(Request $r, int $id) {
        $this->bolehUbah($id);
        $d = $r->validate([
            'judul' => 'sometimes|required|max:200',
            'isi' => 'sometimes|required',
            'lokasi' => 'nullable|max:200',
            'id_kategori' => 'sometimes|required|exists:kategori,id_kategori',
        ]);
        abort_if(!$d, 422, 'Tidak ada data yang diubah.');
        DB::table('pengaduan')->where('id_pengaduan', $id)->update($d);
        return response()->json(['ok' => true]);
    }

    public function destroy(int $id) {
        $this->bolehUbah($id);
        foreach (DB::table('lampiran')->where('id_pengaduan', $id)->pluck('path_file') as $path) Storage::delete($path);
        DB::table('pengaduan')->where('id_pengaduan', $id)->delete();
        return response()->noContent();
    }

    public function tanggapan(Request $r, int $id) {
        $d = $r->validate(['isi' => 'required|string']);
        abort_unless(DB::table('pengaduan')->where('id_pengaduan', $id)->exists(), 404);
        DB::table('tanggapan')->insert($d + ['id_pengaduan' => $id, 'id_pengguna' => auth('api')->id(), 'created_at' => now()]);
        return response()->json(['ok' => true], 201);
    }

    public function status(Request $r, int $id) {
        abort_unless($this->staff(), 403, 'Hanya petugas/admin.');
        $d = $r->validate(['status' => 'required|in:diajukan,diproses,selesai,ditolak']);
        $lama = DB::table('pengaduan')->where('id_pengaduan', $id)->value('status');
        abort_if($lama === null, 404);
        DB::table('pengaduan')->where('id_pengaduan', $id)->update(['status' => $d['status']]);
        ActivityLogger::status($id, auth('api')->id(), $lama, $d['status']);
        return response()->json(['status' => $d['status']]);
    }

    public function dukung(int $id) {
        abort_unless(DB::table('pengaduan')->where('id_pengaduan', $id)->exists(), 404, 'Aspirasi tidak ditemukan.');
        $w = ['id_pengguna' => auth('api')->id(), 'id_pengaduan' => $id];
        $ada = DB::table('dukungan')->where($w)->exists();
        $ada ? DB::table('dukungan')->where($w)->delete() : DB::table('dukungan')->insert($w + ['created_at' => now()]);
        return response()->json(['didukung' => !$ada]);
    }
}
