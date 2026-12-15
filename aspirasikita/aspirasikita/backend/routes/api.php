<?php
use App\Http\Controllers\Api\{AdminController, AuthController, LampiranController, MetaController, PengaduanController};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::post('auth/register', [AuthController::class, 'register']);
Route::post('auth/login', [AuthController::class, 'login']);
Route::get('prodi', fn () => response()->json(DB::table('prodi')->orderBy('nama_prodi')->get()));

Route::middleware('auth:api')->group(function () {
    Route::get('auth/me', [AuthController::class, 'me']);
    Route::get('auth/profile', [AuthController::class, 'profile']);
    Route::patch('auth/profile', [AuthController::class, 'updateProfile']);
    Route::patch('auth/password', [AuthController::class, 'updatePassword']);
    Route::get('meta', MetaController::class);

    Route::get('pengaduan', [PengaduanController::class, 'index']);
    Route::post('pengaduan', [PengaduanController::class, 'store']);
    Route::get('pengaduan/{id}', [PengaduanController::class, 'show']);
    Route::post('pengaduan/{id}/tanggapan', [PengaduanController::class, 'tanggapan']);
    Route::patch('pengaduan/{id}/status', [PengaduanController::class, 'status']);
    Route::post('pengaduan/{id}/dukung', [PengaduanController::class, 'dukung']);
    Route::post('pengaduan/{id}/lampiran', [LampiranController::class, 'store']);
    Route::get('lampiran/{id}', [LampiranController::class, 'show']);

    Route::get('admin/users', [AdminController::class, 'users']);
    Route::patch('admin/users/{id}/role', [AdminController::class, 'updateRole']);
    Route::get('admin/activity', [AdminController::class, 'activity']);
});