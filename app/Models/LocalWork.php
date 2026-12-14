<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LocalWork extends Model
{
    protected $table = 'local_works';

    protected $fillable = [
        'work_name',
        'description',
        'status',
        'created_by',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }
}
