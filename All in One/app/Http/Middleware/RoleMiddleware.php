<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RoleMiddleware
{
    /**
     * Handle an incoming request and verify authenticated user role & active status.
     */
    public function handle(Request $request, Closure $next, ...$roles)
    {
        if (!Auth::check()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Silakan login terlebih dahulu.',
                ], 401);
            }

            return redirect()->route('login')
                ->withErrors(['identifier' => 'Silakan login terlebih dahulu untuk mengakses halaman ini.']);
        }

        $user = Auth::user();

        if ($user->status !== 'aktif') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun Anda sedang nonaktif. Hubungi administrator perpustakaan.',
                ], 403);
            }

            return redirect()->route('login')
                ->withErrors(['identifier' => 'Akun Anda sedang nonaktif. Hubungi administrator perpustakaan.']);
        }

        if (!empty($roles) && !in_array($user->role, $roles, true)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak. Peran akun Anda tidak memiliki izin untuk aksi ini.',
                ], 403);
            }

            abort(403, 'Akses ditolak. Halaman ini tidak tersedia untuk peran akun Anda.');
        }

        return $next($request);
    }
}
