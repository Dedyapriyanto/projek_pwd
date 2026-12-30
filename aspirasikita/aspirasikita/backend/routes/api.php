<?php

use App\Http\Controllers\Api\{AdminController, AuthController, LampiranController, MetaController, PengaduanController, UserController};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::post('auth/register', [AuthController::class, 'register']);
Route::post('auth/login', [AuthController::class, 'login']);
Route::get('prodi', fn () => response()->json(DB::table('prodi')->orderBy('nama_prodi')->get()));

// JWT: login email + password (dibatasi 10 percobaan/menit per IP).
Route::post('login', [AuthController::class, 'jwtLogin'])->middleware('throttle:10,1');

Route::middleware('auth:api')->group(function () {
    // JWT: endpoint umum untuk kedua peran (admin & user).
    Route::get('me', [AuthController::class, 'jwtMe']);
    Route::post('logout', [AuthController::class, 'logout']);
    Route::post('auth/logout', [AuthController::class, 'logout']);

    Route::get('auth/me', [AuthController::class, 'me']);
    Route::get('auth/profile', [AuthController::class, 'profile']);
    Route::patch('auth/profile', [AuthController::class, 'updateProfile']);
    Route::patch('auth/password', [AuthController::class, 'updatePassword']);
    Route::get('meta', MetaController::class);

    Route::get('pengaduan', [PengaduanController::class, 'index']);
    Route::post('pengaduan', [PengaduanController::class, 'store']);
    Route::get('pengaduan/{id}', [PengaduanController::class, 'show']);
    Route::patch('pengaduan/{id}', [PengaduanController::class, 'update']);
    Route::delete('pengaduan/{id}', [PengaduanController::class, 'destroy']);
    Route::post('pengaduan/{id}/tanggapan', [PengaduanController::class, 'tanggapan']);
    Route::patch('pengaduan/{id}/status', [PengaduanController::class, 'status']);
    Route::post('pengaduan/{id}/dukung', [PengaduanController::class, 'dukung']);
    Route::post('pengaduan/{id}/lampiran', [LampiranController::class, 'store']);
    Route::get('lampiran/{id}', [LampiranController::class, 'show']);

    // RBAC: khusus admin.
        Route::middleware('role:admin')->group(function () {
        Route::get('admin/users', [AdminController::class, 'users']);
        Route::patch('admin/users/{id}/role', [AdminController::class, 'updateRole']);
        Route::get('admin/activity', [AdminController::class, 'activity']);
        Route::get('admin/kategori', [AdminController::class, 'kategoriIndex']);
        Route::post('admin/kategori', [AdminController::class, 'kategoriStore']);
        Route::patch('admin/kategori/{id}', [AdminController::class, 'kategoriUpdate']);
        Route::delete('admin/kategori/{id}', [AdminController::class, 'kategoriDestroy']);
        Route::post('admin/dosen', [AdminController::class, 'storeDosen']);

        // tambahkan di sini:
        Route::get('admin/kategori', [AdminController::class, 'kategoriIndex']);
        Route::post('admin/kategori', [AdminController::class, 'kategoriStore']);
        Route::patch('admin/kategori/{id}', [AdminController::class, 'kategoriUpdate']);
        Route::delete('admin/kategori/{id}', [AdminController::class, 'kategoriDestroy']);
        });

    // RBAC: khusus user (mahasiswa/petugas).
    Route::middleware('role:user')->group(function () {
        Route::get('user/ringkasan', [UserController::class, 'ringkasan']);
    });
});

