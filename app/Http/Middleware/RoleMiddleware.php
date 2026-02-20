<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * RoleMiddleware
 *
 * Proteksi route berdasarkan role user.
 * Usage di routes: ->middleware('role:admin')
 *                  ->middleware('role:admin,superadmin')  (multi-role)
 *
 * Flow:
 * 1. Cek apakah user sudah login
 * 2. Cek apakah role user ada dalam daftar role yang diizinkan
 * 3. Jika tidak → redirect ke dashboard-nya sendiri (bukan 403)
 *    sehingga UX lebih baik daripada error page
 */
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! Auth::check()) {
            return redirect()->route('login')
                ->with('warning', 'Silakan login terlebih dahulu.');
        }

        $user = Auth::user();

        // Cek apakah role user cocok dengan salah satu role yang diizinkan
        if (! in_array($user->role, $roles)) {
            // Jangan tampilkan 403 — redirect ke dashboard role mereka
            return $this->redirectToDashboard($user->role)
                ->with('warning', 'Anda tidak memiliki akses ke halaman tersebut.');
        }

        return $next($request);
    }

    private function redirectToDashboard(string $role): \Illuminate\Http\RedirectResponse
    {
        return match($role) {
            'superadmin', 'admin' => redirect()->route('admin.dashboard'),
            'dosen'               => redirect()->route('dosen.dashboard'),
            'mahasiswa'           => redirect()->route('mahasiswa.dashboard'),
            default               => redirect()->route('login'),
        };
    }
}
