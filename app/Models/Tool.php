<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Tool extends Model
{
    use HasFactory;

    public const CONDITIONS = ['Buen estado', 'Requiere reparación', 'Perdió piezas', 'Dañada'];

    protected $fillable = [
        'code', 'name', 'category_id', 'warehouse_id', 'status', 'condition', 'serial_number',
        'description', 'quantity', 'minimum_stock', 'acquisition_date', 'next_maintenance',
        'asset_type', 'unit', 'specifications', 'photo_path', 'asset_value',
    ];

    protected $casts = [
        'acquisition_date' => 'date',
        'next_maintenance' => 'date',
        'specifications' => 'array',
        'asset_value' => 'decimal:2',
    ];

    /** @return BelongsTo<ToolCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ToolCategory::class, 'category_id');
    }

    /** @return BelongsTo<Warehouse, $this> */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    /** @return HasMany<ToolLoan, $this> */
    public function loans(): HasMany
    {
        return $this->hasMany(ToolLoan::class);
    }

    /** @return HasMany<ToolLoan, $this> */
    public function activeLoans(): HasMany
    {
        return $this->hasMany(ToolLoan::class)->whereNull('returned_at');
    }

    /** @return HasOne<ToolLoan, $this> */
    public function activeLoan(): HasOne
    {
        return $this->hasOne(ToolLoan::class)->whereNull('returned_at')->latestOfMany();
    }

    /** @return HasMany<MaintenanceRecord, $this> */
    public function maintenanceRecords(): HasMany
    {
        return $this->hasMany(MaintenanceRecord::class);
    }

    /** @return HasMany<ToolIncident, $this> */
    public function incidents(): HasMany
    {
        return $this->hasMany(ToolIncident::class);
    }

    public function isLowStock(): bool
    {
        return $this->minimum_stock > 0 && $this->quantity <= $this->minimum_stock;
    }

    /** Ícono según la categoría (nombre del ícono en components/icon). */
    public function getIconAttribute(): string
    {
        return $this->asset_type === 'material' ? 'package' : 'wrench';
    }

    public function getDisplayStatusAttribute(): string
    {
        return $this->status === 'Disponible' && (int) $this->quantity === 0
            ? 'Agotado'
            : $this->status;
    }

    /** Clase CSS del chip de estado. */
    public function getStatusClassAttribute(): string
    {
        return match ($this->display_status) {
            'Disponible' => 'ok',
            'Agotado' => 'warn',
            'En mantenimiento' => 'warn',
            'Dada de baja' => 'off',
            default => 'info',
        };
    }
}
