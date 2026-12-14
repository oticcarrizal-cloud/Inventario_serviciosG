<?php

namespace Tests\Feature;

use App\Models\Tool;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LocalWorkTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_work_registers_items_and_can_be_completed(): void
    {
        $user = User::create([
            'name' => 'Asistente',
            'surname' => 'Prueba',
            'username' => 'asistente',
            'email' => 'asistente@carrizal.test',
            'password' => 'Carrizal#2026x',
            'role' => 'asistente',
            'is_active' => true,
        ]);
        $tool = Tool::create([
            'code' => 'LW-TOOL',
            'name' => 'Taladro local',
            'asset_type' => 'herramienta',
            'unit' => 'unidad',
            'quantity' => 3,
            'status' => 'Disponible',
        ]);
        $material = Tool::create([
            'code' => 'LW-MATERIAL',
            'name' => 'Pintura local',
            'asset_type' => 'material',
            'unit' => 'galón',
            'quantity' => 10,
            'status' => 'Disponible',
        ]);

        $this->actingAs($user)->post(route('inventory.local-works.store'), [
            'work' => 'Reparación del depósito',
            'description' => 'Mantenimiento interno',
            'items' => [
                ['tool_id' => $tool->id, 'quantity' => 2],
                ['tool_id' => $material->id, 'quantity' => 5],
            ],
        ])->assertRedirect();

        $work = DB::table('local_works')->first();
        $this->assertSame('Reparación del depósito', $work->work_name);
        $this->assertSame(1, $tool->fresh()->quantity);
        $this->assertSame(5, $material->fresh()->quantity);

        $this->get(route('inventory.local-works.index'))
            ->assertOk()
            ->assertSee('Trabajo local')
            ->assertSee('Culminar trabajo');
        $this->get(route('inventory.local-works.create'))
            ->assertOk()
            ->assertSee('name="work"', false)
            ->assertSee('data-attention-select', false);
        $this->get(route('inventory.local-works.show', $work->id))
            ->assertOk()
            ->assertSee('Reparación del depósito')
            ->assertSee('Culminar trabajo')
            ->assertSee($material->name);

        $toolItemId = DB::table('local_work_items')->where('tool_id', $tool->id)->value('id');
        $materialItemId = DB::table('local_work_items')->where('tool_id', $material->id)->value('id');

        $this->get(route('inventory.local-works.completion', $work->id))
            ->assertOk()
            ->assertSee('name="returned['.$toolItemId.']"', false)
            ->assertSee('Culminar trabajo');

        $this->post(route('inventory.local-works.complete', $work->id), [
            'returned' => [$toolItemId => 1, $materialItemId => 3],
        ])->assertSessionHasErrors('returned');
        $this->assertSame('En curso', DB::table('local_works')->where('id', $work->id)->value('status'));

        $this->post(route('inventory.local-works.complete', $work->id), [
            'returned' => [$toolItemId => 2, $materialItemId => 3],
        ])->assertRedirect(route('inventory.local-works.show', $work->id));

        $this->assertSame('Culminada', DB::table('local_works')->where('id', $work->id)->value('status'));
        $this->assertSame(3, $tool->fresh()->quantity);
        $this->assertSame(8, $material->fresh()->quantity);
        $this->get(route('inventory.local-works.completion', $work->id))
            ->assertRedirect(route('inventory.local-works.show', $work->id));
    }
}