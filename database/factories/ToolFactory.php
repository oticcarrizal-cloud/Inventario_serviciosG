<?php

namespace Database\Factories;

use App\Models\Tool;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tool>
 */
class ToolFactory extends Factory
{
    protected $model = Tool::class;

    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('??-#####'),
            'name' => fake()->words(2, true),
            'status' => 'Disponible',
            'condition' => 'Buen estado',
            'quantity' => 5,
            'minimum_stock' => 0,
            'asset_type' => 'herramienta',
            'unit' => 'unidad',
            'asset_value' => 0,
        ];
    }
}
