<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PengaduanController extends Controller
{
    // QUERY DASAR DATA ASPIRASI
    private function base()
    {
        return DB::table('pengaduan as p')
            ->join('kategori as k', 'k.id_kategori', '=', 'p.id_kategori')
            ->join('pengguna as u', 'u.id_pengguna', '=', 'p.id_pengguna')
            ->selectRaw('
                p.id_pengaduan,
                p.id_kategori,
                p.kode_tiket,
                p.judul,
                p.isi,
                p.lokasi,
                p.status,
                p.created_at,
                k.nama_kategori,
                CASE WHEN p.is_anonim THEN NULL ELSE u.nama END AS pelapor,
                (
                    SELECT COUNT(*)
                    FROM dukungan d
                    WHERE d.id_pengaduan = p.id_pengaduan
                ) AS total_dukungan
            ');
    }

    // MEMERIKSA ROLE ADMIN
    private function isAdmin(): bool
    {
        return auth('api')->user()?->role === 'admin';
    }

    // MEMERIKSA ROLE ADMIN ATAU DOSEN
    private function isAdminOrDosen(): bool
    {
        return in_array(
            auth('api')->user()?->role,
            ['admin', 'dosen'],
            true
        );
    }

    // MEMERIKSA ROLE ADMIN ATAU PETUGAS
    private function isStaff(): bool
    {
        return in_array(
            auth('api')->user()?->role,
            ['admin', 'petugas'],
            true
        );
    }

    // MEMERIKSA HAK AKSES UNTUK MENGUBAH ASPIRASI
    private function bolehUbah(int $id)
    {
        $p = DB::table('pengaduan')
            ->where('id_pengaduan', $id)
            ->first();

        abort_if(!$p, 404, 'Aspirasi tidak ditemukan.');

        $u = auth('api')->user();

        $staff = in_array($u?->role, ['admin', 'petugas'], true);

        abort_unless(
            $staff || (int) $p->id_pengguna === (int) $u?->id_pengguna,
            403,
            'Bukan aspirasi Anda.'
        );

        abort_if(
            !$staff && $p->status !== 'diajukan',
            409,
            'Aspirasi yang sudah diproses tidak dapat diubah atau dihapus.'
        );

        return $p;
    }

    // MENAMPILKAN DAFTAR ASPIRASI
    public function index(Request $r)
    {
        $d = $r->validate([
            'status' => 'nullable|in:diajukan,diproses,selesai,ditolak',
        ]);

        $q = $this->base()->orderByDesc('p.created_at');

        // Admin dan Dosen melihat semua aspirasi.
        // Mahasiswa hanya melihat aspirasi miliknya.
        if (!$this->isAdminOrDosen()) {
            $q->where('p.id_pengguna', auth('api')->id());
        }

        if (!empty($d['status'])) {
            $q->where('p.status', $d['status']);
        }

        return response()->json($q->paginate(20));
    }

    // MEMBUAT ASPIRASI BARU
    public function store(Request $r)
    {
        abort_unless(
            auth('api')->user()?->role === 'mahasiswa',
            403,
            'Hanya mahasiswa yang dapat membuat aspirasi.'
        );

        $d = $r->validate([
            'judul' => 'required|string|max:200',
            'isi' => 'required|string|max:5000',
            'lokasi' => 'nullable|string|max:200',
            'id_kategori' => 'required|integer|exists:kategori,id_kategori',
            'is_anonim' => 'sometimes|boolean',
        ]);

        $uid = auth('api')->id();

        // Mencegah pengiriman aspirasi duplikat dalam 30 detik.
        $dup = DB::table('pengaduan')
            ->where('id_pengguna', $uid)
            ->where('judul', $d['judul'])
            ->where('isi', $d['isi'])
            ->where('created_at', '>', now()->subSeconds(30))
            ->value('id_pengaduan');

        if ($dup) {
            return response()->json([
                'id_pengaduan' => $dup,
                'duplikat' => true,
            ], 200);
        }

        $id = DB::transaction(function () use ($d, $uid) {
            $id = DB::table('pengaduan')->insertGetId([
                'kode_tiket' => 'ASP-' . date('ymd') . '-' . Str::upper(Str::random(5)),
                'judul' => $d['judul'],
                'isi' => $d['isi'],
                'lokasi' => $d['lokasi'] ?? null,
                'id_kategori' => $d['id_kategori'],
                'is_anonim' => $d['is_anonim'] ?? false,
                'id_pengguna' => $uid,
                'status' => 'diajukan',
                'created_at' => now(),
            ], 'id_pengaduan');

            ActivityLogger::status(
                $id,
                $uid,
                null,
                'diajukan'
            );

            return $id;
        });

        return response()->json([
            'id_pengaduan' => $id,
        ], 201);
    }

    // MELIHAT DETAIL ASPIRASI
    public function show(int $id)
    {
        $p = $this->base()
            ->where('p.id_pengaduan', $id)
            ->first();

        abort_if(!$p, 404, 'Aspirasi tidak ditemukan.');

        // Admin dan Dosen boleh melihat semua detail aspirasi.
        // Mahasiswa hanya boleh melihat aspirasi miliknya.
        if (
            !$this->isAdminOrDosen() &&
            !DB::table('pengaduan')
                ->where('id_pengaduan', $id)
                ->where('id_pengguna', auth('api')->id())
                ->exists()
        ) {
            abort(403, 'Kamu tidak memiliki akses ke aspirasi ini.');
        }

        $p->sudah_dukung = DB::table('dukungan')
            ->where([
                'id_pengaduan' => $id,
                'id_pengguna' => auth('api')->id(),
            ])
            ->exists();

        $p->tanggapan = DB::table('tanggapan as t')
            ->join('pengguna as u', 'u.id_pengguna', '=', 't.id_pengguna')
            ->where('t.id_pengaduan', $id)
            ->orderBy('t.created_at')
            ->get([
                't.isi',
                't.created_at',
                'u.nama',
                'u.role',
            ]);

        $p->riwayat = DB::table('riwayat_status')
            ->where('id_pengaduan', $id)
            ->orderBy('waktu')
            ->get([
                'status_lama',
                'status_baru',
                'waktu',
            ]);

        $p->lampiran = DB::table('lampiran')
            ->where('id_pengaduan', $id)
            ->orderBy('id_lampiran')
            ->get([
                'id_lampiran',
                'nama_file',
                'tipe_file',
            ]);

        $p->milik_saya = DB::table('pengaduan')
            ->where('id_pengaduan', $id)
            ->where('id_pengguna', auth('api')->id())
            ->exists();

        return response()->json($p);
    }

    // MEMPERBARUI ASPIRASI
    public function update(Request $r, int $id)
    {
        $this->bolehUbah($id);

        $d = $r->validate([
            'judul' => 'sometimes|required|string|max:200',
            'isi' => 'sometimes|required|string|max:5000',
            'lokasi' => 'nullable|string|max:200',
            'id_kategori' => 'sometimes|required|exists:kategori,id_kategori',
        ]);

        abort_if(!$d, 422, 'Tidak ada data yang diubah.');

        DB::table('pengaduan')
            ->where('id_pengaduan', $id)
            ->update($d);

        return response()->json([
            'ok' => true,
        ]);
    }

    // MENGHAPUS ASPIRASI
    public function destroy(int $id)
    {
        $this->bolehUbah($id);

        foreach (
            DB::table('lampiran')
                ->where('id_pengaduan', $id)
                ->pluck('path_file') as $path
        ) {
            Storage::delete($path);
        }

        DB::table('pengaduan')
            ->where('id_pengaduan', $id)
            ->delete();

        return response()->noContent();
    }

    // MEMBERIKAN TANGGAPAN
    public function tanggapan(Request $r, int $id)
    {
        abort_unless(
            $this->isAdminOrDosen(),
            403,
            'Hanya admin atau dosen yang dapat memberikan tanggapan.'
        );

        $d = $r->validate([
            'isi' => 'required|string|max:3000',
        ]);

        abort_unless(
            DB::table('pengaduan')
                ->where('id_pengaduan', $id)
                ->exists(),
            404,
            'Aspirasi tidak ditemukan.'
        );

        DB::table('tanggapan')->insert([
            'isi' => $d['isi'],
            'id_pengaduan' => $id,
            'id_pengguna' => auth('api')->id(),
            'created_at' => now(),
        ]);

        return response()->json([
            'ok' => true,
        ], 201);
    }

    // MENGUBAH STATUS ASPIRASI
    public function status(Request $r, int $id)
    {
        abort_unless(
            $this->isAdmin(),
            403,
            'Hanya admin yang dapat mengubah status.'
        );

        $d = $r->validate([
            'status' => 'required|in:diajukan,diproses,selesai,ditolak',
        ]);

        $hasil = DB::transaction(function () use ($id, $d) {
            // Mengunci baris selama proses perubahan.
            $p = DB::table('pengaduan')
                ->where('id_pengaduan', $id)
                ->lockForUpdate()
                ->first();

            abort_if(!$p, 404, 'Aspirasi tidak ditemukan.');

            $lama = $p->status;

            // Tidak perlu mencatat riwayat jika status sama.
            if ($lama === $d['status']) {
                return $lama;
            }

            DB::table('pengaduan')
                ->where('id_pengaduan', $id)
                ->update([
                    'status' => $d['status'],
                ]);

            ActivityLogger::status(
                $id,
                auth('api')->id(),
                $lama,
                $d['status']
            );

            return $d['status'];
        });

        return response()->json([
            'status' => $hasil,
        ]);
    }

    // MEMBERIKAN ATAU MEMBATALKAN DUKUNGAN
    public function dukung(int $id)
    {
        abort_unless(
            auth('api')->user()?->role === 'mahasiswa',
            403,
            'Hanya mahasiswa yang dapat memberikan dukungan.'
        );

        $uid = auth('api')->id();

        $didukung = DB::transaction(function () use ($id, $uid) {
            // Mengunci aspirasi agar dua request bersamaan
            // tidak membuat dukungan ganda.
            $adaPengaduan = DB::table('pengaduan')
                ->where('id_pengaduan', $id)
                ->lockForUpdate()
                ->exists();

            abort_unless(
                $adaPengaduan,
                404,
                'Aspirasi tidak ditemukan.'
            );

            $w = [
                'id_pengguna' => $uid,
                'id_pengaduan' => $id,
            ];

            $ada = DB::table('dukungan')
                ->where($w)
                ->exists();

            if ($ada) {
                DB::table('dukungan')
                    ->where($w)
                    ->delete();

                return false;
            }

            DB::table('dukungan')->insert($w + [
                'created_at' => now(),
            ]);

            return true;
        });

        return response()->json([
            'didukung' => $didukung,
        ]);
    }
}
