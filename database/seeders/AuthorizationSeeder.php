<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Support\PermissionCatalog;
use Illuminate\Database\Seeder;

class AuthorizationSeeder extends Seeder
{
    public function run(): void
    {
        foreach (PermissionCatalog::permissions() as $slug => $attributes) {
            Permission::firstOrCreate(
                ['slug' => $slug],
                ['name' => $attributes['name'], 'category' => $attributes['category']]
            );
        }

        foreach (PermissionCatalog::roles() as $slug => $attributes) {
            $role = Role::firstOrCreate(
                ['slug' => $slug],
                ['name' => $attributes['name'], 'is_system' => $attributes['is_system']]
            );

            if (! $role->wasRecentlyCreated) {
                continue;
            }

            $permissionIds = [];
            foreach ($attributes['permissions'] as $permissionSlug) {
                $permission = Permission::where('slug', $permissionSlug)->firstOrFail();
                $permissionIds[] = $permission->id;
            }

            $role->permissions()->sync($permissionIds);
        }
    }
}
