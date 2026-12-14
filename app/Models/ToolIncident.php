<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ToolIncident extends Model
{
    public const TYPES = ['Pérdida', 'Robo', 'Avería', 'Faltante', 'Otro'];

    /** Tipos que representan unidades faltantes del inventario. */
    public const LOSS_TYPES = ['Pérdida', 'Robo', 'Faltante'];

    protected $fillable = [
        'tool_id', 'type', 'description', 'quantity', 'status', 'reported_by', 'resolved_by', 'resolution', 'resolved_at',
    ];

    protected $casts = ['resolved_at' => 'datetime'];

    /** @return BelongsTo<Tool, $this> */
    public function tool(): BelongsTo
    {
        return $this->belongsTo(Tool::class);
    }

    /** @return BelongsTo<User, $this> */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    /** @return BelongsTo<User, $this> */
    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
