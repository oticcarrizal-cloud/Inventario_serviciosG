<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ToolLoan extends Model
{
    protected $fillable = [
        'tool_id', 'borrower_name', 'borrower_id_number', 'department', 'quantity', 'issued_at',
        'returned_at', 'return_condition', 'return_notes', 'issued_by', 'received_by',
    ];

    protected $casts = ['issued_at' => 'datetime', 'returned_at' => 'datetime'];

    /** @return BelongsTo<Tool, $this> */
    public function tool(): BelongsTo
    {
        return $this->belongsTo(Tool::class);
    }

    /** @return BelongsTo<User, $this> */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    /** @return BelongsTo<User, $this> */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
