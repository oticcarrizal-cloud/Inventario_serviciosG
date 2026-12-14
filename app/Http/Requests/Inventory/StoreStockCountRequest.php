<?php

namespace App\Http\Requests\Inventory;

use App\Models\StockCount;
use Illuminate\Foundation\Http\FormRequest;

class StoreStockCountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', StockCount::class) ?? false;
    }

    public function rules(): array
    {
        return ['warehouse_id' => 'required|exists:warehouses,id'];
    }
}
