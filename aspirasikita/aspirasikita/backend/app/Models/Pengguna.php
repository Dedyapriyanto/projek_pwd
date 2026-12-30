<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Pengguna extends Authenticatable
{
    public const ACCESS_ADMIN = 'admin';
    public const ACCESS_DOSEN = 'dosen';
    public const ACCESS_MAHASISWA = 'mahasiswa';

    protected $table = 'pengguna';
    protected $primaryKey = 'id_pengguna';
    public $timestamps = false;

    protected $fillable = [
        'nama',
        'nim_nip',
        'email',
        'password_hash',
        'role',
        'id_prodi',
        'id_unit',
    ];

    protected $hidden = ['password_hash'];

    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    public function accessRole(): string
    {
        return match ($this->role) {
            'admin' => self::ACCESS_ADMIN,
            'dosen' => self::ACCESS_DOSEN,
            'mahasiswa' => self::ACCESS_MAHASISWA,
            default => 'unknown',
        };
    }
}
