<?php

namespace Database\Seeders;

use App\Models\LineaBase;
use App\Models\User;
use Illuminate\Database\Seeder;

class LineasBaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@sigpro-bcp.test')->first();

        $lineas = [
            [
                'indicador' => 'tiempo_promedio_h',
                'nombre' => 'Tiempo promedio de evaluación',
                'valor' => 72.0000,
                'unidad' => 'h',
                'sentido' => 'menor_es_mejor',
                'es_supuesto' => true,
                'fuente' => 'Supuesto académico basado en el diagnóstico del Grupo 03 (proceso manual en agencia)',
                'actualizado_por' => $admin?->id,
            ],
            [
                'indicador' => 'pct_en_plazo',
                'nombre' => 'Solicitudes resueltas en plazo (SLA)',
                'valor' => 60.0000,
                'unidad' => '%',
                'sentido' => 'mayor_es_mejor',
                'es_supuesto' => true,
                'fuente' => 'Supuesto académico (situación AS-IS sin alertas de SLA)',
                'actualizado_por' => $admin?->id,
            ],
            [
                'indicador' => 'tasa_abandono',
                'nombre' => 'Tasa de abandono de solicitudes',
                'valor' => 25.0000,
                'unidad' => '%',
                'sentido' => 'menor_es_mejor',
                'es_supuesto' => true,
                'fuente' => 'Supuesto académico (fricción omnicanal y demoras por observaciones manuales)',
                'actualizado_por' => $admin?->id,
            ],
            [
                'indicador' => 'pct_aprob_auto',
                'nombre' => 'Aprobación automática (Motor BRMS)',
                'valor' => 0.0000,
                'unidad' => '%',
                'sentido' => 'mayor_es_mejor',
                'es_supuesto' => true,
                'fuente' => 'Proceso 100 % manual en la situación AS-IS',
                'actualizado_por' => $admin?->id,
            ],
            [
                'indicador' => 'productividad_analista_dia',
                'nombre' => 'Productividad por analista y día',
                'valor' => 6.0000,
                'unidad' => 'sol/día',
                'sentido' => 'mayor_es_mejor',
                'es_supuesto' => true,
                'fuente' => 'Supuesto académico (evaluación manual sin prefiltrado de reglas)',
                'actualizado_por' => $admin?->id,
            ],
        ];

        foreach ($lineas as $linea) {
            LineaBase::updateOrCreate(['indicador' => $linea['indicador']], $linea);
        }
    }
}
