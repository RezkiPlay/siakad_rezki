<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\Auth\ResetPasswordNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * ForgotPasswordController
 *
 * Menggunakan tabel password_reset_tokens bawaan Laravel.
 * Token di-hash sebelum disimpan (tidak plaintext).
 * Token berlaku 60 menit (sesuai config auth.passwords.users.expire).
 */
class ForgotPasswordController extends Controller
{
    // ── FORM: request reset ──────────────────────────────────────────────────

    public function showLinkRequestForm(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Kirim email reset password.
     * Selalu return pesan sukses meski email tidak ditemukan
     * (mencegah user enumeration attack).
     */
    public function sendResetLinkEmail(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email'    => 'Format email tidak valid.',
        ]);

        $user = User::where('email', $request->email)->first();

        // Kirim email hanya jika user ditemukan, tapi response selalu sama
        if ($user) {
            // Hapus token lama jika ada
            DB::table('password_reset_tokens')
                ->where('email', $request->email)
                ->delete();

            // Buat token baru (64 random hex chars)
            $plainToken = Str::random(64);

            DB::table('password_reset_tokens')->insert([
                'email'      => $request->email,
                'token'      => Hash::make($plainToken), // simpan hash-nya
                'created_at' => now(),
            ]);

            // Kirim notifikasi email
            $user->notify(new ResetPasswordNotification($plainToken));
        }

        return back()->with('status',
            'Jika email terdaftar, link reset password telah dikirim. Periksa inbox (dan folder spam) Anda.'
        );
    }

    // ── FORM: reset password ─────────────────────────────────────────────────

    public function showResetForm(Request $request, string $token): View|RedirectResponse
    {
        $email = $request->query('email');

        if (! $email || ! $this->isValidToken($email, $token)) {
            return redirect()->route('password.request')
                ->withErrors(['token' => 'Link reset password tidak valid atau sudah kadaluarsa.']);
        }

        return view('auth.reset-password', ['token' => $token, 'email' => $email]);
    }

    /**
     * Proses reset password.
     */
    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token'                 => ['required'],
            'email'                 => ['required', 'email'],
            'password'              => ['required', 'min:8', 'confirmed',
                                        'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/'],
            'password_confirmation' => ['required'],
        ], [
            'password.regex' => 'Password harus mengandung huruf besar, kecil, dan angka.',
            'password.min'   => 'Password minimal 8 karakter.',
        ]);

        $record = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->first();

        // Validasi token & expiry (60 menit)
        if (! $record || ! Hash::check($request->token, $record->token)) {
            return back()->withErrors(['token' => 'Token tidak valid.']);
        }

        if (now()->diffInMinutes($record->created_at) > 60) {
            DB::table('password_reset_tokens')->where('email', $request->email)->delete();
            return redirect()->route('password.request')
                ->withErrors(['token' => 'Link reset password sudah kadaluarsa. Minta ulang.']);
        }

        // Update password
        $user = User::where('email', $request->email)->firstOrFail();
        $user->update(['password' => Hash::make($request->password)]);

        // Hapus token setelah dipakai (single-use)
        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        // Logout dari semua device lain
        $user->currentAccessToken()?->delete();

        return redirect()->route('login')
            ->with('success', 'Password berhasil diubah. Silakan login dengan password baru Anda.');
    }

    // ─────────────────────────────────────────────────────────────────────────

    private function isValidToken(string $email, string $token): bool
    {
        $record = DB::table('password_reset_tokens')->where('email', $email)->first();
        if (! $record) return false;
        if (now()->diffInMinutes($record->created_at) > 60) return false;
        return Hash::check($token, $record->token);
    }
}
