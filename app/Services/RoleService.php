<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use App\Models\Permission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * RoleService
 *
 * Business logic untuk manajemen role & permission.
 * Semua operasi assign/revoke role sebaiknya lewat service ini
 * agar ada audit trail, validasi bisnis, dan konsistensi.
 *
 * Inject di Controller:
 *   public function __construct(private readonly RoleService $roleService) {}
 */
class RoleService
{
    /**
     * Assign role ke user baru saat registrasi / import.
     *
     * Flow:
     * 1. Validasi role ada di DB
     * 2. Cek tidak melanggar hierarki (tidak bisa assign role lebih tinggi dari diri sendiri)
     * 3. Assign ke user_roles
     * 4. Catat audit log
     */
    public function assignRoleToUser(
        User    $user,
        string  $roleName,
        ?User   $assignedBy = null,
        ?\DateTime $expiresAt = null
    ): void {
        $role = Role::where('name', $roleName)->firstOrFail();

        // Validasi hierarki: assigner tidak bisa assign role yang lebih tinggi dari dirinya
        if ($assignedBy && ! $assignedBy->isSuperAdmin()) {
            $assignerHighestHierarchy = $assignedBy->roles->min('hierarchy') ?? 99;
            if ($role->hierarchy <= $assignerHighestHierarchy) {
                throw new \InvalidArgumentException(
                    "Anda tidak dapat assign role '{$role->display_name}' karena lebih tinggi dari role Anda sendiri."
                );
            }
        }

        DB::transaction(function () use ($user, $role, $assignedBy, $expiresAt) {
            $user->assignRole($role, $assignedBy?->id, $expiresAt);

            Log::info("Role assigned", [
                'user_id'     => $user->id,
                'user_email'  => $user->email,
                'role'        => $role->name,
                'assigned_by' => $assignedBy?->id,
                'expires_at'  => $expiresAt,
            ]);
        });
    }

    /**
     * Setup lengkap saat user baru dibuat.
     * Berdasarkan kolom 'role' di tabel users → assign ke user_roles.
     *
     * Dipanggil di: UserObserver, RegisterController, ImportController
     */
    public function setupNewUser(User $user, ?int $createdBy = null): void
    {
        $roleMapping = [
            'superadmin'    => 'super_admin',
            'admin'         => 'admin_akademik',
            'dosen'         => 'dosen',
            'mahasiswa'     => 'mahasiswa',
        ];

        $roleName = $roleMapping[$user->role] ?? 'mahasiswa';

        $this->assignRoleToUser($user, $roleName, null);

        Log::info("New user setup complete", [
            'user_id'  => $user->id,
            'role'     => $roleName,
            'created_by' => $createdBy,
        ]);
    }

    /**
     * Cabut semua role dari user lalu assign satu role baru.
     * Berguna saat mengubah role user (mahasiswa jadi dosen, dll).
     */
    public function changeUserRole(User $user, string $newRoleName, ?User $changedBy = null): void
    {
        DB::transaction(function () use ($user, $newRoleName, $changedBy) {
            $oldRoles = $user->roles->pluck('name')->toArray();

            $user->syncRoles([$newRoleName], $changedBy?->id);

            Log::info("User role changed", [
                'user_id'   => $user->id,
                'from_roles'=> $oldRoles,
                'to_role'   => $newRoleName,
                'changed_by'=> $changedBy?->id,
            ]);
        });
    }

    /**
     * Assign permission langsung ke user (untuk kasus khusus).
     * Contoh: dosen tamu dapat input nilai untuk 1 kelas tertentu.
     */
    public function grantDirectPermission(
        User   $user,
        string $permissionName,
        ?User  $grantedBy = null,
        ?string $reason = null,
        ?\DateTime $expiresAt = null
    ): void {
        $permission = Permission::where('name', $permissionName)->firstOrFail();

        $user->grantPermission($permissionName, $grantedBy?->id, $reason);

        Log::info("Direct permission granted", [
            'user_id'    => $user->id,
            'permission' => $permissionName,
            'granted_by' => $grantedBy?->id,
            'reason'     => $reason,
            'expires_at' => $expiresAt,
        ]);
    }

    /**
     * Update permission satu role sekaligus.
     * Digunakan oleh admin di halaman manajemen role.
     */
    public function syncRolePermissions(Role $role, array $permissionNames, ?User $updatedBy = null): void
    {
        if ($role->is_system && ! ($updatedBy?->isSuperAdmin())) {
            throw new \InvalidArgumentException('Permission system role hanya bisa diubah oleh Super Admin.');
        }

        $permissionIds = Permission::whereIn('name', $permissionNames)->pluck('id');

        DB::transaction(function () use ($role, $permissionIds, $updatedBy) {
            $role->permissions()->sync(
                $permissionIds->mapWithKeys(fn($id) => [
                    $id => ['granted_at' => now(), 'granted_by' => $updatedBy?->id]
                ])->toArray()
            );

            // Invalidate cache untuk SEMUA user dengan role ini
            $role->users->each->clearPermissionCache();

            Log::info("Role permissions synced", [
                'role'        => $role->name,
                'permissions' => $permissionNames,
                'updated_by'  => $updatedBy?->id,
            ]);
        });
    }

    /**
     * Ambil semua role yang bisa di-assign oleh seorang user.
     * User hanya bisa assign role yang lebih rendah hierarkinya.
     */
    public function getAssignableRoles(User $assigner): \Illuminate\Database\Eloquent\Collection
    {
        if ($assigner->isSuperAdmin()) {
            return Role::orderBy('hierarchy')->get();
        }

        $minHierarchy = $assigner->roles->min('hierarchy') ?? 99;

        return Role::where('hierarchy', '>', $minHierarchy)
            ->orderBy('hierarchy')
            ->get();
    }
}
