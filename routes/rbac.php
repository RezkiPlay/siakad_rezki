<?php

use App\Http\Controllers\RoleController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| RBAC Management Routes
| Prefix: /admin/rbac
| Middleware: auth + active + timeout + permission:role.viewAny
|--------------------------------------------------------------------------
*/

Route::prefix('admin/rbac')
    ->name('admin.rbac.')
    ->middleware(['web', 'auth', 'active', 'timeout'])
    ->group(function () {

        // Daftar semua role + permissions
        Route::get('/roles',                              [RoleController::class, 'index'])
            ->name('roles.index')
            ->middleware('permission:role.viewAny');

        // Edit permission sebuah role
        Route::get('/roles/{role}/permissions',           [RoleController::class, 'editPermissions'])
            ->name('roles.permissions.edit')
            ->middleware('permission:permission.manage');

        Route::put('/roles/{role}/permissions',           [RoleController::class, 'updatePermissions'])
            ->name('roles.permissions.update')
            ->middleware('permission:permission.manage');

        // Daftar user + role mereka
        Route::get('/users',                             [RoleController::class, 'users'])
            ->name('users')
            ->middleware('permission:role.viewAny');

        // Assign role ke user
        Route::get('/users/{user}/assign-role',          [RoleController::class, 'assignRole'])
            ->name('users.assign-role')
            ->middleware('permission:role.assign');

        Route::post('/users/{user}/assign-role',         [RoleController::class, 'storeAssignment'])
            ->name('users.assign-role.store')
            ->middleware('permission:role.assign');

        // Cabut role dari user
        Route::delete('/users/{user}/revoke-role',       [RoleController::class, 'revokeRole'])
            ->name('users.revoke-role')
            ->middleware('permission:role.revoke');
    });
