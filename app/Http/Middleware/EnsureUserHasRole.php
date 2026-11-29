<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureUserHasRole
{
    /**
     * Pastikan user terautentikasi memiliki salah satu role yang diizinkan.
     */
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();

        if (!$user) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Silakan login terlebih dahulu.',
                ], 401);
            }

            return redirect()->route('login');
        }

        $normalizedRole = $user->role === 'user' ? 'penghuni' : $user->role;

        if (!in_array($normalizedRole, $roles, true) && !in_array($user->role, $roles, true)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak untuk peran akun Anda.',
                ], 403);
            }

            abort(403, 'Akses ditolak. Halaman ini tidak sesuai dengan peran akun Anda.');
        }

        return $next($request);
    }
}
