<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Role Model
 *
 * @property int    $id
 * @property string $name          snake_case: 'super_admin'
 * @property string $display_name  Human-readable: 'Super Admin'
 * @property string $color         Hex color untuk badge UI
 * @property bool   $is_system     System role tidak bisa dihapus
 * @property int    $hierarchy     Semakin kecil = semakin tinggi akses
 */
class Role extends Model
{
    protected $table = 'roles';

    protected $fillable = [
        'name', 'display_name', 'description',
        'color', 'is_system', 'hierarchy',
    ];

    protected $casts = [
        'is_system' => 'boolean',
        'hierarchy' => 'integer',
    ];

    // ── Relationships ─────────────────────────────────────────────────────────

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(
            Permission::class,
            'role_permissions',
            'role_id',
            'permission_id'
        )->withPivot('granted_at', 'granted_by');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'user_roles',
            'role_id',
            'user_id'
        )->withPivot('assigned_at', 'assigned_by', 'expires_at');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public function isSuperAdmin(): bool
    {
        return $this->name === 'super_admin';
    }

    /** Ambil semua permission names sebagai array */
    public function permissionNames(): array
    {
        return $this->permissions->pluck('name')->toArray();
    }
}
