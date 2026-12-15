<?php
namespace Database\Seeders;
use App\Models\Pengguna;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder {
    public function run(): void {
        DB::table('prodi')->insert([
            ['nama_prodi' => 'Informatika', 'fakultas' => 'Teknik'],
            ['nama_prodi' => 'Manajemen', 'fakultas' => 'feb'],
            ['nama_prodi' => 'Industri', 'fakultas' => 'teknik'],
            ['nama_prodi' => 'Hukum', 'fakultas' => 'hukum'],
            ['nama_prodi' => 'Psikolog', 'fakultas' => 'psikolog'],
            ['nama_prodi' => 'Kedokteran', 'fakultas' => 'kedokteran'],
            ['nama_prodi' => 'Pendidikan Agama Islam', 'fakultas' => 'fai'],
            ['nama_prodi' => 'Gizi', 'fakultas' => 'fkm'],
            ['nama_prodi' => 'Farmasi', 'fakultas' => 'farmasi'],

        ]);
        DB::table('unit_kerja')->insert([
            ['nama_unit' => 'Biro Sarana Prasarana', 'email_unit' => 'sarpras@kampus.ac.id'],
            ['nama_unit' => 'Biro Akademik', 'email_unit' => 'akademik@kampus.ac.id'],
            ['nama_unit' => 'Biro Kemahasiswaan', 'email_unit' => 'kemahasiswaan@kampus.ac.id'],
        ]);
        DB::table('kategori')->insert([
            ['nama_kategori' => 'Fasilitas & Infrastruktur', 'id_unit' => 1],
            ['nama_kategori' => 'Akademik & Perkuliahan', 'id_unit' => 2],
            ['nama_kategori' => 'Kegiatan Kemahasiswaan', 'id_unit' => 3],
        ]);
        Pengguna::create(['nama' => 'Admin Kampus', 'nim_nip' => 'ADMIN001', 'email' => 'admin@kampus.ac.id',
            'password_hash' => Hash::make('Admin123!'), 'role' => 'admin', 'id_unit' => 1]);
    }
}
