<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Membatasi akses berdasarkan role (admin / user) dan status akun aktif.
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route($role === 'admin' ? 'admin.login' : 'login');
        }

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['login' => 'Akun Anda dinonaktifkan. Hubungi panitia.']);
        }

        if ($user->role !== $role) {
            if ($role === 'admin') {
                abort(403, 'Halaman ini hanya untuk admin/panitia.');
            }

            return redirect()->route('admin.dashboard');
        }

        return $next($request);
    }
}
