<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ToolStatus extends Model
{
    /** Estados base: el sistema depende de ellos y no se pueden deshabilitar. */
    public const BASE = ['Disponible', 'En mantenimiento', 'Dada de baja'];

    protected $fillable = ['name', 'active', 'is_system'];

    protected $casts = ['active' => 'boolean', 'is_system' => 'boolean'];

    /** Nombres de los estados activos (si la tabla está vacía, usa los base). */
    public static function activeNames(): array
    {
        $names = static::where('active', true)->orderBy('id')->pluck('name')->all();

        return $names ?: self::BASE;
    }
}
