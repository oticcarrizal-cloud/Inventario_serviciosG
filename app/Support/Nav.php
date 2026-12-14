<?php

namespace App\Support;

use App\Models\ToolIncident;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Menú de la aplicación según el rol.
 * - "bar": las 4 pestañas fijas de la barra inferior en el celular (la quinta es "Más").
 * - "groups": el menú lateral completo en escritorio y la pantalla "Más" en el celular.
 */
class Nav
{
    private const ITEMS = [
        'dashboard' => ['Inicio', 'home', 'inventory.dashboard', 'inventory.dashboard', ['administrador', 'director', 'asistente'], 'Operación'],
        'tools' => ['Inventario', 'box', 'inventory.tools.index', 'inventory.tools.*', ['administrador', 'director', 'asistente'], 'Operación'],
        'loans' => ['Préstamos', 'swap', 'inventory.loans.index', 'inventory.loans.*', ['administrador', 'director', 'asistente'], 'Operación'],
        'incidents' => ['Incidencias', 'alert', 'inventory.incidents.index', 'inventory.incidents.*', ['administrador', 'director', 'asistente'], 'Operación'],
        'attentions' => ['Atenciones externas', 'map-pin', 'inventory.attentions.index', 'inventory.attentions.*', ['administrador', 'director', 'asistente'], 'Operación'],
        'reports' => ['Reportes', 'chart', 'inventory.reports.index', 'inventory.reports.*', ['administrador', 'director'], 'Gestión'],
        'assistants' => ['Registrar asistente', 'user', 'inventory.assistants.create', 'inventory.assistants.*', ['director'], 'Gestión'],
        'users' => ['Usuarios', 'users', 'inventory.admin.users', 'inventory.admin.users*', ['administrador'], 'Sistema'],
        'notifications' => ['Notificaciones', 'bell', 'inventory.notifications.index', 'inventory.notifications.*', ['administrador', 'director', 'asistente'], 'Sistema'],
        'profile' => ['Mi perfil', 'user', 'inventory.profile.edit', 'inventory.profile.*', ['administrador', 'director', 'asistente'], 'Sistema'],
        'support' => ['Soporte técnico', 'life-buoy', 'inventory.support', 'inventory.support*', ['administrador', 'director', 'asistente'], 'Sistema'],
        'audit' => ['Auditoría', 'shield', 'inventory.admin.audit', 'inventory.admin.audit', ['administrador'], 'Sistema'],
        'backups' => ['Respaldos', 'db', 'inventory.backups.index', 'inventory.backups.*', ['administrador'], 'Sistema'],
    ];

    private const BAR = [
        'administrador' => ['dashboard', 'tools', 'users', 'attentions'],
        'director' => ['dashboard', 'tools', 'reports', 'attentions'],
        'asistente' => ['dashboard', 'tools', 'loans', 'attentions'],
    ];

    public static function for(User $user): array
    {
        $badges = self::badges($user);
        $items = [];

        foreach (self::ITEMS as $key => [$label, $icon, $route, $pattern, $roles, $group]) {
            if (! in_array($user->role, $roles, true)) {
                continue;
            }
            $items[$key] = [
                'key' => $key,
                'label' => $label,
                'icon' => $icon,
                'route' => $route,
                'active' => request()->routeIs($pattern),
                'group' => $group,
                'badge' => $badges[$key] ?? 0,
            ];
        }

        $barKeys = self::BAR[$user->role] ?? ['dashboard'];
        $bar = array_values(array_filter(array_map(fn ($k) => $items[$k] ?? null, $barKeys)));
        $moreActive = false;
        foreach ($items as $key => $item) {
            if ($item['active'] && ! in_array($key, $barKeys, true)) {
                $moreActive = true;
            }
        }
        if (request()->routeIs('inventory.more')) {
            $moreActive = true;
        }

        $groups = [];
        foreach ($items as $item) {
            $groups[$item['group']][] = $item;
        }

        $current = collect($items)->firstWhere('active', true);

        return [
            'bar' => $bar,
            'groups' => $groups,
            'more_active' => $moreActive,
            'more_badge' => collect($items)->filter(fn ($i) => ! in_array($i['key'], $barKeys, true))->sum('badge'),
            'title' => $current['label'] ?? 'Inventario',
        ];
    }

    private static function badges(User $user): array
    {
        $badges = [];
        $badges['notifications'] = DB::table('user_notifications')
            ->where('user_id', $user->id)->whereNull('read_at')->count();

        if ($user->hasRole('administrador')) {
            $badges['incidents'] = ToolIncident::where('status', 'Pendiente')->count();
        }
        return $badges;
    }
}
