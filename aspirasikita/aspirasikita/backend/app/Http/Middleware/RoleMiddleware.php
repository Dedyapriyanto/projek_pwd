<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * RBAC: pemakaian `role:admin`, `role:user`, atau `role:admin,user`.
 * Role dibaca dari data pengguna di database (bukan dari klaim token / input request),
 * sehingga perubahan role oleh admin langsung berlaku.
 */
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = auth('api')->user();

        if (!$user) {
            return response()->json([
                'message' => 'Unauthenticated.'
            ], 401);
        }

        // Cocokkan dengan level RBAC (admin|user) atau role asli (mahasiswa|petugas|admin).
        if (!in_array($user->accessRole(), $roles, true) && !in_array($user->role, $roles, true)) {
            return response()->json([
                'message' => 'Anda tidak memiliki hak akses.'
            ], 403);
        }

        return $next($request);
    }
}
