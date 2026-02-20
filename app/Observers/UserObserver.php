<?php

namespace App\Observers;

use App\Models\User;
use App\Services\RoleService;

/**
 * UserObserver
 *
 * Otomatis setup RBAC saat user baru dibuat.
 * Register di AppServiceProvider:
 *
 *   User::observe(UserObserver::class);
 *
 * Atau di boot() AppServiceProvider:
 *   $this->app->make(User::class)->observe(UserObserver::class);
 */
class UserObserver
{
    public function __construct(private readonly RoleService $roleService) {}

    /**
     * Dipanggil setelah user berhasil dibuat.
     * Otomatis assign role berdasarkan kolom 'role' di tabel users.
     */
    public function created(User $user): void
    {
        $this->roleService->setupNewUser($user);
    }

    /**
     * Jika kolom 'role' di tabel users berubah → sync role di user_roles.
     * Contoh: mengubah user dari mahasiswa menjadi dosen.
     */
    public function updated(User $user): void
    {
        if ($user->wasChanged('role')) {
            $this->roleService->changeUserRole($user, $this->mapRole($user->role));
        }
    }

    /**
     * Saat user dihapus → bersihkan cache permission.
     */
    public function deleted(User $user): void
    {
        $user->clearPermissionCache();
    }

    private function mapRole(string $role): string
    {
        return match($role) {
            'superadmin' => 'super_admin',
            'admin'      => 'admin_akademik',
            'dosen'      => 'dosen',
            default      => 'mahasiswa',
        };
    }
}
