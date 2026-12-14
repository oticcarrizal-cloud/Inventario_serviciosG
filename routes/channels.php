<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('inventory.updates', function ($user) {
    return $user->is_active && $user->hasRole('administrador', 'director', 'asistente');
});
