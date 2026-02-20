<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * User Model
 *
 * @property int    $id
 * @property string $ulid
 * @property string $name
 * @property string $email
 * @property string $role   superadmin|admin|dosen|mahasiswa
 * @property bool   $is_active
 */
class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes, HasRoles;

    protected $fillable = [
        'ulid', 'name', 'email', 'password',
        'role', 'avatar', 'is_active',
        'last_login_at', 'last_login_ip',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at'     => 'datetime',
        'is_active'         => 'boolean',
        'password'          => 'hashed',   // Laravel 10+ auto-hash
    ];

    // ── Relationships ─────────────────────────────────────────────────────────

    public function mahasiswa(): HasOne
    {
        return $this->hasOne(Mahasiswa::class);
    }

    public function dosen(): HasOne
    {
        return $this->hasOne(Dosen::class);
    }

    public function adminProfile(): HasOne
    {
        return $this->hasOne(Admin::class);
    }

    // ── Role Helpers ──────────────────────────────────────────────────────────

    public function isAdmin(): bool
    {
        return in_array($this->role, ['admin', 'superadmin']);
    }

    public function isDosen(): bool
    {
        return $this->role === 'dosen';
    }

    public function isMahasiswa(): bool
    {
        return $this->role === 'mahasiswa';
    }

    public function hasRole(string|array $roles): bool
    {
        return in_array($this->role, (array) $roles);
    }

    // ── Utility ───────────────────────────────────────────────────────────────

    /**
     * Dipanggil setelah login berhasil untuk mencatat waktu & IP.
     */
    public function updateLastLogin(string $ip): void
    {
        $this->updateQuietly([
            'last_login_at'  => now(),
            'last_login_ip'  => $ip,
        ]);
    }

    /**
     * Ambil display identifier sesuai role untuk ditampilkan di UI.
     */
    public function getIdentifierAttribute(): string
    {
        return match($this->role) {
            'mahasiswa' => $this->mahasiswa?->nim    ?? $this->email,
            'dosen'     => $this->dosen?->nidn       ?? $this->email,
            default     => $this->email,
        };
    }

    /**
     * Scope: hanya user aktif.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
