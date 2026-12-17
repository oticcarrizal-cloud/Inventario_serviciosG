<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'surname',
        'username',
        'email',
        'password',
        'role',
        'is_active',
        'locale',
        'timezone',
        'theme',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Role, $this> */
    public function assignedRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role', 'slug');
    }

    public function hasPermission(string ...$permissions): bool
    {
        if ($permissions === []) {
            return false;
        }

        $this->loadMissing('assignedRole.permissions');

        return $this->assignedRole?->permissions
            ->contains(fn (Permission $permission) => in_array($permission->slug, $permissions, true)) ?? false;
    }

    public function roleLabel(): string
    {
        $role = $this->getRelationValue('assignedRole');

        return $role instanceof Role ? $role->name : 'Acceso restringido';
    }

    public function initial(): string
    {
        return mb_strtoupper(mb_substr($this->name, 0, 1));
    }
}
