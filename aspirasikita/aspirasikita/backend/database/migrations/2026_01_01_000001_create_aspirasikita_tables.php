<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('prodi', function (Blueprint $t) {
            $t->id('id_prodi'); $t->string('nama_prodi'); $t->string('fakultas');
        });
        Schema::create('unit_kerja', function (Blueprint $t) {
            $t->id('id_unit'); $t->string('nama_unit'); $t->string('email_unit');
        });
        Schema::create('kategori', function (Blueprint $t) {
            $t->id('id_kategori'); $t->string('nama_kategori');
            $t->foreignId('id_unit')->constrained('unit_kerja', 'id_unit');
        });
        Schema::create('pengguna', function (Blueprint $t) {
            $t->id('id_pengguna'); $t->string('nama');
            $t->string('nim_nip')->unique(); $t->string('email')->unique();
            $t->string('password_hash'); $t->string('role')->default('mahasiswa'); // mahasiswa|petugas|admin
            $t->foreignId('id_prodi')->nullable()->constrained('prodi', 'id_prodi');
            $t->foreignId('id_unit')->nullable()->constrained('unit_kerja', 'id_unit');
            $t->timestamp('created_at')->useCurrent();
        });
        Schema::create('pengaduan', function (Blueprint $t) {
            $t->id('id_pengaduan'); $t->string('kode_tiket')->unique();
            $t->foreignId('id_pengguna')->constrained('pengguna', 'id_pengguna');
            $t->foreignId('id_kategori')->constrained('kategori', 'id_kategori');
            $t->string('judul'); $t->text('isi'); $t->string('lokasi')->nullable();
            $t->string('status')->default('diajukan'); // diajukan|diproses|selesai|ditolak
            $t->boolean('is_anonim')->default(false);
            $t->timestamp('created_at')->useCurrent();
        });
        Schema::create('lampiran', function (Blueprint $t) {
            $t->id('id_lampiran');
            $t->foreignId('id_pengaduan')->constrained('pengaduan', 'id_pengaduan')->cascadeOnDelete();
            $t->string('nama_file'); $t->string('path_file'); $t->string('tipe_file');
        });
        Schema::create('tanggapan', function (Blueprint $t) {
            $t->id('id_tanggapan');
            $t->foreignId('id_pengaduan')->constrained('pengaduan', 'id_pengaduan')->cascadeOnDelete();
            $t->foreignId('id_pengguna')->constrained('pengguna', 'id_pengguna');
            $t->text('isi'); $t->timestamp('created_at')->useCurrent();
        });
        Schema::create('riwayat_status', function (Blueprint $t) {
            $t->id('id_riwayat');
            $t->foreignId('id_pengaduan')->constrained('pengaduan', 'id_pengaduan')->cascadeOnDelete();
            $t->foreignId('id_pengguna')->constrained('pengguna', 'id_pengguna');
            $t->string('status_lama')->nullable(); $t->string('status_baru');
            $t->timestamp('waktu')->useCurrent();
        });
        Schema::create('dukungan', function (Blueprint $t) {
            $t->foreignId('id_pengguna')->constrained('pengguna', 'id_pengguna');
            $t->foreignId('id_pengaduan')->constrained('pengaduan', 'id_pengaduan')->cascadeOnDelete();
            $t->timestamp('created_at')->useCurrent();
            $t->primary(['id_pengguna', 'id_pengaduan']);
        });
    }
    public function down(): void {
        foreach (['dukungan','riwayat_status','tanggapan','lampiran','pengaduan','pengguna','kategori','unit_kerja','prodi'] as $n) Schema::dropIfExists($n);
    }
};
