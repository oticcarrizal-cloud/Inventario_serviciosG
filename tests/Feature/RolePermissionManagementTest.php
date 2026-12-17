<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolePermissionManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_create_a_role_and_its_permissions_control_routes(): void
    {
        $administrator = User::factory()->create(['role' => 'administrador']);
        $this->actingAs($administrator)
            ->get(route('inventory.admin.roles'))
            ->assertOk()
            ->assertSee('Roles y permisos');

        $this->actingAs($administrator)
            ->from(route('inventory.admin.roles'))
            ->post(route('inventory.admin.roles.save'), [
                'name' => 'Operador de inventario',
                'slug' => 'operador-inventario',
                'permissions' => ['inventory.access', 'tools.manage'],
            ])
            ->assertRedirect(route('inventory.admin.roles'));

        $role = Role::where('slug', 'operador-inventario')->firstOrFail();
        $this->assertSame(
            ['inventory.access', 'tools.manage'],
            $role->permissions()->orderBy('slug')->pluck('slug')->all()
        );

        $operator = User::factory()->create(['role' => $role->slug]);
        $this->actingAs($operator)
            ->get(route('inventory.tools.index'))
            ->assertOk();
        $this->get(route('inventory.reports.index'))->assertForbidden();
        $this->get(route('inventory.admin.roles'))->assertForbidden();

        $this->actingAs($administrator)
            ->from(route('inventory.admin.roles'))
            ->put(route('inventory.admin.roles.update', $role), [
                'name' => $role->name,
                'permissions' => ['inventory.access', 'reports.view'],
            ])
            ->assertRedirect(route('inventory.admin.roles'));

        $this->actingAs($operator->fresh())
            ->get(route('inventory.tools.index'))
            ->assertForbidden();
        $this->get(route('inventory.reports.index'))->assertOk();
    }

    public function test_administrator_can_change_permissions_but_cannot_remove_their_last_role_management_access(): void
    {
        $administrator = User::factory()->create(['role' => 'administrador']);
        $role = Role::where('slug', 'administrador')->firstOrFail();
        $permissions = $role->permissions()->pluck('slug')->all();

        $this->actingAs($administrator)
            ->from(route('inventory.admin.roles'))
            ->put(route('inventory.admin.roles.update', $role), [
                'name' => $role->name,
                'permissions' => array_values(array_diff($permissions, ['roles.manage'])),
            ])
            ->assertSessionHasErrors('permissions');

        $this->assertTrue($administrator->fresh()->hasPermission('roles.manage'));
    }

    public function test_administrator_can_assign_a_custom_role_when_creating_a_user(): void
    {
        $administrator = User::factory()->create(['role' => 'administrador']);
        $role = Role::create([
            'name' => 'Consulta de inventario',
            'slug' => 'consulta-inventario',
            'is_system' => false,
        ]);
        $role->permissions()->sync(
            Permission::whereIn('slug', ['inventory.access', 'tools.manage'])->pluck('id')
        );

        $this->actingAs($administrator)
            ->get(route('inventory.admin.users'))
            ->assertOk()
            ->assertSee('Consulta de inventario');

        $this->post(route('inventory.admin.users.save'), [
            'name' => 'Usuario de inventario',
            'username' => 'consulta',
            'email' => 'consulta@carrizal.test',
            'password' => 'Password@123',
            'role' => $role->slug,
        ])->assertSessionHasNoErrors();

        $user = User::where('username', 'consulta')->firstOrFail();
        $this->assertSame($role->slug, $user->role);
        $this->assertTrue($user->hasPermission('tools.manage'));
    }

    public function test_assigned_custom_roles_cannot_be_deleted(): void
    {
        $administrator = User::factory()->create(['role' => 'administrador']);
        $role = Role::create([
            'name' => 'Operador temporal',
            'slug' => 'operador-temporal',
            'is_system' => false,
        ]);
        User::factory()->create(['role' => $role->slug]);

        $this->actingAs($administrator)
            ->from(route('inventory.admin.roles'))
            ->delete(route('inventory.admin.roles.delete', $role))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }

    public function test_reseeding_does_not_overwrite_role_permission_changes(): void
    {
        $role = Role::where('slug', 'asistente')->firstOrFail();
        $role->permissions()->detach(
            Permission::where('slug', 'counts.manage')->value('id')
        );

        $this->seed(AuthorizationSeeder::class);

        $this->assertFalse($role->fresh()->permissions()->where('slug', 'counts.manage')->exists());
    }
}
