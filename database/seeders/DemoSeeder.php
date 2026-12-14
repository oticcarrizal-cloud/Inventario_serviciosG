<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Budget;
use App\Models\Department;
use App\Models\MaintenanceRecord;
use App\Models\Tool;
use App\Models\ToolCategory;
use App\Models\ToolIncident;
use App\Models\ToolLoan;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

/**
 * Datos de demostración para probar la aplicación con los tres roles.
 *
 *   php artisan db:seed --class=DemoSeeder
 *
 * SOLO para desarrollo: crea cuentas con una clave conocida. No se ejecuta en producción.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('DemoSeeder no se ejecuta en producción.');

            return;
        }

        $this->call(InventorySeeder::class);

        $password = 'Carrizal#2026x';
        $admin = User::firstOrCreate(['username' => 'admin'], ['name' => 'Administrador', 'email' => 'admin@carrizal.test', 'password' => $password, 'role' => 'administrador', 'is_active' => true]);
        User::firstOrCreate(['username' => 'director'], ['name' => 'Director de Gestión', 'email' => 'director@carrizal.test', 'password' => $password, 'role' => 'director', 'is_active' => true]);
        $asistente = User::firstOrCreate(['username' => 'asistente'], ['name' => 'Asistente de Almacén', 'email' => 'asistente@carrizal.test', 'password' => $password, 'role' => 'asistente', 'is_active' => true]);

        if (Tool::count() > 0) {
            return; // ya hay datos
        }

        $cat = fn (string $n) => ToolCategory::where('name', $n)->value('id');
        $wh = fn (string $n) => Warehouse::where('name', $n)->value('id');

        $rows = [
            ['AF-0001', 'Motosierra Stihl MS 250', 'Jardinería', 'Almacén Central', 'Disponible', 3, 1, 850, 12],
            ['AF-0002', 'Taladro percutor Bosch', 'Eléctrica', 'Almacén Central', 'Disponible', 5, 2, 210, 90],
            ['AF-0003', 'Desmalezadora Husqvarna', 'Maquinaria', 'Taller Mecánico', 'En mantenimiento', 1, 0, 640, -5],
            ['AF-0004', 'Juego de llaves Stanley', 'Manual', 'Servicios Públicos', 'Disponible', 8, 4, 95, 200],
            ['AF-0005', 'Pulidora angular DeWalt', 'Eléctrica', 'Almacén Central', 'Disponible', 2, 2, 180, 25],
            ['AF-0006', 'Nivel láser Bosch', 'Medición', 'Almacén Central', 'Dada de baja', 0, 0, 320, 300],
            ['AF-0007', 'Compactadora de suelo', 'Maquinaria', 'Taller Mecánico', 'Disponible', 1, 0, 2400, 45],
            ['AF-0008', 'Soldadora inverter Lincoln', 'Eléctrica', 'Almacén Central', 'Disponible', 2, 1, 520, 7],
            ['AF-0009', 'Casco de seguridad', 'Seguridad', 'Servicios Públicos', 'Disponible', 20, 10, 18, null],
        ];

        $tools = [];
        foreach ($rows as [$code, $name, $category, $warehouse, $status, $qty, $min, $value, $maintenanceDays]) {
            $tools[$code] = Tool::create([
                'code' => $code, 'name' => $name, 'category_id' => $cat($category), 'warehouse_id' => $wh($warehouse),
                'status' => $status, 'condition' => $status === 'En mantenimiento' ? 'Requiere reparación' : 'Buen estado',
                'quantity' => $qty, 'minimum_stock' => $min, 'asset_value' => $value,
                'acquisition_date' => now()->subYears(2)->toDateString(),
                'next_maintenance' => $maintenanceDays === null ? null : now()->addDays($maintenanceDays)->toDateString(),
            ]);
        }

        // Préstamos: uno abierto reciente, uno abierto antiguo (sin devolver) y varios devueltos
        $loan = function (string $code, string $who, string $dep, int $qty, $issued, $returned = null, ?string $condition = null, ?string $notes = null) use ($tools, $asistente) {
            ToolLoan::create([
                'tool_id' => $tools[$code]->id, 'borrower_name' => $who, 'borrower_id_number' => 'V-'.random_int(10000000, 25000000),
                'department' => $dep, 'quantity' => $qty, 'issued_at' => $issued, 'returned_at' => $returned,
                'return_condition' => $condition, 'return_notes' => $notes, 'issued_by' => $asistente->id,
                'received_by' => $returned ? $asistente->id : null,
            ]);
        };
        $loan('AF-0004', 'Luis Mora', 'Servicios Públicos', 1, now()->subHours(3));
        $tools['AF-0004']->decrement('quantity', 1);
        $loan('AF-0002', 'Ana Rojas', 'Servicios Generales', 1, now()->subDays(12));
        $tools['AF-0002']->decrement('quantity', 1);
        $loan('AF-0001', 'Carlos Pérez', 'Obras Públicas', 1, now()->subDays(6), now()->subDays(5), 'Buen estado', 'Limpia, sin daños');
        $loan('AF-0005', 'José Medina', 'Mantenimiento Vial', 1, now()->subDays(10), now()->subDays(9), 'Buen estado');
        $loan('AF-0003', 'José Medina', 'Mantenimiento Vial', 1, now()->subDays(14), now()->subDays(12), 'Requiere reparación', 'Cadena de corte floja');
        $loan('AF-0007', 'Carlos Pérez', 'Obras Públicas', 1, now()->subDays(4), now()->subDays(3), 'Perdió piezas', 'Falta la tapa del tanque');

        foreach ([['AF-0003', 85, 'Mantenimiento Vial', 'Cambio de bujía y filtro', 40], ['AF-0005', 40, 'Servicios Generales', 'Reemplazo de carbones', 60], ['AF-0007', 120, 'Obras Públicas', 'Revisión de motor', 20]] as [$code, $cost, $dep, $text, $ago]) {
            MaintenanceRecord::create(['tool_id' => $tools[$code]->id, 'department' => $dep, 'cost' => $cost, 'description' => $text, 'performed_at' => now()->subDays($ago)->toDateString(), 'registered_by' => $asistente->id]);
        }

        ToolIncident::create(['tool_id' => $tools['AF-0003']->id, 'type' => 'Avería', 'quantity' => 1, 'description' => 'La desmalezadora no enciende después del último uso.', 'reported_by' => $asistente->id]);
        ToolIncident::create(['tool_id' => $tools['AF-0009']->id, 'type' => 'Faltante', 'quantity' => 3, 'description' => 'Faltan 3 cascos en el depósito de Servicios Públicos.', 'reported_by' => $asistente->id]);
        ToolIncident::create(['tool_id' => $tools['AF-0001']->id, 'type' => 'Pérdida', 'quantity' => 1, 'description' => 'Una motosierra no regresó de la obra del sector norte.', 'status' => 'Resuelta', 'resolution' => 'Se ajustó el inventario y se notificó a la dirección.', 'resolved_by' => $admin->id, 'resolved_at' => now()->subDays(8), 'reported_by' => $asistente->id]);

        foreach (['Obras Públicas' => 6000, 'Servicios Generales' => 3000, 'Servicios Públicos' => 4000, 'Mantenimiento Vial' => 3500, 'Ambiente y Parques' => 2000] as $name => $amount) {
            Budget::updateOrCreate(['department_id' => Department::where('name', $name)->value('id'), 'year' => (int) now()->year], ['amount' => $amount]);
        }

        AuditLog::create(['user_id' => $admin->id, 'action' => 'Datos de demostración', 'details' => 'Se cargó el inventario de ejemplo', 'created_at' => now()]);
    }
}
