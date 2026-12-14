<?php

namespace App\Services\Inventory;

use App\Models\AuditLog;
use App\Models\StockCount;
use App\Models\StockCountItem;
use App\Models\Tool;
use App\Models\ToolIncident;
use App\Support\AdminAlerts;
use App\Support\InventoryMovement;
use App\Support\RoleNotifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockCountService
{
    public function start(int $warehouseId, int $userId): array
    {
        $open = StockCount::where('warehouse_id', $warehouseId)->where('status', 'En curso')->first();
        if ($open) {
            return ['count' => $open, 'created' => false];
        }

        $tools = Tool::where('warehouse_id', $warehouseId)->where('status', '!=', 'Dada de baja')->get();
        if ($tools->isEmpty()) {
            throw ValidationException::withMessages(['warehouse_id' => 'Este almacén no tiene herramientas registradas.']);
        }

        $count = DB::transaction(function () use ($warehouseId, $userId, $tools) {
            $count = StockCount::create(['warehouse_id' => $warehouseId, 'started_by' => $userId]);
            foreach ($tools as $tool) {
                StockCountItem::create([
                    'stock_count_id' => $count->id,
                    'tool_id' => $tool->id,
                    'expected_quantity' => $tool->quantity,
                ]);
            }
            AuditLog::record('Conteo físico iniciado', $count->warehouse->name.' · '.$tools->count().' ítems');

            return $count;
        });

        RoleNotifications::toRole(
            'asistente',
            'Conteo físico abierto',
            $count->warehouse->name.' · iniciado el '.$count->created_at->format('d/m/Y H:i').'. El conteo está en curso.',
            route('inventory.counts.show', $count)
        );

        return ['count' => $count, 'created' => true];
    }

    public function update(StockCount $count, array $data, bool $closing, int $userId): void
    {
        $summary = DB::transaction(function () use ($count, $data, $closing, $userId) {
            $items = $count->items()->with('tool')->get();
            $submittedCounts = $data['counted'] ?? [];

            foreach ($items as $item) {
                if (! array_key_exists($item->id, $submittedCounts)) {
                    continue;
                }

                $value = $submittedCounts[$item->id];
                $item->update(['counted_quantity' => ($value === null || $value === '') ? null : (int) $value]);
            }

            $items = $count->items()->with('tool')->get();
            if (! $closing) {
                $count->update(['notes' => $data['notes'] ?? null]);
                AuditLog::record('Conteo físico guardado', 'Conteo #'.$count->id);

                return null;
            }

            if ($count->items()->whereNull('counted_quantity')->exists()) {
                throw ValidationException::withMessages(['counted' => 'Registra la cantidad contada de todos los ítems antes de cerrar.']);
            }

            $missing = 0;
            $surplus = 0;
            $adjustedItems = 0;
            $adjustedUnits = 0;
            foreach ($items as $item) {
                $tool = Tool::lockForUpdate()->findOrFail($item->tool_id);
                $before = (int) $tool->quantity;
                $counted = (int) $item->counted_quantity;
                $diff = $counted - $item->expected_quantity;

                if ($before !== $counted) {
                    $adjustedItems++;
                    $adjustedUnits += abs($counted - $before);
                    $tool->update(['quantity' => $counted]);
                    InventoryMovement::record(
                        $tool,
                        'conteo_fisico_ajuste',
                        abs($counted - $before),
                        $before,
                        $counted,
                        'stock_count',
                        $count->id,
                        'Conciliación de conteo físico #'.$count->id
                    );
                }

                if ($diff < 0) {
                    $missing++;
                    ToolIncident::create([
                        'tool_id' => $item->tool_id,
                        'type' => 'Faltante',
                        'quantity' => abs($diff),
                        'description' => 'Detectado en el conteo físico #'.$count->id.': sistema '.$item->expected_quantity.', contado '.$counted.'.',
                        'reported_by' => $userId,
                    ]);
                } elseif ($diff > 0) {
                    $surplus++;
                }
            }

            $count->update([
                'status' => 'Cerrado',
                'closed_by' => $userId,
                'closed_at' => now(),
                'notes' => $data['notes'] ?? null,
            ]);
            AuditLog::record('Conteo físico cerrado', 'Conteo #'.$count->id.' · '.$missing.' con faltantes');

            return [
                'missing' => $missing,
                'surplus' => $surplus,
                'adjusted_items' => $adjustedItems,
                'adjusted_units' => $adjustedUnits,
            ];
        });

        if ($closing && $summary !== null) {
            $count->loadMissing('warehouse');
            $date = $count->closed_at->format('d/m/Y H:i');
            $warehouse = $count->warehouse->name;
            $discrepancies = $summary['missing'] + $summary['surplus'];
            if ($discrepancies === 0) {
                $title = 'Conteo físico completado';
                $body = $warehouse.' · '.$date.' · todas las cantidades cuadraron, sin diferencias.';
            } else {
                $title = 'Diferencias en conteo físico';
                $body = $warehouse.' · '.$date.' · '.$discrepancies.' ítem(s) con discrepancias: '
                    .$summary['missing'].' faltante(s) y '.$summary['surplus'].' sobrante(s). '
                    .'El cierre concilió las cantidades; revisa el detalle del conteo.';
            }
            $url = route('inventory.counts.show', $count);
            RoleNotifications::toRole('asistente', $title, $body, $url);
            RoleNotifications::toRole('director', $title, $body, $url, $userId);
            if ($summary['adjusted_items'] > 0) {
                $adminTitle = 'Ajuste de inventario por conteo físico';
                $adminBody = $body.' Se ajustaron '.$summary['adjusted_items'].' ítem(s), '
                    .$summary['adjusted_units'].' unidad(es) en total.';
            } else {
                $adminTitle = $title;
                $adminBody = $body;
            }
            AdminAlerts::notify($adminTitle, $adminBody, $url, $userId);
        }
    }
}
