<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesPermisosSeeder extends Seeder
{
    public const ROLES = [
        'Administrador',
        'Asesor de Agencia',
        'Analista de Riesgos',
        'Supervisor',
        'Auditor',
    ];

    public const PERMISOS = [
        'usuarios.gestionar',
        'procesos.ver',
        'procesos.gestionar',
        'productos.gestionar',
        'reglas.gestionar',
        'lineas_base.gestionar',
        'solicitudes.crear',
        'solicitudes.subsanar',
        'solicitudes.desembolsar',
        'solicitudes.ver_agencia',
        'solicitudes.ver_asignadas',
        'solicitudes.ver_todas',
        'solicitudes.reasignar',
        'actividades.gestionar_propias',
        'actividades.gestionar_todas',
        'aprobaciones.decidir',
        'aprobaciones.monto_alto',
        'historial.ver',
        'indicadores.ver',
        'indicadores.recalcular',
        'reportes.generar',
        'panel.antes_despues',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISOS as $permiso) {
            Permission::firstOrCreate(['name' => $permiso, 'guard_name' => 'web']);
        }

        $matriz = [
            'Administrador' => [
                'usuarios.gestionar',
                'procesos.ver',
                'procesos.gestionar',
                'productos.gestionar',
                'reglas.gestionar',
                'lineas_base.gestionar',
                'solicitudes.ver_todas',
                'historial.ver',
                'indicadores.ver',
                'indicadores.recalcular',
                'reportes.generar',
                'panel.antes_despues',
            ],
            'Asesor de Agencia' => [
                'procesos.ver',
                'solicitudes.crear',
                'solicitudes.subsanar',
                'solicitudes.desembolsar',
                'solicitudes.ver_agencia',
                'actividades.gestionar_propias',
                'historial.ver',
            ],
            'Analista de Riesgos' => [
                'procesos.ver',
                'solicitudes.ver_asignadas',
                'actividades.gestionar_propias',
                'aprobaciones.decidir',
                'historial.ver',
                'indicadores.ver',
                'reportes.generar',
            ],
            'Supervisor' => [
                'procesos.ver',
                'solicitudes.desembolsar',
                'solicitudes.ver_todas',
                'solicitudes.reasignar',
                'actividades.gestionar_propias',
                'actividades.gestionar_todas',
                'aprobaciones.decidir',
                'aprobaciones.monto_alto',
                'historial.ver',
                'indicadores.ver',
                'indicadores.recalcular',
                'reportes.generar',
                'panel.antes_despues',
            ],
            'Auditor' => [
                'procesos.ver',
                'solicitudes.ver_todas',
                'historial.ver',
                'indicadores.ver',
                'reportes.generar',
                'panel.antes_despues',
            ],
        ];

        foreach ($matriz as $rolNombre => $permisos) {
            $rol = Role::firstOrCreate(['name' => $rolNombre, 'guard_name' => 'web']);
            $rol->syncPermissions($permisos);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
