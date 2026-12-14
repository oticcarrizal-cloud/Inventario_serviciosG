<?php

namespace App\Support;

use App\Models\Tool;
use Illuminate\Support\Facades\DB;

/** Registra la trazabilidad cuantitativa de cada movimiento de existencias. */
class InventoryMovement
{
    public static function record(
        Tool $tool,
        string $type,
        int $quantity,
        int $before,
        int $after,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $reason = null,
    ): void {
        DB::table('inventory_movements')->insert([
            'tool_id' => $tool->id,
            'movement_type' => $type,
            'quantity' => $quantity,
            'balance_before' => $before,
            'balance_after' => $after,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'reason' => $reason,
            'performed_by' => auth()->id(),
            'occurred_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($type === 'ingreso_stock') {
            $body = $tool->name.' ('.$tool->code.') · entrada de '.$quantity.' unidad(es); saldo: '.$before.' → '.$after.'.';
            RoleNotifications::toRole('asistente', 'Entrada de stock registrada', $body, route('inventory.tools.show', $tool));
        }

        $minimum = (int) $tool->minimum_stock;
        if ($minimum > 0 && $before > $minimum && $after <= $minimum) {
            $body = $tool->name.' ('.$tool->code.') llegó al mínimo de stock: '.$after.' unidad(es); mínimo configurado: '.$minimum.'.';
            $url = route('inventory.tools.show', $tool);
            RoleNotifications::toRole('asistente', 'Stock crítico: nivel mínimo alcanzado', $body, $url);
            RoleNotifications::toRole('director', 'Stock crítico: nivel mínimo alcanzado', $body, $url, auth()->id());
            RoleNotifications::toRole('administrador', 'Stock crítico: nivel mínimo alcanzado', $body, $url, auth()->id());
        }
    }
}
