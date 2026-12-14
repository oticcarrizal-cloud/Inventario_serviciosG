<?php

namespace Tests\Feature;

use App\Models\StockCount;
use App\Models\StockCountItem;
use App\Models\Tool;
use App\Models\ToolIncident;
use App\Models\ToolLoan;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InventoryBusinessFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_entry_records_the_new_balance_and_movement(): void
    {
        $user = User::factory()->create();
        $tool = Tool::factory()->create(['quantity' => 2]);

        $this->actingAs($user)->post(route('inventory.stock.store'), [
            'tool_id' => $tool->id,
            'quantity' => 3,
        ])->assertRedirect(route('inventory.stock.index'));

        $this->assertSame(5, $tool->fresh()->quantity);
        $this->assertDatabaseHas('inventory_movements', [
            'tool_id' => $tool->id,
            'movement_type' => 'ingreso_stock',
            'quantity' => 3,
            'balance_before' => 2,
            'balance_after' => 5,
            'performed_by' => $user->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'Entrada de inventario',
        ]);
    }

    public function test_closing_a_stock_count_reconciles_inventory_and_records_a_finding(): void
    {
        $user = User::factory()->create();
        $warehouse = Warehouse::factory()->create();
        $tool = Tool::factory()->create(['warehouse_id' => $warehouse->id, 'quantity' => 5]);

        $this->actingAs($user)->post(route('inventory.counts.store'), [
            'warehouse_id' => $warehouse->id,
        ])->assertRedirect();

        $count = StockCount::query()->firstOrFail();
        $item = StockCountItem::query()->firstOrFail();

        $this->put(route('inventory.counts.update', $count), [
            'action' => 'close',
            'counted' => [$item->id => 3],
        ])->assertRedirect(route('inventory.counts.show', $count));

        $this->assertSame('Cerrado', $count->fresh()->status);
        $this->assertSame(3, $tool->fresh()->quantity);
        $this->assertDatabaseHas('inventory_movements', [
            'tool_id' => $tool->id,
            'movement_type' => 'conteo_fisico_ajuste',
            'balance_before' => 5,
            'balance_after' => 3,
            'reference_type' => 'stock_count',
            'reference_id' => $count->id,
        ]);
        $this->assertSame(1, ToolIncident::query()->where('type', 'Faltante')->count());
        $this->assertSame(2, (int) ToolIncident::query()->where('type', 'Faltante')->value('quantity'));
        $this->assertSame(1, DB::table('user_notifications')->where('title', 'Diferencias en conteo físico')->count());
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'Conteo físico cerrado',
        ]);
    }

    public function test_stock_count_with_matching_quantities_closes_without_creating_incidents(): void
    {
        $user = User::factory()->create();
        $warehouse = Warehouse::factory()->create();
        $tool = Tool::factory()->create(['warehouse_id' => $warehouse->id, 'quantity' => 3]);

        $this->actingAs($user)->post(route('inventory.counts.store'), [
            'warehouse_id' => $warehouse->id,
        ])->assertRedirect();
        $count = StockCount::query()->firstOrFail();
        $item = StockCountItem::query()->firstOrFail();

        $this->put(route('inventory.counts.update', $count), [
            'action' => 'close',
            'counted' => [$item->id => 3],
        ])->assertRedirect(route('inventory.counts.show', $count));

        $this->assertSame('Cerrado', $count->fresh()->status);
        $this->assertSame(3, $tool->fresh()->quantity);
        $this->assertDatabaseCount('tool_incidents', 0);
        $this->assertDatabaseHas('user_notifications', [
            'title' => 'Conteo físico completado',
            'body' => $warehouse->name.' · '.$count->fresh()->closed_at->format('d/m/Y H:i').' · todas las cantidades cuadraron, sin diferencias.',
        ]);
    }

    public function test_insufficient_stock_rejects_a_loan_without_changing_stock_or_audit_log(): void
    {
        $user = User::factory()->create();
        $tool = Tool::factory()->create(['quantity' => 1]);

        $this->actingAs($user)->post(route('inventory.loans.store'), [
            'tool_id' => $tool->id,
            'borrower_name' => 'Persona de prueba',
            'borrower_id_number' => 'ID-200',
            'department' => 'Operaciones',
            'quantity' => 2,
        ])->assertSessionHasErrors('quantity');

        $this->assertSame(1, $tool->fresh()->quantity);
        $this->assertDatabaseCount('tool_loans', 0);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'Préstamo']);
    }

    public function test_loan_return_is_audited_and_updates_inventory_movements(): void
    {
        $user = User::factory()->create();
        $tool = Tool::factory()->create(['quantity' => 3]);
        $this->actingAs($user)->post(route('inventory.loans.store'), [
            'tool_id' => $tool->id,
            'borrower_name' => 'Persona de prueba',
            'borrower_id_number' => 'ID-300',
            'department' => 'Operaciones',
            'quantity' => 2,
        ])->assertRedirect();
        $loan = ToolLoan::query()->firstOrFail();

        $this->post(route('inventory.loans.return', $loan), [
            'return_condition' => 'Buen estado',
            'return_notes' => 'Revisión completada',
        ])->assertRedirect();

        $this->assertSame(3, $tool->fresh()->quantity);
        $this->assertNotNull($loan->fresh()->returned_at);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'action' => 'Préstamo']);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'action' => 'Devolución']);
        $this->assertDatabaseHas('inventory_movements', [
            'reference_type' => 'tool_loan',
            'reference_id' => $loan->id,
            'movement_type' => 'prestamo_devolucion',
            'balance_after' => 3,
        ]);
    }

    public function test_external_attention_accepts_a_partial_return_of_consumable_material(): void
    {
        $user = User::factory()->create();
        $material = Tool::factory()->create([
            'asset_type' => 'material',
            'quantity' => 10,
        ]);

        $this->actingAs($user)->post(route('inventory.attentions.store'), [
            'location' => 'Sector La Ladera',
            'description' => 'Entrega de pintura',
            'items' => [['tool_id' => $material->id, 'quantity' => 5]],
        ])->assertRedirect();
        $attention = DB::table('external_attentions')->first();
        $item = DB::table('external_attention_items')->first();

        $this->assertSame(5, $material->fresh()->quantity);
        $this->post(route('inventory.attentions.close', $attention->id), [
            'returned' => [$item->id => 2],
        ])->assertRedirect();

        $this->assertSame(7, $material->fresh()->quantity);
        $this->assertSame(2, (int) DB::table('external_attention_items')->where('id', $item->id)->value('quantity_returned'));
        $this->assertSame('Culminada', DB::table('external_attentions')->where('id', $attention->id)->value('status'));
        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'action' => 'Atención externa culminada']);
    }

    public function test_csv_report_export_is_audited_and_neutralizes_spreadsheet_formulas(): void
    {
        $user = User::factory()->administrator()->create();
        Tool::factory()->create([
            'name' => '=HYPERLINK("https://example.test","open")',
        ]);

        $response = $this->actingAs($user)->get(route('inventory.export', [
            'tipo' => 'inventario',
            'formato' => 'csv',
        ]))->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $this->assertStringContainsString("'=HYPERLINK", $response->getContent());
        $this->assertDatabaseHas('report_exports', [
            'generated_by' => $user->id,
            'report_type' => 'inventario',
            'format' => 'csv',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'Exportación CSV',
            'details' => 'inventario',
        ]);
    }

    public function test_pdf_export_is_recorded_and_audited(): void
    {
        $user = User::factory()->administrator()->create();

        $this->actingAs($user)->get(route('inventory.export', [
            'tipo' => 'inventario',
            'formato' => 'pdf',
        ]))->assertOk()->assertSee('<title>Reporte inventario</title>', false);

        $this->assertDatabaseHas('report_exports', [
            'generated_by' => $user->id,
            'report_type' => 'inventario',
            'format' => 'pdf',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'Exportación PDF',
        ]);
    }

    public function test_maintenance_completion_restores_availability_and_is_audited(): void
    {
        $user = User::factory()->create();
        $tool = Tool::factory()->create(['status' => 'En mantenimiento', 'quantity' => 1]);

        $this->actingAs($user)->post(route('inventory.maintenance.store', $tool), [
            'description' => 'Cambio de piezas y prueba operativa',
        ])->assertRedirect(route('inventory.tools.show', $tool));

        $this->assertSame('Disponible', $tool->fresh()->status);
        $this->assertDatabaseHas('maintenance_records', [
            'tool_id' => $tool->id,
            'registered_by' => $user->id,
            'description' => 'Cambio de piezas y prueba operativa',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'Mantenimiento finalizado',
            'details' => $tool->code,
        ]);
    }
}
