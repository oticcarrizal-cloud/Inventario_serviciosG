<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Despacha avisos internos por rol sin mezclar las bandejas de cada perfil.
 * En PostgreSQL la inserción entre usuarios se habilita solo durante esta transacción.
 */
class RoleNotifications
{
    public static function toRole(string $role, string $title, string $body, string $url, ?int $exceptUserId = null): void
    {
        DB::transaction(function () use ($role, $title, $body, $url, $exceptUserId) {
            if (DB::getDriverName() === 'pgsql') {
                DB::selectOne("select set_config('app.allow_notification_dispatch', '1', true)");
            }

            $users = DB::table('users')
                ->where('role', $role)
                ->where('is_active', true)
                ->when($exceptUserId, fn ($query) => $query->where('id', '<>', $exceptUserId))
                ->pluck('id');

            $now = now();
            foreach ($users as $userId) {
                DB::table('user_notifications')->insert([
                    'user_id' => $userId,
                    'title' => $title,
                    'body' => $body,
                    'url' => $url,
                    'read_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        });
    }

    public static function toUser(int $userId, string $title, string $body, string $url): void
    {
        DB::transaction(function () use ($userId, $title, $body, $url) {
            if (DB::getDriverName() === 'pgsql') {
                DB::selectOne("select set_config('app.allow_notification_dispatch', '1', true)");
            }
            DB::table('user_notifications')->insert([
                'user_id' => $userId,
                'title' => $title,
                'body' => $body,
                'url' => $url,
                'read_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    public static function operationalEvent(string $title, string $body, string $url): void
    {
        $creator = auth()->user();
        if (! $creator) {
            return;
        }

        self::toRole('asistente', $title, $body, $url);

        if ($creator->hasPermission('notifications.assistant_workflow')) {
            self::toRole('director', $title, $body, $url, $creator->id);
        }
    }
}
