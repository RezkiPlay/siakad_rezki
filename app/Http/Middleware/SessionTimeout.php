<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

/**
 * SessionTimeout Middleware
 *
 * Logout otomatis jika tidak ada aktivitas selama N menit.
 * Default: 120 menit (2 jam) — dikonfigurasi via SIAKAD_SESSION_TIMEOUT di .env
 *
 * Cara kerja:
 * - Setiap request yang melewati middleware ini, waktu aktivitas terakhir dicatat
 * - Jika selisih waktu sekarang dengan last_activity > timeout → logout paksa
 * - "Remember me" TIDAK mengecualikan session timeout ini (security first)
 */
class SessionTimeout
{
    // Timeout default dalam menit jika env tidak diset
    private const DEFAULT_TIMEOUT_MINUTES = 120;

    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        $timeoutMinutes = (int) config('siakad.session_timeout', self::DEFAULT_TIMEOUT_MINUTES);
        $lastActivity   = Session::get('last_activity');

        if ($lastActivity !== null) {
            $idleSeconds = now()->timestamp - $lastActivity;

            if ($idleSeconds > ($timeoutMinutes * 60)) {
                // Session expired — logout & redirect dengan pesan
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')
                    ->with('warning', "Sesi Anda telah berakhir karena tidak aktif selama {$timeoutMinutes} menit. Silakan login kembali.");
            }
        }

        // Update waktu aktivitas terakhir setiap request
        Session::put('last_activity', now()->timestamp);

        return $next($request);
    }
}
