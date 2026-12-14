<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\ToolCategory;
use App\Models\ToolStatus;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;

/** Datos base del sistema. No crea usuarios ni contraseñas. */
class InventorySeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Materiales de Cuadrilla', 'Herramientas'] as $name) {
            ToolCategory::firstOrCreate(['name' => $name], ['active' => true]);
        }

        foreach ([['Almacén Central', 'Sede principal'], ['Taller Mecánico', 'Área de mantenimiento'], ['Servicios Públicos', 'Depósito operativo']] as [$name, $location]) {
            Warehouse::firstOrCreate(['name' => $name], ['location' => $location, 'active' => true]);
        }

        // Estados base del equipo (el administrador puede agregar más desde Configuración)
        foreach (ToolStatus::BASE as $name) {
            ToolStatus::firstOrCreate(['name' => $name], ['active' => true, 'is_system' => true]);
        }

        foreach ([
            'Obras Públicas',
            'Servicios Generales',
            'Servicios Públicos',
            'Mantenimiento Vial',
            'Ambiente y Parques',
            'Administración',
            'Atención al Ciudadano',
            'Catastro',
            'Protección Civil',
            'Seguridad Ciudadana',
        ] as $name) {
            Department::firstOrCreate(['name' => $name], ['active' => true]);
        }
    }
}
