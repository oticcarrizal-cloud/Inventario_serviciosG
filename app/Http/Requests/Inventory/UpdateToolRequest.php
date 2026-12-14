<?php

namespace App\Http\Requests\Inventory;

use App\Models\Tool;

class UpdateToolRequest extends ToolRequest
{
    public function authorize(): bool
    {
        $tool = $this->route('tool');

        return $tool instanceof Tool && ($this->user()?->can('update', $tool) ?? false);
    }
}
