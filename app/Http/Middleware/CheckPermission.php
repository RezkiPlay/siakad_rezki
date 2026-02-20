<?php
// =============================================================================
// FILE: app/Http/Middleware/CheckPermission.php
// =============================================================================

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * CheckPermission Middleware
 *
 * Proteksi route berdasarkan permission granular.
 * Bisa dipakai dengan satu atau beberapa permission (OR logic).
 *
 * Usage di Route:
 *   ->middleware('permission:krs.create')
 *   ->middleware('permission:nilai.input,nilai.update')  ← OR: salah satu cukup
 *
 * Usage di Controller:
 *   $this->middleware('permission:krs.approve')->only(['approve', 'reject']);
 */
class CheckPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        if (! Auth::check()) {
            return redirect()->route('login')
                ->with('warning', 'Silakan login terlebih dahulu.');
        }

        $user = Auth::user();

        // Cek apakah user memiliki salah satu permission yang diminta
        $hasPermission = collect($permissions)->contains(
            fn(string $perm) => $user->can($perm)
        );

        if (! $hasPermission) {
            // Jika AJAX/API request → return JSON
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Anda tidak memiliki akses untuk tindakan ini.',
                    'required_permissions' => $permissions,
                ], 403);
            }

            // Web request → redirect dengan pesan
            return redirect()->back()
                ->with('error', 'Akses ditolak: Anda tidak memiliki izin untuk tindakan ini.');
        }

        return $next($request);
    }
}
