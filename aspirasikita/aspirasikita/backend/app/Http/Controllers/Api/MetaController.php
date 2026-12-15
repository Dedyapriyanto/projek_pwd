<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class MetaController extends Controller {
    public function __invoke() {
        return response()->json(['kategori' => DB::table('kategori')->get(), 'prodi' => DB::table('prodi')->get()]);
    }
}
