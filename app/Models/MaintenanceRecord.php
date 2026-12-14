<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceRecord extends Model
{
    protected $fillable = ['tool_id', 'department', 'cost', 'description', 'performed_at', 'registered_by'];

    protected $casts = ['performed_at' => 'date', 'cost' => 'decimal:2'];

    /** @return BelongsTo<Tool, $this> */
    public function tool(): BelongsTo
    {
        return $this->belongsTo(Tool::class);
    }
}
