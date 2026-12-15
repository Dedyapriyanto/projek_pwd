<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Pengguna extends Authenticatable {
    protected $table = 'pengguna';
    protected $primaryKey = 'id_pengguna';
    public $timestamps = false;
    protected $fillable = ['nama', 'nim_nip', 'email', 'password_hash', 'role', 'id_prodi', 'id_unit'];
    protected $hidden = ['password_hash'];
    public function getAuthPassword() { return $this->password_hash; }
}
