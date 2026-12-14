<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    protected $fillable = ['name', 'active'];

    protected $casts = ['active' => 'boolean'];

    public static function activeNames(): array
    {
        return static::where('active', true)->orderBy('name')->pluck('name')->all();
    }
}
