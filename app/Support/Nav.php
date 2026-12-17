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
        'dashboard' => ['Inicio', 'home', 'inventory.dashboard', 'inventory.dashboard', 'inventory.access', 'Operación'],
        'tools' => ['Inventario', 'box', 'inventory.tools.index', 'inventory.tools.*', 'tools.manage', 'Operación'],
        'loans' => ['Préstamos', 'swap', 'inventory.loans.index', 'inventory.loans.*', 'loans.manage', 'Operación'],
        'incidents' => ['Incidencias', 'alert', 'inventory.incidents.index', 'inventory.incidents.*', 'incidents.manage', 'Operación'],
        'attentions' => ['Atenciones externas', 'map-pin', 'inventory.attentions.index', 'inventory.attentions.*', 'attentions.manage', 'Operación'],
        'reports' => ['Reportes', 'chart', 'inventory.reports.index', 'inventory.reports.*', 'reports.view', 'Gestión'],
        'assistants' => ['Registrar asistente', 'user', 'inventory.assistants.create', 'inventory.assistants.*', 'users.create_assistant', 'Gestión'],
        'users' => ['Usuarios', 'users', 'inventory.admin.users', 'inventory.admin.users*', 'users.manage', 'Administración'],
        'roles' => ['Roles y permisos', 'shield', 'inventory.admin.roles', 'inventory.admin.roles', 'roles.manage', 'Administración'],
        'notifications' => ['Notificaciones', 'bell', 'inventory.notifications.index', 'inventory.notifications.*', 'notifications.manage', 'Sistema'],
        'profile' => ['Mi perfil', 'user', 'inventory.profile.edit', 'inventory.profile.*', 'profile.manage', 'Sistema'],
        'support' => ['Soporte técnico', 'life-buoy', 'inventory.support', 'inventory.support*', 'support.view', 'Sistema'],
        'audit' => ['Auditoría', 'shield', 'inventory.admin.audit', 'inventory.admin.audit', 'audit.view', 'Administración'],
        'backups' => ['Respaldos', 'db', 'inventory.backups.index', 'inventory.backups.*', 'backups.manage', 'Administración'],
    ];

    private const BAR_PRIORITY = [
        'dashboard', 'tools', 'users', 'loans', 'reports', 'attentions', 'incidents', 'notifications',
    ];

    public static function for(User $user): array
    {
        $badges = self::badges($user);
        $items = [];

        foreach (self::ITEMS as $key => [$label, $icon, $route, $pattern, $permission, $group]) {
            if (! $user->hasPermission($permission)) {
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

        $barKeys = array_slice(array_values(array_filter(
            self::BAR_PRIORITY,
            fn ($key) => isset($items[$key])
        )), 0, 4);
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

        if ($user->hasPermission('dashboard.admin')) {
            $badges['incidents'] = ToolIncident::where('status', 'Pendiente')->count();
        }

        return $badges;
    }
}
