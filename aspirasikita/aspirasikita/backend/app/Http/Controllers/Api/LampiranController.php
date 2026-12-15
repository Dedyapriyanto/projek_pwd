<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class LampiranController extends Controller {
    public function store(Request $r, int $id) {
        $u = auth('api')->user();
        $p = DB::table('pengaduan')->where('id_pengaduan', $id)->first();
        abort_if(!$p, 404, 'Aspirasi tidak ditemukan.');
        abort_unless((int) $p->id_pengguna === (int) $u->id_pengguna || in_array($u->role, ['admin', 'petugas']), 403, 'Bukan aspirasi Anda.');
        $r->validate([
            'files' => 'required|array|max:5',
            'files.*' => 'file|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);
        $ada = DB::table('lampiran')->where('id_pengaduan', $id)->count();
        abort_if($ada + count($r->file('files')) > 10, 422, 'Maksimal 10 lampiran per aspirasi.');
        foreach ($r->file('files') as $f) {
            $mime = $f->getMimeType();
            DB::table('lampiran')->insert([
                'id_pengaduan' => $id,
                'nama_file' => $f->getClientOriginalName(),
                'path_file' => $f->store("lampiran/$id"),
                'tipe_file' => $mime,
            ]);
        }
        return response()->json(['ok' => true], 201);
    }

    public function show(int $id) {
        $l = DB::table('lampiran')->where('id_lampiran', $id)->first();
        abort_if(!$l || !Storage::exists($l->path_file), 404, 'Lampiran tidak ditemukan.');
        return Storage::response($l->path_file, $l->nama_file, [
            'Content-Type' => $l->tipe_file, 'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}