<?php

namespace App\Support;

class PermissionCatalog
{
    public static function permissions(): array
    {
        return [
            'inventory.access' => ['name' => 'Acceder al panel', 'category' => 'General'],
            'tools.manage' => ['name' => 'Consultar y editar inventario', 'category' => 'Operación'],
            'tools.retire' => ['name' => 'Dar de baja activos', 'category' => 'Operación'],
            'warehouses.view' => ['name' => 'Consultar almacenes', 'category' => 'Operación'],
            'warehouses.manage' => ['name' => 'Administrar almacenes', 'category' => 'Operación'],
            'loans.manage' => ['name' => 'Administrar préstamos', 'category' => 'Operación'],
            'incidents.manage' => ['name' => 'Administrar incidencias', 'category' => 'Operación'],
            'maintenance.view' => ['name' => 'Consultar mantenimientos', 'category' => 'Operación'],
            'maintenance.manage' => ['name' => 'Registrar mantenimientos', 'category' => 'Operación'],
            'stock.manage' => ['name' => 'Registrar ingresos de stock', 'category' => 'Operación'],
            'counts.manage' => ['name' => 'Administrar conteos físicos', 'category' => 'Operación'],
            'local_works.manage' => ['name' => 'Administrar trabajo local', 'category' => 'Operación'],
            'attentions.manage' => ['name' => 'Administrar atenciones externas', 'category' => 'Operación'],
            'reports.view' => ['name' => 'Consultar y exportar reportes', 'category' => 'Gestión'],
            'reports.full' => ['name' => 'Consultar reportes administrativos', 'category' => 'Gestión'],
            'users.create_assistant' => ['name' => 'Registrar asistentes', 'category' => 'Gestión'],
            'budgets.manage' => ['name' => 'Administrar presupuesto', 'category' => 'Gestión'],
            'catalogs.manage' => ['name' => 'Administrar catálogos del sistema', 'category' => 'Gestión'],
            'users.manage' => ['name' => 'Administrar usuarios', 'category' => 'Administración'],
            'roles.manage' => ['name' => 'Administrar roles y permisos', 'category' => 'Administración'],
            'audit.view' => ['name' => 'Consultar auditoría', 'category' => 'Administración'],
            'backups.manage' => ['name' => 'Administrar respaldos', 'category' => 'Administración'],
            'support.view' => ['name' => 'Consultar solicitudes de soporte', 'category' => 'Sistema'],
            'support.create' => ['name' => 'Crear solicitudes de soporte', 'category' => 'Sistema'],
            'support.manage' => ['name' => 'Atender solicitudes de soporte', 'category' => 'Sistema'],
            'notifications.manage' => ['name' => 'Consultar notificaciones', 'category' => 'Sistema'],
            'profile.manage' => ['name' => 'Administrar perfil propio', 'category' => 'Sistema'],
            'legal.view' => ['name' => 'Consultar información legal', 'category' => 'Sistema'],
            'dashboard.admin' => ['name' => 'Ver panel administrativo', 'category' => 'Panel'],
            'dashboard.director' => ['name' => 'Ver panel de dirección', 'category' => 'Panel'],
            'dashboard.assistant' => ['name' => 'Ver panel operativo', 'category' => 'Panel'],
            'notifications.assistant_workflow' => ['name' => 'Recibir avisos operativos', 'category' => 'Sistema'],
        ];
    }

    public static function roles(): array
    {
        return [
            'administrador' => [
                'name' => 'Administrador',
                'is_system' => true,
                'permissions' => [
                    'inventory.access', 'tools.manage', 'tools.retire', 'warehouses.view',
                    'warehouses.manage', 'loans.manage', 'incidents.manage', 'maintenance.view',
                    'maintenance.manage', 'stock.manage', 'counts.manage', 'local_works.manage',
                    'attentions.manage', 'reports.view', 'reports.full', 'budgets.manage',
                    'catalogs.manage', 'users.manage', 'roles.manage', 'audit.view',
                    'backups.manage', 'support.view', 'support.manage', 'notifications.manage',
                    'profile.manage', 'legal.view', 'dashboard.admin',
                ],
            ],
            'director' => [
                'name' => 'Director',
                'is_system' => true,
                'permissions' => [
                    'inventory.access', 'tools.manage', 'warehouses.view', 'warehouses.manage',
                    'loans.manage', 'incidents.manage', 'maintenance.view', 'local_works.manage',
                    'attentions.manage', 'reports.view', 'users.create_assistant', 'budgets.manage',
                    'support.view', 'support.create', 'notifications.manage', 'profile.manage',
                    'legal.view', 'dashboard.director',
                ],
            ],
            'asistente' => [
                'name' => 'Asistente',
                'is_system' => true,
                'permissions' => [
                    'inventory.access', 'tools.manage', 'warehouses.view', 'loans.manage',
                    'incidents.manage', 'maintenance.view', 'maintenance.manage', 'stock.manage',
                    'counts.manage', 'local_works.manage', 'attentions.manage', 'support.view',
                    'support.create', 'notifications.manage', 'profile.manage', 'legal.view',
                    'dashboard.assistant', 'notifications.assistant_workflow',
                ],
            ],
            'legacy-no-access' => [
                'name' => 'Acceso restringido',
                'is_system' => true,
                'permissions' => [],
            ],
        ];
    }
}
