<?php

namespace Tests\Feature;

use App\Models\StockCount;
use App\Models\StockCountItem;
use App\Models\Tool;
use App\Models\ToolLoan;
use App\Models\User;
use App\Models\Warehouse;
use Database\Seeders\InventorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::create([
            'name' => ucfirst($role),
            'username' => $role,
            'email' => $role.'@carrizal.test',
            'password' => 'Carrizal#2026x',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(InventorySeeder::class);
    }

    public function test_inventory_seeder_includes_five_additional_departments(): void
    {
        foreach ([
            'Administración',
            'Atención al Ciudadano',
            'Catastro',
            'Protección Civil',
            'Seguridad Ciudadana',
        ] as $department) {
            $this->assertDatabaseHas('departments', ['name' => $department, 'active' => true]);
        }
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/inventario')->assertRedirect('/login');
    }

    public function test_user_can_log_in_with_username(): void
    {
        $this->user('asistente');

        $this->post('/login', ['login' => 'asistente', 'password' => 'Carrizal#2026x'])
            ->assertRedirect(route('inventory.dashboard'));
        $this->assertAuthenticated();
    }

    public function test_disabled_user_cannot_log_in(): void
    {
        $u = $this->user('asistente');
        $u->update(['is_active' => false]);

        $this->post('/login', ['login' => 'asistente', 'password' => 'Carrizal#2026x'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_configuration_page_is_removed(): void
    {
        $this->actingAs($this->user('administrador'))
            ->get('/inventario/admin/configuracion')
            ->assertNotFound();
    }

    public function test_role_matrix(): void
    {
        $matrix = [
            // ruta => [administrador, director, asistente]
            'inventory.dashboard' => [200, 200, 200],
            'inventory.tools.index' => [200, 200, 200],
            'inventory.loans.index' => [200, 200, 200],
            'inventory.local-works.index' => [200, 200, 200],
            'inventory.incidents.index' => [200, 200, 200],
            'inventory.tools.create' => [200, 200, 200],
            'inventory.stock.index' => [200, 403, 200],
            'inventory.counts.index' => [200, 403, 200],
            'inventory.budgets.index' => [200, 200, 403],
            'inventory.reports.index' => [200, 200, 403],
            'inventory.assistants.create' => [403, 200, 403],
            'inventory.admin.users' => [200, 403, 403],
            'inventory.admin.audit' => [200, 403, 403],
            'inventory.backups.index' => [200, 403, 403],
        ];

        foreach (['administrador' => 0, 'director' => 1, 'asistente' => 2] as $role => $i) {
            $this->actingAs($this->user($role));
            foreach ($matrix as $route => $expected) {
                $this->get(route($route))->assertStatus($expected[$i], "{$role} → {$route}");
            }
            auth()->logout();
        }
    }

    public function test_general_pdf_lists_inventory_and_charts_other_report_sections(): void
    {
        $this->actingAs($this->user('administrador'));

        $this->get(route('inventory.export', ['tipo' => 'general', 'formato' => 'pdf']))
            ->assertOk()
            ->assertSee('id="general-inventory"', false)
            ->assertSee('class="charts"', false)
            ->assertSee('Procesos y resultados')
            ->assertSee('Distribución de unidades')
            ->assertSee('Actividad mensual de')
            ->assertSee('general-loans', false)
            ->assertSee('general-maintenance', false)
            ->assertSee('general-incidents', false)
            ->assertSee('Préstamos por departamento')
            ->assertSee('Mantenimiento por departamento')
            ->assertSee('Incidencias por tipo')
            ->assertDontSee('<th>Sección</th>', false);
    }

    public function test_director_assistant_registration_is_available_from_its_own_page(): void
    {
        $this->actingAs($this->user('director'));

        $this->get(route('inventory.dashboard'))
            ->assertOk()
            ->assertSee(route('inventory.assistants.create'), false)
            ->assertDontSee('action="'.route('inventory.assistants.store').'"', false);

        $this->get(route('inventory.assistants.create'))
            ->assertOk()
            ->assertSee('Registrar asistente')
            ->assertSee('action="'.route('inventory.assistants.store').'"', false)
            ->assertSee('name="password_confirmation"', false);
    }

    public function test_director_and_administrator_can_add_warehouses(): void
    {
        foreach (['administrador', 'director'] as $role) {
            $this->actingAs($this->user($role));

            $this->post(route('inventory.catalogs.store', ['type' => 'warehouse']), [
                'name' => 'Almacén '.$role,
                'location' => 'Ubicación '.$role,
            ])->assertSessionHasNoErrors();

            $this->assertDatabaseHas('warehouses', [
                'name' => 'Almacén '.$role,
                'location' => 'Ubicación '.$role,
                'active' => true,
            ]);

            auth()->logout();
        }
    }

    public function test_assistant_cannot_add_warehouses(): void
    {
        $this->actingAs($this->user('asistente'));

        $this->post(route('inventory.catalogs.store', ['type' => 'warehouse']), [
            'name' => 'Almacén restringido',
            'location' => 'N/A',
        ])->assertForbidden();

        $this->assertDatabaseMissing('warehouses', ['name' => 'Almacén restringido']);
    }

    public function test_stock_entry_accepts_leading_zero_quantity(): void
    {
        $this->actingAs($this->user('asistente'));
        $tool = Tool::create([
            'code' => 'STOCK-001',
            'name' => 'Herramienta de prueba',
            'status' => 'Disponible',
            'quantity' => 3,
        ]);

        $this->post(route('inventory.stock.store'), [
            'tool_id' => $tool->id,
            'quantity' => '001',
        ])->assertSessionHasNoErrors();

        $this->assertSame(4, $tool->fresh()->quantity);
    }

    public function test_zero_stock_is_shown_as_exhausted_in_orange_and_returns_to_available_after_restock(): void
    {
        $this->actingAs($this->user('asistente'));
        $tool = Tool::create([
            'code' => 'EMPTY-001',
            'name' => 'Material agotado',
            'asset_type' => 'material',
            'status' => 'Disponible',
            'quantity' => 0,
        ]);
        $equipment = Tool::create([
            'code' => 'EMPTY-002',
            'name' => 'Herramienta agotada',
            'asset_type' => 'herramienta',
            'status' => 'Disponible',
            'quantity' => 0,
        ]);

        $this->get(route('inventory.tools.index'))
            ->assertOk()
            ->assertSee('<span class="chip warn">Agotado</span>', false);
        $this->get(route('inventory.tools.show', $tool))
            ->assertOk()
            ->assertSee('<span class="chip warn">Agotado</span>', false);
        $this->get(route('inventory.tools.show', $equipment))
            ->assertOk()
            ->assertSee('<span class="chip warn">Agotado</span>', false);

        $this->post(route('inventory.stock.store'), [
            'tool_id' => $tool->id,
            'quantity' => 1,
        ])->assertSessionHasNoErrors();

        $this->get(route('inventory.tools.show', $tool->fresh()))
            ->assertOk()
            ->assertSee('<span class="chip ok">Disponible</span>', false);
    }

    public function test_inventory_all_tab_lists_and_filters_by_active_warehouse(): void
    {
        $this->actingAs($this->user('asistente'));
        $selectedWarehouse = Warehouse::create(['name' => 'Depósito Norte']);
        $otherWarehouse = Warehouse::create(['name' => 'Depósito Sur']);
        Tool::create([
            'code' => 'WAREHOUSE-001',
            'name' => 'Material del Norte',
            'warehouse_id' => $selectedWarehouse->id,
            'quantity' => 2,
        ]);
        Tool::create([
            'code' => 'WAREHOUSE-002',
            'name' => 'Material del Sur',
            'warehouse_id' => $otherWarehouse->id,
            'quantity' => 2,
        ]);

        $this->get(route('inventory.tools.index'))
            ->assertOk()
            ->assertSee('aria-label="Secciones de inventario"', false)
            ->assertSee('class="subtab on inventory-tab-select"', false)
            ->assertSee('name="tipo" form="inventory-filters"', false)
            ->assertSee('name="q" form="inventory-filters"', false)
            ->assertSee('name="status" form="inventory-filters"', false)
            ->assertSee('Insumos y equipos')
            ->assertSee('Almacenes')
            ->assertSee('Préstamos')
            ->assertSee('Atenciones externas');

        $this->get(route('inventory.tools.index', ['warehouse_id' => $selectedWarehouse->id]))
            ->assertOk()
            ->assertSee('Material del Norte')
            ->assertDontSee('Material del Sur');
    }

    public function test_inventory_tabs_include_warehouse_list_and_admins_can_register_warehouses_there(): void
    {
        $this->actingAs($this->user('administrador'));
        Warehouse::create(['name' => 'Almacén de muestra', 'location' => 'Edificio principal']);

        $this->get(route('inventory.warehouses.index'))
            ->assertOk()
            ->assertSee('Insumos y equipos')
            ->assertSee('Almacenes')
            ->assertSee('Préstamos')
            ->assertSee('Atenciones externas')
            ->assertSee('Registrar almacén')
            ->assertSee('<table class="warehouse-table">', false)
            ->assertSee('<th scope="col">Almacén</th>', false)
            ->assertSee('aria-label="Deshabilitar almacén Almacén de muestra"', false)
            ->assertSee('<svg class="ico"', false)
            ->assertSee('Almacén de muestra')
            ->assertSee('Edificio principal');

        $this->post(route('inventory.catalogs.store', ['type' => 'warehouse']), [
            '_form' => 'warehouse',
            'name' => 'Depósito de herramientas',
            'location' => 'Edificio principal',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('warehouses', [
            'name' => 'Depósito de herramientas',
            'location' => 'Edificio principal',
            'active' => true,
        ]);
    }

    public function test_disabling_a_warehouse_with_assets_requires_and_uses_an_active_destination(): void
    {
        $this->actingAs($this->user('administrador'));
        $source = Warehouse::create(['name' => 'Almacén de origen']);
        $destination = Warehouse::create(['name' => 'Almacén de destino']);
        $tool = Tool::create([
            'code' => 'MOVE-001',
            'name' => 'Activo para traslado',
            'warehouse_id' => $source->id,
        ]);

        $toggle = route('inventory.catalogs.toggle', ['type' => 'warehouse', 'id' => $source->id]);
        $this->get(route('inventory.warehouses.index'))
            ->assertOk()
            ->assertSee('name="destination_warehouse_id" required', false)
            ->assertSee('Almacén de destino');

        $this->patch($toggle)
            ->assertSessionHasErrors('destination_warehouse_id');
        $this->assertTrue($source->fresh()->active);
        $this->assertSame($source->id, $tool->fresh()->warehouse_id);

        $this->patch($toggle, ['destination_warehouse_id' => $destination->id])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Almacén deshabilitado. Ya no aparecerá al registrar nuevos datos. Los activos se trasladaron a Almacén de destino.');

        $this->assertFalse($source->fresh()->active);
        $this->assertSame($destination->id, $tool->fresh()->warehouse_id);
    }

    public function test_loan_list_uses_compact_status_selector_instead_of_export_link(): void
    {
        $user = $this->user('administrador');
        $this->actingAs($user);
        $tool = Tool::create([
            'code' => 'LOAN-TABLE-001',
            'name' => 'Taladro de prueba',
            'unit' => 'unidad',
        ]);
        ToolLoan::create([
            'tool_id' => $tool->id,
            'borrower_name' => 'Persona de prueba',
            'borrower_id_number' => 'V-123',
            'department' => 'Operaciones',
            'quantity' => 1,
            'issued_at' => now(),
            'issued_by' => $user->id,
        ]);

        $this->get(route('inventory.loans.index'))
            ->assertOk()
            ->assertSee('class="record-table loan-table"', false)
            ->assertSee('title="Registrar devolución"', false)
            ->assertSee('Taladro de prueba')
            ->assertSee('class="inventory-loan-filter" name="ver"', false)
            ->assertSee('value="todos"', false)
            ->assertSee('value="activos" selected', false)
            ->assertSee('value="historial"', false)
            ->assertSee('Todos')
            ->assertSee('En préstamo')
            ->assertSee('Recibidos')
            ->assertDontSee('>Exportar</a>', false);
    }

    public function test_personnel_module_routes_and_tables_are_removed(): void
    {
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('inventory.personnel.index'));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('personnel'));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('personnel_absences'));

        $this->actingAs($this->user('director'))
            ->get(route('inventory.dashboard'))
            ->assertOk()
            ->assertDontSee('Personal');
    }

    public function test_director_cannot_manage_other_catalogs(): void
    {
        $this->actingAs($this->user('director'));

        $this->post(route('inventory.catalogs.store', ['type' => 'category']), [
            'name' => 'Categoría restringida',
        ])->assertForbidden();
    }

    public function test_export_links_skip_the_navigation_skeleton(): void
    {
        $this->actingAs($this->user('administrador'));

        $this->get(route('inventory.reports.index'))
            ->assertOk()
            ->assertSee('aria-label="Exportar Inventario en PDF"', false)
            ->assertSee('aria-label="Exportar Inventario en CSV"', false)
            ->assertSee('aria-label="Exportar General (todo) en PDF"', false)
            ->assertSee('aria-label="Exportar General (todo) en CSV"', false);

        $this->get(route('inventory.loans.index'))
            ->assertOk()
            ->assertDontSee('data-no-skeleton', false);
    }

    public function test_inventory_list_shows_photos_or_type_icons_for_director_and_assistant(): void
    {
        Tool::create([
            'code' => 'TEST-IMG',
            'name' => 'Taladro con imagen',
            'asset_type' => 'herramienta',
            'unit' => 'unidad',
            'status' => 'Disponible',
            'quantity' => 1,
            'photo_path' => 'tools/test.webp',
        ]);
        Tool::create([
            'code' => 'TEST-FALLBACK',
            'name' => 'Material sin imagen',
            'asset_type' => 'material',
            'unit' => 'bolsa',
            'status' => 'Disponible',
            'quantity' => 1,
            'photo_path' => null,
        ]);

        foreach (['director', 'asistente'] as $role) {
            $this->actingAs($this->user($role));
            $response = $this->get(route('inventory.tools.index'));

            $response->assertOk()
                ->assertSee('data-inventory-photo', false)
                ->assertSee('Taladro con imagen')
                ->assertSee('data-inventory-fallback', false)
                ->assertSee('Material sin imagen');
            auth()->logout();
        }
    }

    public function test_tool_form_accepts_names_created_from_database_only(): void
    {
        $this->actingAs($this->user('administrador'));

        $this->get(route('inventory.tools.create'))
            ->assertOk()
            ->assertSee('name="name"', false)
            ->assertSee('name="unit"', false)
            ->assertDontSee('asset_name_choice', false);

        $this->post(route('inventory.tools.store'), [
            'code' => 'CUSTOM-001',
            'name' => 'Material personalizado',
            'asset_type' => 'material',
            'unit' => 'contenedor',
            'warehouse_id' => null,
            'status' => 'Disponible',
            'condition' => 'Buen estado',
            'quantity' => 7,
            'minimum_stock' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tools', [
            'code' => 'CUSTOM-001',
            'name' => 'Material personalizado',
            'unit' => 'contenedor',
        ]);
    }

    public function test_inventory_accepts_a_photo_over_five_mb_without_gd(): void
    {
        $this->actingAs($this->user('asistente'));

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=').str_repeat("\0", 6 * 1024 * 1024);
        $photo = UploadedFile::fake()->createWithContent('taladro.png', $png);

        $response = $this->post(route('inventory.tools.store'), [
            'code' => 'TEST-PHOTO',
            'name' => 'Taladro fotografiado',
            'asset_type' => 'herramienta',
            'category_id' => null,
            'unit' => 'unidad',
            'warehouse_id' => null,
            'status' => 'Disponible',
            'condition' => 'Buen estado',
            'quantity' => 1,
            'minimum_stock' => 0,
            'photo' => $photo,
        ]);

        $response->assertSessionHasNoErrors();
        $tool = Tool::where('code', 'TEST-PHOTO')->firstOrFail();
        $this->assertNotNull($tool->photo_path);
        $this->assertTrue(Storage::disk('private')->exists($tool->photo_path));
        $this->get(route('inventory.tools.photo', $tool))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        Storage::disk('private')->delete($tool->photo_path);
    }

    public function test_loan_and_return_flow_updates_stock_and_sends_damaged_tools_to_maintenance(): void
    {
        $this->actingAs($this->user('asistente'));
        $tool = Tool::create(['code' => 'AF-0001', 'name' => 'Taladro', 'status' => 'Disponible', 'quantity' => 3]);

        $this->post(route('inventory.loans.store'), [
            'tool_id' => $tool->id, 'borrower_name' => 'Luis Mora', 'borrower_id_number' => 'V-1',
            'department' => 'Obras Públicas', 'quantity' => 2,
        ])->assertSessionHasNoErrors();
        $this->assertSame(1, $tool->fresh()->quantity);

        // Se puede prestar otra unidad aunque haya un préstamo abierto de la misma herramienta
        $this->post(route('inventory.loans.store'), [
            'tool_id' => $tool->id, 'borrower_name' => 'Ana Rojas', 'borrower_id_number' => 'V-2',
            'department' => 'Servicios Generales', 'quantity' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertSame(0, $tool->fresh()->quantity);

        $loan = ToolLoan::first();
        $this->post(route('inventory.loans.return', $loan), ['return_condition' => 'Requiere reparación'])->assertSessionHasNoErrors();

        $fresh = $tool->fresh();
        $this->assertSame(2, $fresh->quantity);
        $this->assertSame('En mantenimiento', $fresh->status);
    }

    public function test_loan_cannot_reduce_stock_below_zero(): void
    {
        $this->actingAs($this->user('asistente'));
        $tool = Tool::create(['code' => 'AF-0001', 'name' => 'Taladro', 'status' => 'Disponible', 'quantity' => 1]);

        $this->post(route('inventory.loans.store'), [
            'tool_id' => $tool->id,
            'borrower_name' => 'Luis Mora',
            'borrower_id_number' => 'V-1',
            'department' => 'Obras Públicas',
            'quantity' => 2,
        ])->assertSessionHasErrors('quantity');

        $this->assertSame(1, $tool->fresh()->quantity);
        $this->assertDatabaseCount('tool_loans', 0);
    }

    public function test_maintenance_finalization_shows_a_spanish_error_for_a_non_future_review_date(): void
    {
        $this->actingAs($this->user('asistente'));
        $tool = Tool::create(['code' => 'AF-0002', 'name' => 'Taladro', 'status' => 'En mantenimiento', 'quantity' => 1]);

        $this->post(route('inventory.maintenance.store', $tool), [
            'description' => 'Reparación realizada',
            'next_maintenance' => now()->toDateString(),
        ])->assertSessionHasErrors([
            'next_maintenance' => 'La próxima revisión debe ser posterior a hoy.',
        ]);

        $this->assertSame('En mantenimiento', $tool->fresh()->status);
    }

    public function test_maintenance_can_be_finalized_without_cost_or_department(): void
    {
        $this->actingAs($this->user('asistente'));
        $tool = Tool::create(['code' => 'AF-0003', 'name' => 'Taladro', 'status' => 'En mantenimiento', 'quantity' => 1]);

        $this->post(route('inventory.maintenance.store', $tool), [
            'description' => 'Reparación realizada',
        ])->assertSessionHasNoErrors()
            ->assertRedirect(route('inventory.tools.show', $tool));

        $this->assertSame('Disponible', $tool->fresh()->status);
        $this->assertDatabaseHas('maintenance_records', [
            'tool_id' => $tool->id,
            'department' => null,
            'cost' => 0,
            'description' => 'Reparación realizada',
        ]);
    }

    public function test_tool_search_works_on_sqlite(): void
    {
        $this->actingAs($this->user('asistente'));
        Tool::create(['code' => 'AF-0001', 'name' => 'Motosierra Stihl', 'status' => 'Disponible', 'quantity' => 1]);

        $this->get(route('inventory.tools.index', ['q' => 'motosierra']))->assertOk()->assertSee('Motosierra Stihl');
    }

    public function test_stock_count_items_are_paginated_in_groups_of_twenty_and_saving_a_page_keeps_other_pages(): void
    {
        $user = $this->user('asistente');
        $warehouse = Warehouse::create(['name' => 'Almacén de prueba']);
        $count = StockCount::create(['warehouse_id' => $warehouse->id, 'started_by' => $user->id]);
        $lastItemId = null;

        for ($i = 1; $i <= 21; $i++) {
            $tool = Tool::create([
                'code' => sprintf('COUNT-%02d', $i),
                'name' => sprintf('Herramienta %02d', $i),
                'warehouse_id' => $warehouse->id,
                'quantity' => 1,
            ]);
            StockCountItem::create([
                'stock_count_id' => $count->id,
                'tool_id' => $tool->id,
                'expected_quantity' => 1,
                'counted_quantity' => $i === 21 ? 3 : null,
            ]);
            if ($i === 21) {
                $lastItemId = StockCountItem::where('stock_count_id', $count->id)->where('tool_id', $tool->id)->value('id');
            }
        }

        $this->actingAs($user);
        $this->get(route('inventory.counts.show', $count))
            ->assertOk()
            ->assertSee('count-columns', false)
            ->assertSee('Herramienta 01')
            ->assertSee('Herramienta 20')
            ->assertDontSee('Herramienta 21')
            ->assertSee('page=2');

        $firstItemId = StockCountItem::where('stock_count_id', $count->id)->orderBy('id')->value('id');
        $this->put(route('inventory.counts.update', $count), [
            'page' => 1,
            'action' => 'save',
            'counted' => [$firstItemId => 0],
        ])->assertRedirect(route('inventory.counts.show', $count));

        $this->assertSame(0, StockCountItem::findOrFail($firstItemId)->counted_quantity);

        $this->get(route('inventory.counts.show', ['count' => $count, 'page' => 2]))
            ->assertOk()
            ->assertSee('Herramienta 21')
            ->assertDontSee('Herramienta 20');

        $this->put(route('inventory.counts.update', $count), [
            'page' => 2,
            'action' => 'save',
            'counted' => [$lastItemId => 4],
        ])->assertRedirect(route('inventory.counts.show', ['count' => $count, 'page' => 2]));

        $this->assertSame(0, StockCountItem::findOrFail($firstItemId)->counted_quantity);
        $this->assertSame(4, StockCountItem::findOrFail($lastItemId)->counted_quantity);
    }

    public function test_stock_count_items_are_balanced_between_both_columns(): void
    {
        $user = $this->user('asistente');
        $warehouse = Warehouse::create(['name' => 'Almacén de prueba']);
        $count = StockCount::create(['warehouse_id' => $warehouse->id, 'started_by' => $user->id]);

        for ($i = 1; $i <= 3; $i++) {
            $tool = Tool::create([
                'code' => sprintf('COUNT-COL-%02d', $i),
                'name' => sprintf('Herramienta %02d', $i),
                'warehouse_id' => $warehouse->id,
                'quantity' => 1,
            ]);
            StockCountItem::create([
                'stock_count_id' => $count->id,
                'tool_id' => $tool->id,
                'expected_quantity' => 1,
            ]);
        }

        $response = $this->actingAs($user)->get(route('inventory.counts.show', $count))->assertOk();
        $document = new \DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $columns = (new \DOMXPath($document))->query(
            '//div[contains(concat(" ", normalize-space(@class), " "), " count-columns ")]/div[contains(concat(" ", normalize-space(@class), " "), " stack ")]'
        );

        $this->assertCount(2, $columns);
        $this->assertStringContainsString('Herramienta 01', $columns->item(0)->textContent);
        $this->assertStringContainsString('Herramienta 03', $columns->item(1)->textContent);
    }

    public function test_assistant_can_resolve_incidents(): void
    {
        $assistant = $this->user('asistente');
        $this->actingAs($assistant)->post(route('inventory.incidents.store'), ['type' => 'Robo', 'quantity' => 1, 'description' => 'Prueba'])->assertSessionHasNoErrors();
        $incident = \App\Models\ToolIncident::first();

        $this->get(route('inventory.incidents.index'))
            ->assertOk()
            ->assertSee('class="record-table incident-table"', false)
            ->assertSee('aria-label="Filtrar incidencias"', false)
            ->assertSee('Resolver');
        $this->post(route('inventory.incidents.resolve', $incident), ['resolution' => 'Revisado'])->assertSessionHasNoErrors();
        $this->assertSame('Resuelta', $incident->fresh()->status);
    }
}
