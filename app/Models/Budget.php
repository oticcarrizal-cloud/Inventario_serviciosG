<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Budget extends Model
{
    protected $fillable = ['department_id', 'year', 'amount'];

    protected $casts = ['amount' => 'decimal:2'];

    /** @return BelongsTo<Department, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /** Resumen anual por departamento: monto asignado, mantenimiento comprometido y saldo disponible. */
    public static function summary(int $year): array
    {
        $assigned = static::where('year', $year)->pluck('amount', 'department_id');
        $maintenance = MaintenanceRecord::whereYear('performed_at', $year)->get(['department', 'cost']);

        $rows = [];
        foreach (Department::where('active', true)->orderBy('name')->get() as $dep) {
            $amount = (float) ($assigned[$dep->id] ?? 0);
            $committed = 0.0;
            foreach ($maintenance->where('department', $dep->name) as $m) {
                $committed += (float) $m->cost;
            }

            $rows[] = [
                'id' => $dep->id,
                'department' => $dep->name,
                'amount' => $amount,
                'committed' => $committed,
                'available' => $amount - $committed,
            ];
        }

        return $rows;
    }
}
