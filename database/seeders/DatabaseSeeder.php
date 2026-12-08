<?php

namespace Database\Seeders;

use App\Models\Agencia;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesPermisosSeeder::class,
            CatalogosSeeder::class,
        ]);

        $limaCentro = Agencia::where('codigo', 'AG-LIM-01')->first();
        $huacho = Agencia::where('codigo', 'AG-HUA-01')->first();

        $usuariosBase = [
            [
                'name' => 'Administrador TI',
                'email' => 'admin@sigpro-bcp.test',
                'rol' => 'Administrador',
                'agencia_id' => $limaCentro?->id,
                'senior' => false,
            ],
            [
                'name' => 'Asesor Agencia Huacho',
                'email' => 'asesor@sigpro-bcp.test',
                'rol' => 'Asesor de Agencia',
                'agencia_id' => $huacho?->id,
                'senior' => false,
            ],
            [
                'name' => 'Analista de Riesgos',
                'email' => 'analista@sigpro-bcp.test',
                'rol' => 'Analista de Riesgos',
                'agencia_id' => $limaCentro?->id,
                'senior' => false,
            ],
            [
                'name' => 'Analista Senior de Riesgos',
                'email' => 'senior@sigpro-bcp.test',
                'rol' => 'Analista de Riesgos',
                'agencia_id' => $limaCentro?->id,
                'senior' => true,
            ],
            [
                'name' => 'Supervisor de Créditos',
                'email' => 'supervisor@sigpro-bcp.test',
                'rol' => 'Supervisor',
                'agencia_id' => $limaCentro?->id,
                'senior' => false,
            ],
            [
                'name' => 'Auditor SBS',
                'email' => 'auditor@sigpro-bcp.test',
                'rol' => 'Auditor',
                'agencia_id' => null,
                'senior' => false,
            ],
        ];

        foreach ($usuariosBase as $item) {
            $user = User::updateOrCreate(
                ['email' => $item['email']],
                [
                    'name' => $item['name'],
                    'password' => Hash::make('password'),
                    'agencia_id' => $item['agencia_id'],
                    'activo' => true,
                    'email_verified_at' => now(),
                ],
            );

            $user->syncRoles([$item['rol']]);

            if ($item['senior']) {
                $user->givePermissionTo('aprobaciones.monto_alto');
            } else {
                $user->revokePermissionTo('aprobaciones.monto_alto');
            }
        }

        $this->call([
            ProcesosSeeder::class,
            ReglasSeeder::class,
            LineasBaseSeeder::class,
        ]);
    }
}
