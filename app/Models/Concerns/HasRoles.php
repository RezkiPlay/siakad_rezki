<?php

namespace App\Models\Concerns;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * HasRoles Trait
 *
 * Di-include ke User model untuk mendapatkan kemampuan RBAC.
 *
 * Cara pakai di User model:
 *   use App\Models\Concerns\HasRoles;
 *   class User extends Authenticatable {
 *       use HasRoles;
 *   }
 *
 * Fitur:
 *   - Role assignment & revocation (dengan expiry)
 *   - Permission check (via role + direct override)
 *   - Permission caching per-user (TTL 5 menit)
 *   - Wildcard super_admin bypass
 */
trait HasRoles
{
    // ── Relationships ─────────────────────────────────────────────────────────

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            Role::class,
            'user_roles',
            'user_id',
            'role_id'
        )->withPivot('assigned_at', 'assigned_by', 'expires_at')
         ->wherePivot('expires_at', null)                    // permanent roles
         ->orWherePivot('expires_at', '>', now());           // belum expire
    }

    public function directPermissions(): BelongsToMany
    {
        return $this->belongsToMany(
            Permission::class,
            'user_permissions',
            'user_id',
            'permission_id'
        )->withPivot('type', 'expires_at', 'reason');
    }

    // ── Role Checks ───────────────────────────────────────────────────────────

    /** Cek apakah user memiliki salah satu dari role yang disebutkan */
    public function hasRole(string|array $roles): bool
    {
        $roles = (array) $roles;
        return $this->roles->pluck('name')->intersect($roles)->isNotEmpty();
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super_admin');
    }

    public function isAdminAkademik(): bool
    {
        return $this->hasRole(['super_admin', 'admin_akademik']);
    }

    public function isDosen(): bool
    {
        return $this->hasRole('dosen');
    }

    public function isMahasiswaRole(): bool
    {
        return $this->hasRole('mahasiswa');
    }

    /** Ambil role dengan hierarchy tertinggi (angka terkecil) */
    public function primaryRole(): ?Role
    {
        return $this->roles->sortBy('hierarchy')->first();
    }

    // ── Permission Checks ─────────────────────────────────────────────────────

    /**
     * Cek permission dengan urutan prioritas:
     * 1. Super admin → SELALU true
     * 2. Direct deny (user_permissions.type = 'deny') → SELALU false
     * 3. Direct grant (user_permissions.type = 'grant') → true
     * 4. Role permission → cek dari role user
     */
    public function can($ability, $arguments = []): bool
    {
        // Super admin melewati semua pengecekan
        if ($this->isSuperAdmin()) {
            return true;
        }

        $allPerms = $this->getAllPermissionsFromCache();

        // Cek direct deny dulu (prioritas tertinggi setelah super admin)
        if (isset($allPerms['denied']) && in_array($ability, $allPerms['denied'])) {
            return false;
        }

        // Cek direct grant
        if (isset($allPerms['granted']) && in_array($ability, $allPerms['granted'])) {
            return true;
        }

        // Cek dari role
        if (isset($allPerms['roles']) && in_array($ability, $allPerms['roles'])) {
            return true;
        }

        // Fallback ke Laravel Gate
        return parent::can($ability, $arguments);
    }

    /** Shorthand: tidak memiliki permission */
    public function cannot($ability, $arguments = []): bool
    {
        return ! $this->can($ability, $arguments);
    }

    /** Cek multiple permissions sekaligus (AND) */
    public function canAll(array $abilities): bool
    {
        foreach ($abilities as $ability) {
            if (! $this->can($ability)) return false;
        }
        return true;
    }

    /** Cek apakah memiliki salah satu dari permission (OR) */
    public function canAny(array $abilities): bool
    {
        foreach ($abilities as $ability) {
            if ($this->can($ability)) return true;
        }
        return false;
    }

    // ── Role Assignment ───────────────────────────────────────────────────────

    /**
     * Assign role ke user.
     *
     * @param string|Role $role       Nama role atau Role model
     * @param int|null    $assignedBy User ID yang memberikan role
     * @param \DateTime|null $expiresAt Null = permanent
     */
    public function assignRole(string|Role $role, ?int $assignedBy = null, ?\DateTime $expiresAt = null): void
    {
        if (is_string($role)) {
            $role = Role::where('name', $role)->firstOrFail();
        }

        $this->roles()->syncWithoutDetaching([
            $role->id => [
                'assigned_at' => now(),
                'assigned_by' => $assignedBy,
                'expires_at'  => $expiresAt,
            ]
        ]);

        $this->clearPermissionCache();
    }

    /** Assign beberapa role sekaligus */
    public function assignRoles(array $roleNames, ?int $assignedBy = null): void
    {
        foreach ($roleNames as $roleName) {
            $this->assignRole($roleName, $assignedBy);
        }
    }

    /** Cabut role dari user */
    public function revokeRole(string|Role $role): void
    {
        if (is_string($role)) {
            $role = Role::where('name', $role)->firstOrFail();
        }

        $this->roles()->detach($role->id);
        $this->clearPermissionCache();
    }

    /** Sync roles: hapus semua role lama, assign yang baru */
    public function syncRoles(array $roleNames, ?int $assignedBy = null): void
    {
        $roleIds = Role::whereIn('name', $roleNames)->pluck('id');
        $syncData = $roleIds->mapWithKeys(fn($id) => [
            $id => ['assigned_at' => now(), 'assigned_by' => $assignedBy]
        ])->toArray();

        $this->roles()->sync($syncData);
        $this->clearPermissionCache();
    }

    // ── Direct Permission Override ────────────────────────────────────────────

    /** Berikan permission langsung ke user (bypass role) */
    public function grantPermission(string $permissionName, ?int $grantedBy = null, ?string $reason = null): void
    {
        $permission = Permission::where('name', $permissionName)->firstOrFail();

        $this->directPermissions()->syncWithoutDetaching([
            $permission->id => [
                'type'        => 'grant',
                'assigned_at' => now(),
                'assigned_by' => $grantedBy,
                'reason'      => $reason,
            ]
        ]);

        $this->clearPermissionCache();
    }

    /** Deny permission dari user (meskipun ada di role-nya) */
    public function denyPermission(string $permissionName, ?int $deniedBy = null, ?string $reason = null): void
    {
        $permission = Permission::where('name', $permissionName)->firstOrFail();

        $this->directPermissions()->syncWithoutDetaching([
            $permission->id => [
                'type'        => 'deny',
                'assigned_at' => now(),
                'assigned_by' => $deniedBy,
                'reason'      => $reason,
            ]
        ]);

        $this->clearPermissionCache();
    }

    // ── Cache ─────────────────────────────────────────────────────────────────

    /**
     * Ambil semua permission dari cache.
     * Cache key per user, TTL 5 menit.
     * Di-invalidate setiap kali role/permission user berubah.
     */
    private function getAllPermissionsFromCache(): array
    {
        return Cache::remember(
            $this->permissionCacheKey(),
            now()->addMinutes(5),
            fn() => $this->buildPermissionsArray()
        );
    }

    private function buildPermissionsArray(): array
    {
        // Permission dari roles (eager load)
        $rolePermissions = $this->roles()
            ->with('permissions')
            ->get()
            ->flatMap(fn($role) => $role->permissions->pluck('name'))
            ->unique()
            ->values()
            ->toArray();

        // Direct permissions (grant & deny, cek expiry)
        $directPerms = $this->directPermissions()
            ->where(fn($q) => $q->whereNull('user_permissions.expires_at')
                ->orWhere('user_permissions.expires_at', '>', now()))
            ->get();

        $granted = $directPerms->where('pivot.type', 'grant')->pluck('name')->toArray();
        $denied  = $directPerms->where('pivot.type', 'deny')->pluck('name')->toArray();

        return [
            'roles'   => $rolePermissions,
            'granted' => $granted,
            'denied'  => $denied,
        ];
    }

    public function clearPermissionCache(): void
    {
        Cache::forget($this->permissionCacheKey());
    }

    private function permissionCacheKey(): string
    {
        return "user_permissions_{$this->id}";
    }

    // ── Utility ───────────────────────────────────────────────────────────────

    /** Ambil semua permission names yang efektif untuk user ini */
    public function getAllPermissions(): Collection
    {
        if ($this->isSuperAdmin()) {
            return Permission::pluck('name');
        }

        $perms = $this->getAllPermissionsFromCache();
        $effective = array_merge($perms['roles'], $perms['granted']);
        $effective = array_diff($effective, $perms['denied']);

        return collect(array_unique($effective));
    }
}
