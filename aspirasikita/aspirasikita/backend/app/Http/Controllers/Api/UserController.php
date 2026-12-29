<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

/** Endpoint khusus peran "user" (mahasiswa/petugas). Dilindungi middleware role:user. */
class UserController extends Controller {
    /** GET /api/user/ringkasan — ringkasan aspirasi milik pengguna yang login. */
    public function ringkasan() {
        $u = auth('api')->user();
        $perStatus = DB::table('pengaduan')->where('id_pengguna', $u->id_pengguna)
            ->selectRaw('status, count(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status');
        return response()->json([
            'id_pengguna' => $u->id_pengguna,
            'total_aspirasi' => (int) $perStatus->sum(),
            'per_status' => $perStatus->map(fn ($n) => (int) $n),
            'total_dukungan' => DB::table('dukungan')->where('id_pengguna', $u->id_pengguna)->count(),
        ]);
    }
}
