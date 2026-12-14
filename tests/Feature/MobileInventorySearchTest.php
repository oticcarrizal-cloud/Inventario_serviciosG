<?php

namespace Tests\Feature;

use App\Models\Tool;
use App\Models\ToolLoan;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MobileInventorySearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_mobile_search_filters_each_inventory_section(): void
    {
        $user = User::create([
            'name' => 'Asistente',
            'username' => 'asistente',
            'email' => 'asistente@carrizal.test',
            'password' => 'Carrizal#2026x',
            'role' => 'asistente',
            'is_active' => true,
        ]);
        $warehouse = Warehouse::create(['name' => 'Depósito Búsqueda', 'location' => 'Zona norte', 'active' => true]);
        $tool = Tool::create([
            'code' => 'SRCH-001',
            'name' => 'Taladro Búsqueda',
            'asset_type' => 'herramienta',
            'unit' => 'unidad',
            'quantity' => 3,
            'status' => 'Disponible',
            'warehouse_id' => $warehouse->id,
        ]);
        ToolLoan::create([
            'tool_id' => $tool->id,
            'borrower_name' => 'Persona Búsqueda',
            'borrower_id_number' => '12345678',
            'department' => 'Obras Públicas',
            'quantity' => 1,
            'issued_at' => now(),
            'issued_by' => $user->id,
        ]);
        DB::table('external_attentions')->insert([
            'location' => 'Sector Búsqueda',
            'description' => 'Reparación de prueba',
            'status' => 'En curso',
            'created_by' => $user->id,
            'started_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('local_works')->insert([
            'work_name' => 'Trabajo local de búsqueda',
            'description' => 'Mantenimiento interno',
            'status' => 'En curso',
            'created_by' => $user->id,
            'started_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user);

        foreach ([
            '/inventario/herramientas?q=Taladro' => 'Taladro Búsqueda',
            '/inventario/almacenes?q=Depósito' => 'Depósito Búsqueda',
            '/inventario/prestamos?q=Persona' => 'Persona Búsqueda',
            '/inventario/atenciones-externas?q=Sector' => 'Sector Búsqueda',
            '/inventario/trabajo-local?q=Trabajo' => 'Trabajo local de búsqueda',
        ] as $url => $match) {
            $this->get($url)
                ->assertOk()
                ->assertSee($match)
                ->assertSee('inventory-mobile-controls', false)
                ->assertSee('name="q"', false);
        }
    }
}