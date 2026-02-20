<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\View\View;

/**
 * LoginController
 *
 * Autentikasi multi-role: admin, dosen, mahasiswa.
 * Identifier bisa: NIM, NIDN, email, atau username admin.
 */
class LoginController extends Controller
{
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user()->role);
        }
        return view('auth.login');
    }

    /**
     * Flow login:
     * 1. Rate-limit check (5x/60s per IP+identifier)
     * 2. Multi-field lookup (NIM / NIDN / email / username)
     * 3. Verifikasi password & status aktif
     * 4. Session regenerate (anti session-fixation)
     * 5. Simpan last_activity untuk timeout
     * 6. Redirect ke dashboard role
     */
    public function login(LoginRequest $request): RedirectResponse
    {
        $throttleKey = $this->throttleKey($request);

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()->withInput($request->only('identifier'))
                ->withErrors(['identifier' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik."]);
        }

        $user = $this->findUserByIdentifier($request->identifier);

        if (! $user || ! password_verify($request->password, $user->password)) {
            RateLimiter::hit($throttleKey, 60);
            return back()->withInput($request->only('identifier'))
                ->withErrors(['identifier' => 'Identifier atau password salah.']);
        }

        if (! $user->is_active) {
            return back()->withInput($request->only('identifier'))
                ->withErrors(['identifier' => 'Akun Anda dinonaktifkan. Hubungi administrator.']);
        }

        RateLimiter::clear($throttleKey);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        Session::put('last_activity', now()->timestamp);
        $user->updateLastLogin($request->ip());

        return $this->redirectByRole($user->role)
            ->with('success', "Selamat datang kembali, {$user->name}!");
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('info', 'Anda telah logout.');
    }

    // -------------------------------------------------------------------------

    private function findUserByIdentifier(string $identifier): ?User
    {
        return User::where('email', $identifier)
            ->orWhereHas('mahasiswa', fn($q) => $q->where('nim',      $identifier))
            ->orWhereHas('dosen',     fn($q) => $q->where('nidn',     $identifier))
            ->orWhereHas('adminProfile', fn($q) => $q->where('username', $identifier))
            ->first();
    }

    private function redirectByRole(string $role): RedirectResponse
    {
        return match($role) {
            'superadmin', 'admin' => redirect()->intended(route('admin.dashboard')),
            'dosen'               => redirect()->intended(route('dosen.dashboard')),
            'mahasiswa'           => redirect()->intended(route('mahasiswa.dashboard')),
            default               => redirect()->route('login'),
        };
    }

    private function throttleKey(Request $request): string
    {
        return strtolower($request->identifier) . '|' . $request->ip();
    }
}
