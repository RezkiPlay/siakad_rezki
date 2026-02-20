<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * EnsureAccountActive
 *
 * Mengecek di setiap request bahwa akun yang sedang login
 * masih berstatus aktif. Berguna untuk kasus admin menonaktifkan
 * akun user yang sedang login — user langsung dikeluarkan pada
 * request berikutnya tanpa perlu menunggu session expire.
 */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && ! Auth::user()->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('warning', 'Akun Anda telah dinonaktifkan. Hubungi administrator.');
        }

        return $next($request);
    }
}
