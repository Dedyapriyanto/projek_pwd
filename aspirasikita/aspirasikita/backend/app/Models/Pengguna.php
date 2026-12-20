<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Pengguna extends Authenticatable {
    /** Level RBAC: hanya dua peran akses. */
    public const ACCESS_ADMIN = 'admin';
    public const ACCESS_USER = 'user';

    protected $table = 'pengguna';
    protected $primaryKey = 'id_pengguna';
    public $timestamps = false;
    protected $fillable = ['nama', 'nim_nip', 'email', 'password_hash', 'role', 'id_prodi', 'id_unit'];
    protected $hidden = ['password_hash'];
    public function getAuthPassword() { return $this->password_hash; }

    /**
     * Petakan kolom role (mahasiswa|petugas|admin) ke level RBAC admin|user.
     * Hanya role 'admin' di database yang mendapat akses admin.
     */
    public function accessRole(): string {
        return $this->role === 'admin' ? self::ACCESS_ADMIN : self::ACCESS_USER;
    }
}
