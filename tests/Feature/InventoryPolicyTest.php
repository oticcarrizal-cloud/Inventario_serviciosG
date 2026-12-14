<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\LocalWork;
use App\Models\MaintenanceRecord;
use App\Models\StockCount;
use App\Models\Tool;
use App\Models\ToolLoan;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_returned_loan_cannot_be_received_again(): void
    {
        $user = User::factory()->create();
        $tool = Tool::factory()->create();

        $this->actingAs($user)->post(route('inventory.loans.store'), [
            'tool_id' => $tool->id,
            'borrower_name' => 'Persona de prueba',
            'borrower_id_number' => 'ID-100',
            'department' => 'Operaciones',
            'quantity' => 1,
        ])->assertRedirect();

        $loan = ToolLoan::query()->firstOrFail();
        $payload = ['return_condition' => 'Buen estado'];

        $this->post(route('inventory.loans.return', $loan), $payload)->assertRedirect();
        $this->post(route('inventory.loans.return', $loan), $payload)->assertForbidden();
    }

    public function test_closed_stock_count_cannot_be_modified(): void
    {
        $user = User::factory()->create();
        $warehouse = Warehouse::factory()->create();
        $count = StockCount::create([
            'warehouse_id' => $warehouse->id,
            'started_by' => $user->id,
            'status' => 'Cerrado',
        ]);

        $this->actingAs($user)
            ->put(route('inventory.counts.update', $count), ['action' => 'save'])
            ->assertForbidden();
    }

    public function test_warehouse_budget_and_maintenance_policies_match_operational_roles(): void
    {
        $assistant = User::factory()->create();
        $director = User::factory()->director()->create();

        $this->assertTrue($assistant->can('viewAny', Warehouse::class));
        $this->assertFalse($assistant->can('create', Warehouse::class));
        $this->assertTrue($director->can('create', Warehouse::class));
        $this->assertTrue($director->can('update', Budget::class));
        $this->assertFalse($assistant->can('update', Budget::class));
        $this->assertTrue($assistant->can('create', MaintenanceRecord::class));
        $this->assertFalse($director->can('create', MaintenanceRecord::class));
    }

    public function test_completed_local_work_cannot_be_completed_again(): void
    {
        $assistant = User::factory()->create();
        $work = LocalWork::create([
            'work_name' => 'Trabajo concluido',
            'status' => 'Culminada',
            'created_by' => $assistant->id,
            'started_at' => now(),
            'completed_at' => now(),
        ]);

        $this->assertTrue($assistant->can('view', $work));
        $this->assertFalse($assistant->can('complete', $work));
    }
}
