<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Daftar JWT yang dicabut lewat logout (berdasarkan klaim jti). */
return new class extends Migration {
    public function up(): void {
        Schema::create('jwt_revoked_tokens', function (Blueprint $t) {
            $t->string('jti', 64)->primary();
            $t->foreignId('id_pengguna')->constrained('pengguna', 'id_pengguna')->cascadeOnDelete();
            $t->timestamp('expires_at')->index();
            $t->timestamp('revoked_at')->useCurrent();
        });
    }
    public function down(): void {
        Schema::dropIfExists('jwt_revoked_tokens');
    }
};
