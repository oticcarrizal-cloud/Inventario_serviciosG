<?php

namespace App\Services\Inventory;

use App\Models\AuditLog;
use App\Models\Tool;
use App\Support\InventoryMovement;
use App\Support\RoleNotifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LocalWorkService
{
    public function create(array $data, int $userId): int
    {
        $id = DB::transaction(function () use ($data, $userId) {
            $id = DB::table('local_works')->insertGetId([
                'work_name' => $data['work'],
                'description' => $data['description'] ?? null,
                'status' => 'En curso',
                'created_by' => $userId,
                'started_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($data['items'] as $item) {
                $tool = Tool::lockForUpdate()->findOrFail($item['tool_id']);
                if ($tool->status !== 'Disponible' || ! in_array($tool->asset_type, ['herramienta', 'material'], true)) {
                    throw ValidationException::withMessages(['items' => $tool->name.' ya no está disponible para el trabajo.']);
                }
                if ($tool->quantity < $item['quantity']) {
                    throw ValidationException::withMessages(['items' => 'Existencia insuficiente para '.$tool->name.'.']);
                }

                $before = (int) $tool->quantity;
                $tool->decrement('quantity', $item['quantity']);
                $tool->refresh();
                InventoryMovement::record($tool, 'trabajo_local_salida', (int) $item['quantity'], $before, (int) $tool->quantity, 'local_work', $id, 'Salida para trabajo local');
                DB::table('local_work_items')->insert([
                    'local_work_id' => $id,
                    'tool_id' => $tool->id,
                    'quantity_taken' => $item['quantity'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $id;
        });

        AuditLog::record('Trabajo local creado', $data['work']);
        RoleNotifications::operationalEvent(
            'Nuevo trabajo local',
            $data['work'].' fue registrado y requiere seguimiento operativo.',
            route('inventory.local-works.show', $id)
        );

        return $id;
    }

    public function complete(int $id, array $data): void
    {
        DB::transaction(function () use ($id, $data) {
            $work = DB::table('local_works')->where('id', $id)->lockForUpdate()->first();
            if (! $work) {
                abort(404);
            }
            if ($work->status !== 'En curso') {
                throw ValidationException::withMessages(['returned' => 'Este trabajo ya fue culminado.']);
            }

            $items = DB::table('local_work_items')->where('local_work_id', $id)->get();
            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['returned' => 'El trabajo no tiene artículos registrados.']);
            }

            foreach ($items as $item) {
                if (! array_key_exists($item->id, $data['returned'])) {
                    throw ValidationException::withMessages(['returned' => 'Registra la cantidad de todos los artículos antes de culminar.']);
                }

                $quantity = (int) $data['returned'][$item->id];
                $tool = Tool::lockForUpdate()->findOrFail($item->tool_id);
                if ($tool->asset_type === 'material' && $quantity > $item->quantity_taken) {
                    throw ValidationException::withMessages(['returned' => 'La cantidad restante de '.$tool->name.' no puede superar lo entregado ('.$item->quantity_taken.').']);
                }
                if ($tool->asset_type !== 'material' && $quantity !== $item->quantity_taken) {
                    throw ValidationException::withMessages(['returned' => 'La cantidad recibida de '.$tool->name.' debe coincidir con lo entregado ('.$item->quantity_taken.').']);
                }

                $before = (int) $tool->quantity;
                $tool->increment('quantity', $quantity);
                $tool->refresh();
                if ($quantity > 0) {
                    InventoryMovement::record($tool, 'trabajo_local_devolucion', $quantity, $before, (int) $tool->quantity, 'local_work', $id, 'Devolución de trabajo local');
                }
                DB::table('local_work_items')->where('id', $item->id)->update([
                    'quantity_returned' => $quantity,
                    'updated_at' => now(),
                ]);
            }

            DB::table('local_works')->where('id', $id)->update([
                'status' => 'Culminada',
                'completed_at' => now(),
                'updated_at' => now(),
            ]);
        });

        AuditLog::record('Trabajo local culminado', 'Trabajo #'.$id);
        RoleNotifications::operationalEvent(
            'Trabajo local culminado',
            'El trabajo #'.$id.' fue marcado como culminado.',
            route('inventory.local-works.show', $id)
        );
    }
}
