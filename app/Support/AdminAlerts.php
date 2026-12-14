<?php

namespace App\Support;

use App\Events\InventoryUpdated;
use Illuminate\Support\Facades\Log;
use Throwable;

class AdminAlerts
{
    public static function notify(string $title, string $body, string $url, ?int $exceptUserId = null): void
    {
        try {
            RoleNotifications::toRole('administrador', $title, $body, $url, $exceptUserId);
        } catch (Throwable $exception) {
            Log::critical('No se pudo guardar una notificación administrativa.', [
                'title' => $title,
                'exception' => $exception::class,
            ]);

            return;
        }

        try {
            broadcast(new InventoryUpdated);
        } catch (Throwable $exception) {
            Log::error('No se pudo transmitir una notificación administrativa en tiempo real.', [
                'title' => $title,
                'exception' => $exception::class,
            ]);
        }
    }
}
