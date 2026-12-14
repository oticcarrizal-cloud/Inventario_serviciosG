<?php

namespace App\Http\Requests\Inventory;

use App\Models\Tool;

class StoreToolRequest extends ToolRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Tool::class) ?? false;
    }
}
