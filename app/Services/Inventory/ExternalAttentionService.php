<?php

namespace App\Services\Inventory;

use App\Models\AuditLog;
use App\Models\Tool;
use App\Support\InventoryMovement;
use App\Support\RoleNotifications;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExternalAttentionService
{
    public function create(array $data, int $userId): int
    {
        $startedAt = now();
        $id = DB::transaction(function () use ($data, $userId, $startedAt) {
            $id = DB::table('external_attentions')->insertGetId([
                'location' => $data['location'],
                'description' => $data['description'] ?? null,
                'created_by' => $userId,
                'started_at' => $startedAt,
                'status' => 'En curso',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($data['items'] as $item) {
                $tool = Tool::lockForUpdate()->findOrFail($item['tool_id']);
                if ($tool->status !== 'Disponible' || ! in_array($tool->asset_type, ['herramienta', 'material'], true)) {
                    throw ValidationException::withMessages(['items' => $tool->name.' ya no está disponible para salida.']);
                }
                if ($tool->quantity < $item['quantity']) {
                    throw ValidationException::withMessages(['items' => 'Existencia insuficiente para '.$tool->name.'.']);
                }
                $before = (int) $tool->quantity;
                $tool->decrement('quantity', $item['quantity']);
                $tool->refresh();
                InventoryMovement::record($tool, 'atencion_externa_salida', (int) $item['quantity'], $before, (int) $tool->quantity, 'external_attention', $id, 'Salida para atención externa: '.$data['location']);
                DB::table('external_attention_items')->insert([
                    'external_attention_id' => $id,
                    'tool_id' => $tool->id,
                    'quantity_taken' => $item['quantity'],
                    'quantity_returned' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return $id;
        });

        AuditLog::record('Atención externa creada', $data['location']);
        RoleNotifications::operationalEvent(
            'Nueva atención externa',
            $data['location'].' · '.$startedAt->format('d/m/Y H:i').'.',
            route('inventory.attentions.show', $id)
        );

        return $id;
    }

    public function close(int $id, array $data): void
    {
        DB::transaction(function () use ($id, $data) {
            $attention = DB::table('external_attentions')->where('id', $id)->lockForUpdate()->first();
            if (! $attention) {
                abort(404);
            }
            if ($attention->status !== 'En curso') {
                throw ValidationException::withMessages(['returned' => 'Esta atención ya fue culminada.']);
            }

            $items = DB::table('external_attention_items')->where('external_attention_id', $id)->get();
            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['returned' => 'La atención no tiene artículos registrados.']);
            }

            foreach ($items as $item) {
                if (! array_key_exists($item->id, $data['returned'])) {
                    throw ValidationException::withMessages(['returned' => 'Registra la cantidad de todos los artículos antes de culminar.']);
                }

                $quantity = (int) $data['returned'][$item->id];
                $tool = Tool::lockForUpdate()->findOrFail($item->tool_id);
                if ($tool->asset_type === 'material' && $quantity > $item->quantity_taken) {
                    throw ValidationException::withMessages([
                        'returned' => 'La cantidad restante de '.$tool->name.' no puede superar lo que salió ('.$item->quantity_taken.').',
                    ]);
                }
                if ($tool->asset_type !== 'material' && $quantity !== $item->quantity_taken) {
                    throw ValidationException::withMessages([
                        'returned' => 'La cantidad recibida de '.$tool->name.' debe coincidir con lo que salió ('.$item->quantity_taken.').',
                    ]);
                }

                $before = (int) $tool->quantity;
                $tool->increment('quantity', $quantity);
                $tool->refresh();
                if ($quantity > 0) {
                    InventoryMovement::record($tool, 'atencion_externa_devolucion', $quantity, $before, (int) $tool->quantity, 'external_attention', $id, 'Devolución de atención externa');
                }
                DB::table('external_attention_items')->where('id', $item->id)->update([
                    'quantity_returned' => $quantity,
                    'updated_at' => now(),
                ]);
            }

            DB::table('external_attentions')->where('id', $id)->update([
                'status' => 'Culminada',
                'completed_at' => now(),
                'updated_at' => now(),
            ]);
        });

        AuditLog::record('Atención externa culminada', 'Atención #'.$id);
        $attention = DB::table('external_attentions')->where('id', $id)->firstOrFail();
        RoleNotifications::operationalEvent(
            'Atención externa culminada',
            $attention->location.' · culminada el '.Carbon::parse($attention->completed_at)->format('d/m/Y H:i').'.',
            route('inventory.attentions.show', $id)
        );
    }
}
