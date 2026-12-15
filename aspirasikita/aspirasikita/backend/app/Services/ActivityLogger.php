<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ActivityLogger {
    public static function status(int $idPengaduan, int $idPengguna, ?string $lama, string $baru): void {
        DB::table('riwayat_status')->insert([
            'id_pengaduan' => $idPengaduan, 'id_pengguna' => $idPengguna,
            'status_lama' => $lama, 'status_baru' => $baru, 'waktu' => now(),
        ]);
        Log::info("pengaduan#$idPengaduan: $lama -> $baru oleh user#$idPengguna");
    }
}
