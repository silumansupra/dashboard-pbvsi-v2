<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    /**
     * Handle an incoming request.
     * Memastikan user memiliki salah satu permission yang dipersyaratkan (superadmin otomatis lolos via hasPermissionTo).
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$permissions
     */
    public function handle(Request $request, Closure $next, ...$permissions): Response
    {
        $user = $request->user();

        if (!$user) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            return redirect()->route('login');
        }

        $user->loadMissing(['roles.permissions', 'directPermissions']);

        foreach ($permissions as $permission) {
            if ($user->hasPermissionTo($permission)) {
                return $next($request);
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Akses Ditolak: Anda tidak memiliki izin untuk mengakses fitur ini.',
            ], 403);
        }

        return redirect()->route('dashboard')->withErrors([
            'access_denied' => 'Akses Ditolak: Anda tidak memiliki izin untuk membuka modul tersebut.',
        ]);
    }
}
