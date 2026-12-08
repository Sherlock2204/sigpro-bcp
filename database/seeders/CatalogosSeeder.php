<?php

namespace Database\Seeders;

use App\Models\Agencia;
use App\Models\CategoriaProceso;
use App\Models\Producto;
use Illuminate\Database\Seeder;

class CatalogosSeeder extends Seeder
{
    public function run(): void
    {
        $agencias = [
            ['codigo' => 'AG-LIM-01', 'nombre' => 'Agencia Lima Centro', 'ciudad' => 'Lima'],
            ['codigo' => 'AG-LIM-02', 'nombre' => 'Agencia Miraflores', 'ciudad' => 'Lima'],
            ['codigo' => 'AG-LIM-03', 'nombre' => 'Agencia San Isidro', 'ciudad' => 'Lima'],
            ['codigo' => 'AG-HUA-01', 'nombre' => 'Agencia Huacho', 'ciudad' => 'Huacho'],
        ];

        foreach ($agencias as $agencia) {
            Agencia::updateOrCreate(['codigo' => $agencia['codigo']], $agencia);
        }

        $categorias = [
            ['nombre' => 'Estratégicos', 'descripcion' => 'Procesos de dirección corporativa y planificación estratégica'],
            ['nombre' => 'Operativos (Core)', 'descripcion' => 'Macroprocesos misionales de intermediación financiera del BCP'],
            ['nombre' => 'Soporte', 'descripcion' => 'Procesos habilitadores de TI, datos y gestión interna'],
            ['nombre' => 'Control y Cumplimiento', 'descripcion' => 'Procesos de prevención de fraude, auditoría y reporte regulatorio SBS'],
        ];

        foreach ($categorias as $categoria) {
            CategoriaProceso::updateOrCreate(['nombre' => $categoria['nombre']], $categoria);
        }

        $productos = [
            [
                'codigo' => 'PRESTAMO_PERSONAL',
                'nombre' => 'Préstamo Personal',
                'tasa_referencial_anual' => 18.50,
                'sla_horas' => 48,
                'monto_min' => 1000.00,
                'monto_max' => 80000.00,
                'plazo_max_meses' => 60,
                'documentos_requeridos' => ['DNI vigente', 'Boleta de pago (últimos 3 meses)', 'Recibo de servicios'],
                'activo' => true,
            ],
            [
                'codigo' => 'TARJETA_CREDITO',
                'nombre' => 'Tarjeta de Crédito',
                'tasa_referencial_anual' => 36.00,
                'sla_horas' => 24,
                'monto_min' => 800.00,
                'monto_max' => 30000.00,
                'plazo_max_meses' => 36,
                'documentos_requeridos' => ['DNI vigente', 'Sustento de ingresos'],
                'activo' => true,
            ],
            [
                'codigo' => 'CREDITO_VEHICULAR',
                'nombre' => 'Crédito Vehicular',
                'tasa_referencial_anual' => 12.90,
                'sla_horas' => 72,
                'monto_min' => 15000.00,
                'monto_max' => 250000.00,
                'plazo_max_meses' => 72,
                'documentos_requeridos' => ['DNI vigente', 'Boleta de pago (últimos 3 meses)', 'Proforma del vehículo', 'Recibo de servicios'],
                'activo' => true,
            ],
            [
                'codigo' => 'CAPITAL_PYME',
                'nombre' => 'Capital de Trabajo Pyme',
                'tasa_referencial_anual' => 16.20,
                'sla_horas' => 96,
                'monto_min' => 5000.00,
                'monto_max' => 300000.00,
                'plazo_max_meses' => 48,
                'documentos_requeridos' => ['RUC activo y habido', 'DNI del representante legal', 'Declaraciones PDT / SUNAT (últimos 3 meses)', 'Estado financiero básico'],
                'activo' => true,
            ],
        ];

        foreach ($productos as $producto) {
            Producto::updateOrCreate(['codigo' => $producto['codigo']], $producto);
        }
    }
}
