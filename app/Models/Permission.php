<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Permission Model
 *
 * @property int    $id
 * @property string $name         dot-notation: 'krs.create'
 * @property string $display_name 'Buat KRS'
 * @property string $group        'krs', 'nilai', 'user', dll
 */
class Permission extends Model
{
    protected $table = 'permissions';

    protected $fillable = ['name', 'display_name', 'group', 'description'];

    // ── Relationships ─────────────────────────────────────────────────────────

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_permissions', 'permission_id', 'role_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_permissions', 'permission_id', 'user_id')
            ->withPivot('type', 'expires_at', 'reason');
    }

    // ── Scopes ────────────────────────────────────────────────────────────────

    /** Filter per group: Permission::byGroup('krs')->get() */
    public function scopeByGroup($query, string $group)
    {
        return $query->where('group', $group);
    }
}
