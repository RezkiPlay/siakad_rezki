<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\RoleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * RoleController
 *
 * Endpoint admin untuk:
 * - Lihat semua user + role mereka
 * - Assign / revoke role ke user
 * - Lihat & edit permission per role
 *
 * Semua route dilindungi permission: role.viewAny, role.assign, dll.
 */
class RoleController extends Controller
{
    public function __construct(private readonly RoleService $roleService)
    {
        $this->middleware('permission:role.viewAny')->only(['index', 'users']);
        $this->middleware('permission:role.assign')->only(['assignRole', 'storeAssignment']);
        $this->middleware('permission:role.revoke')->only(['revokeRole']);
        $this->middleware('permission:permission.manage')->only(['editPermissions', 'updatePermissions']);
    }

    /**
     * Halaman manajemen role — daftar semua role + jumlah user + permissions.
     */
    public function index(): View
    {
        $roles = Role::withCount('users')
            ->with('permissions')
            ->orderBy('hierarchy')
            ->get();

        $permissionGroups = Permission::orderBy('group')->orderBy('name')
            ->get()
            ->groupBy('group');

        return view('rbac.roles.index', compact('roles', 'permissionGroups'));
    }

    /**
     * Daftar user dengan role mereka.
     */
    public function users(Request $request): View
    {
        $users = User::with(['roles'])
            ->when($request->role, fn($q, $role) =>
                $q->whereHas('roles', fn($r) => $r->where('name', $role))
            )
            ->when($request->search, fn($q, $search) =>
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
            )
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $roles = Role::orderBy('hierarchy')->get();

        return view('rbac.users.index', compact('users', 'roles'));
    }

    /**
     * Form assign role ke user.
     */
    public function assignRole(User $user): View
    {
        $assignableRoles = $this->roleService->getAssignableRoles(Auth::user());
        $currentRoles    = $user->roles;

        return view('rbac.users.assign-role', compact('user', 'assignableRoles', 'currentRoles'));
    }

    /**
     * Simpan assignment role.
     */
    public function storeAssignment(Request $request, User $user): RedirectResponse
    {
        $request->validate([
            'role'       => ['required', 'exists:roles,name'],
            'expires_at' => ['nullable', 'date', 'after:today'],
        ]);

        try {
            $expiresAt = $request->expires_at ? new \DateTime($request->expires_at) : null;

            $this->roleService->assignRoleToUser(
                $user,
                $request->role,
                Auth::user(),
                $expiresAt
            );

            return redirect()->route('admin.rbac.users')
                ->with('success', "Role berhasil di-assign ke {$user->name}.");
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['role' => $e->getMessage()]);
        }
    }

    /**
     * Cabut role dari user.
     */
    public function revokeRole(Request $request, User $user): RedirectResponse
    {
        $request->validate(['role' => ['required', 'exists:roles,name']]);

        // Proteksi: tidak bisa cabut role super_admin dari diri sendiri
        if ($request->role === 'super_admin' && $user->id === Auth::id()) {
            return back()->withErrors(['role' => 'Tidak dapat mencabut role Super Admin dari diri sendiri.']);
        }

        $user->revokeRole($request->role);

        return back()->with('success', "Role '{$request->role}' berhasil dicabut dari {$user->name}.");
    }

    /**
     * Form edit permission sebuah role.
     */
    public function editPermissions(Role $role): View
    {
        $allPermissions = Permission::orderBy('group')->orderBy('name')
            ->get()
            ->groupBy('group');

        $rolePermissions = $role->permissions->pluck('name')->toArray();

        return view('rbac.roles.edit-permissions', compact('role', 'allPermissions', 'rolePermissions'));
    }

    /**
     * Update permission sebuah role.
     */
    public function updatePermissions(Request $request, Role $role): RedirectResponse
    {
        $request->validate([
            'permissions'   => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,name'],
        ]);

        try {
            $this->roleService->syncRolePermissions(
                $role,
                $request->permissions ?? [],
                Auth::user()
            );

            return back()->with('success', "Permission role '{$role->display_name}' berhasil diupdate.");
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['permissions' => $e->getMessage()]);
        }
    }
}
