
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Menambahkan role pada akun pengguna
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'dosen', 'mahasiswa'])
                  ->default('mahasiswa');
        });

        // Tabel mahasiswa
        Schema::create('mahasiswas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('nim', 20)->unique();
            $table->string('nama', 100);
            $table->string('program_studi', 100);
            $table->unsignedSmallInteger('angkatan');
            $table->string('no_hp', 20)->nullable();
            $table->text('alamat')->nullable();
            $table->timestamps();
        });

        // Tabel dosen
        Schema::create('dosens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('nidn', 20)->unique();
            $table->string('nama', 100);
            $table->string('program_studi', 100)->nullable();
            $table->string('no_hp', 20)->nullable();
            $table->timestamps();
        });

        // Tabel mata kuliah
        Schema::create('mata_kuliahs', function (Blueprint $table) {
            $table->id();
            $table->string('kode_mk', 20)->unique();
            $table->string('nama_mk', 100);
            $table->unsignedTinyInteger('sks');
            $table->unsignedTinyInteger('semester');
            $table->timestamps();
        });

        // Tabel kelas dan jadwal
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mata_kuliah_id')->constrained('mata_kuliahs')->cascadeOnDelete();
            $table->foreignId('dosen_id')->constrained('dosens')->cascadeOnDelete();
            $table->string('kode_kelas', 20);
            $table->string('nama_kelas', 50);
            $table->string('hari', 15)->nullable();
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->string('ruang', 50)->nullable();
            $table->unsignedSmallInteger('kapasitas')->default(40);
            $table->string('tahun_ajaran', 10);
            $table->enum('semester_ajaran', ['ganjil', 'genap']);
            $table->timestamps();
        });

        // Tabel KRS
        Schema::create('krs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswas')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->string('tahun_ajaran', 10);
            $table->enum('semester_ajaran', ['ganjil', 'genap']);
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak'])
                  ->default('menunggu');
            $table->timestamps();

            $table->unique(
                ['mahasiswa_id', 'kelas_id', 'tahun_ajaran', 'semester_ajaran'],
                'krs_mahasiswa_kelas_unique'
            );
        });

        // Tabel nilai
        Schema::create('nilais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('krs_id')->unique()->constrained('krs')->cascadeOnDelete();
            $table->decimal('nilai_tugas', 5, 2)->nullable();
            $table->decimal('nilai_uts', 5, 2)->nullable();
            $table->decimal('nilai_uas', 5, 2)->nullable();
            $table->decimal('nilai_akhir', 5, 2)->nullable();
            $table->string('nilai_huruf', 2)->nullable();
            $table->decimal('bobot', 3, 2)->nullable();
            $table->timestamps();
        });

        // Tabel pengumuman
        Schema::create('pengumumans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()
                  ->constrained()->nullOnDelete();
            $table->string('judul', 150);
            $table->text('isi');
            $table->dateTime('tanggal_publikasi')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengumumans');
        Schema::dropIfExists('nilais');
        Schema::dropIfExists('krs');
        Schema::dropIfExists('kelas');
        Schema::dropIfExists('mata_kuliahs');
        Schema::dropIfExists('dosens');
        Schema::dropIfExists('mahasiswas');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};
