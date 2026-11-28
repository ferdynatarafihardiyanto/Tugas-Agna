<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureUserIsAdmin
{
    /**
     * Ensure the authenticated user has an admin or super_admin role.
     */
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (!$user) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Silakan login terlebih dahulu.',
                ], 401);
            }

            return redirect()->route('admin.login');
        }

        if (!in_array($user->role, ['admin', 'super_admin'], true)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak. Khusus administrator.',
                ], 403);
            }

            abort(403, 'Akses ditolak. Halaman ini khusus administrator.');
        }

        return $next($request);
    }
}
