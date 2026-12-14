<?php

namespace Tests\Feature;

use App\Models\Tool;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExternalAttentionTest extends TestCase
{
    use RefreshDatabase;

    public function test_external_attention_records_items_and_verifies_arrival(): void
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
            'code' => 'EA-TOOL',
            'name' => 'Taladro',
            'asset_type' => 'herramienta',
            'unit' => 'unidad',
            'quantity' => 3,
            'status' => 'Disponible',
        ]);
        $materialName = 'Material personalizado';
        $material = Tool::create([
            'code' => 'EA-MATERIAL',
            'name' => $materialName,
            'asset_type' => 'material',
            'unit' => 'bolsa',
            'quantity' => 10,
            'status' => 'Disponible',
        ]);

        $this->actingAs($user)->post(route('inventory.attentions.store'), [
            'location' => 'Sector La Vega',
            'description' => 'Reparación de acera',
            'items' => [
                ['tool_id' => $tool->id, 'quantity' => 2],
                ['tool_id' => $material->id, 'quantity' => 5],
            ],
        ])->assertRedirect();

        $attention = DB::table('external_attentions')->first();
        $this->assertSame(1, $tool->fresh()->quantity);
        $this->assertSame(5, $material->fresh()->quantity);

        $this->get(route('inventory.attentions.index'))
            ->assertOk()
            ->assertSee('class="record-table attention-table"', false)
            ->assertSee('title="Registrar llegada"', false)
            ->assertSee('title="Ver detalles"', false)
            ->assertSee('Registrar llegada')
            ->assertSee(route('inventory.attentions.arrival', $attention->id))
            ->assertSee('Registrar atención');
        $this->get(route('inventory.attentions.create'))
            ->assertOk()
            ->assertSee('name="location"', false)
            ->assertSee('data-attention-select', false)
            ->assertDontSee('dlg-attention');
        $this->get(route('inventory.attentions.show', $attention->id))
            ->assertOk()
            ->assertSee('Sector La Vega')
            ->assertSee('Asistente Prueba')
            ->assertSee('Taladro')
            ->assertSee($material->name)
            ->assertSee('attention-detail-columns', false)
            ->assertSee('Verificar llegada')
            ->assertDontSee('name="returned[', false);

        $toolItemId = DB::table('external_attention_items')->where('tool_id', $tool->id)->value('id');
        $materialItemId = DB::table('external_attention_items')->where('tool_id', $material->id)->value('id');

        $this->get(route('inventory.attentions.arrival', $attention->id))
            ->assertOk()
            ->assertSee('name="returned['.$toolItemId.']"', false)
            ->assertSee('name="returned['.$materialItemId.']"', false);

        $this->post(route('inventory.attentions.close', $attention->id), [
            'returned' => [$toolItemId => 1, $materialItemId => 4],
        ])->assertSessionHasErrors('returned');

        $this->assertSame('En curso', DB::table('external_attentions')->where('id', $attention->id)->value('status'));
        $this->assertSame(1, $tool->fresh()->quantity);
        $this->assertSame(5, $material->fresh()->quantity);

        $this->post(route('inventory.attentions.close', $attention->id), [
            'returned' => [$toolItemId => 2, $materialItemId => 4],
        ])->assertRedirect(route('inventory.attentions.show', $attention->id));

        $this->assertSame('Culminada', DB::table('external_attentions')->where('id', $attention->id)->value('status'));
        $this->assertSame(3, $tool->fresh()->quantity);
        $this->assertSame(9, $material->fresh()->quantity);
        $this->assertSame(2, DB::table('external_attention_items')->where('id', $toolItemId)->value('quantity_returned'));
        $this->assertSame(4, DB::table('external_attention_items')->where('id', $materialItemId)->value('quantity_returned'));
        $this->get(route('inventory.attentions.arrival', $attention->id))
            ->assertRedirect(route('inventory.attentions.show', $attention->id));
    }
}
