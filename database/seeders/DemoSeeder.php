<?php

namespace Database\Seeders;

use App\Enums\Canal;
use App\Enums\DecisionAprobacion;
use App\Enums\EstadoSolicitud;
use App\Enums\TipoDocumento;
use App\Http\Requests\DecidirAprobacionRequest;
use App\Jobs\CalcularIndicadoresJob;
use App\Models\Agencia;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Solicitud;
use App\Models\User;
use App\Services\AprobacionService;
use App\Services\SolicitudService;
use Carbon\CarbonInterface;
use Faker\Factory as Faker;
use Faker\Generator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public const SEMILLA = 2026;

    public const TOTAL_SOLICITUDES = 180;

    public function run(): void
    {
        $this->call([
            RolesPermisosSeeder::class,
            CatalogosSeeder::class,
            ProcesosSeeder::class,
            ReglasSeeder::class,
            LineasBaseSeeder::class,
        ]);

        mt_srand(self::SEMILLA);
        $faker = Faker::create('es_PE');
        $faker->seed(self::SEMILLA);

        $usuarios = $this->sembrarUsuarios();
        $clientes = $this->sembrarClientes($faker);

        if (Solicitud::count() >= 150) {
            CalcularIndicadoresJob::dispatchSync();

            return;
        }

        $productos = Producto::query()->activos()->get()->keyBy('codigo');
        $agencias = Agencia::query()->orderBy('id')->get();
        $asesores = $usuarios['asesores'];
        $supervisor = $usuarios['supervisor'];

        /** @var SolicitudService $solicitudService */
        $solicitudService = app(SolicitudService::class);
        /** @var AprobacionService $aprobacionService */
        $aprobacionService = app(AprobacionService::class);

        $ahoraReal = now()->copy();
        $motivosRechazo = DecidirAprobacionRequest::MOTIVOS_RECHAZO;

        // Generar 180 marcas de tiempo en los últimos 90 días (concentrando picos en días de campaña/quincena)
        $diasCampana30 = [29, 27, 24, 21, 18, 15, 12, 9, 6, 4];
        $fechasRegistro = [];
        for ($i = 0; $i < self::TOTAL_SOLICITUDES; $i++) {
            if ($i < 35) {
                $diasAtras = mt_rand(61, 89);
            } elseif ($i < 85) {
                $diasAtras = mt_rand(31, 60);
            } elseif ($i < 170) {
                $diasAtras = $diasCampana30[$i % count($diasCampana30)];
            } else {
                // Últimos 3 días: solicitudes activas/en curso
                $diasAtras = mt_rand(0, 3);
            }

            $hora = mt_rand(8, 17);
            $minuto = mt_rand(0, 59);
            $momento = $ahoraReal->copy()->subDays($diasAtras)->setTime($hora, $minuto, 0);

            if ($momento->greaterThan($ahoraReal->copy()->subMinutes(15))) {
                $momento = $ahoraReal->copy()->subHours(mt_rand(1, 5));
            }

            $fechasRegistro[] = $momento;
        }

        usort($fechasRegistro, fn ($a, $b): int => $a->timestamp <=> $b->timestamp);

        // Índices fijos de 4 solicitudes intencionalmente vencidas (registradas hace 4–6 días, sin decidir)
        $indicesVencidas = [164, 166, 168, 169];

        try {
            foreach ($fechasRegistro as $idx => $fechaReg) {
                $this->fijarReloj($fechaReg);

                /** @var Cliente $cliente */
                $cliente = $clientes[mt_rand(0, count($clientes) - 1)];

                // Distribución de canal: agencia 45 %, móvil 30 %, web 25 %
                $rCanal = mt_rand(1, 100);
                $canal = match (true) {
                    $rCanal <= 45 => Canal::Agencia,
                    $rCanal <= 75 => Canal::Movil,
                    default => Canal::Web,
                };

                // Distribución de monto: 48 % <= 5000 (candidatas a R04), 37 % 5001..20000, 15 % > 20000
                $rMonto = mt_rand(1, 100);
                if ($rMonto <= 48) {
                    $producto = $productos->get(mt_rand(0, 1) === 0 ? 'PRESTAMO_PERSONAL' : 'TARJETA_CREDITO');
                    $monto = (float) (mt_rand(12, 50) * 100); // S/ 1,200 .. S/ 5,000
                    $plazo = mt_rand(6, 24);
                } elseif ($rMonto <= 85) {
                    $producto = $productos->get(mt_rand(1, 100) <= 65 ? 'PRESTAMO_PERSONAL' : 'CAPITAL_PYME');
                    $monto = (float) (mt_rand(55, 200) * 100); // S/ 5,500 .. S/ 20,000
                    $plazo = mt_rand(12, 36);
                } else {
                    $producto = $productos->get(mt_rand(1, 100) <= 60 ? 'CREDITO_VEHICULAR' : 'CAPITAL_PYME');
                    $monto = (float) (mt_rand(210, 850) * 100); // S/ 21,000 .. S/ 85,000
                    $plazo = mt_rand(24, 48);
                }

                // ~18 % llegan con documentos incompletos
                $docsCompletos = mt_rand(1, 100) > 18;

                // Para las 4 vencidas forzadas, garantizar documentos completos y monto manual (> 5000)
                if (in_array($idx, $indicesVencidas, true)) {
                    $docsCompletos = true;
                    $producto = $productos->get('TARJETA_CREDITO'); // SLA 24h -> ya vencida
                    $monto = (float) (mt_rand(60, 150) * 100);
                    $plazo = 18;
                }

                /** @var User $asesor */
                $asesor = $asesores[mt_rand(0, count($asesores) - 1)];
                $actorRegistro = $canal === Canal::Agencia ? $asesor : null;
                $agenciaId = $canal === Canal::Agencia
                    ? ($asesor->agencia_id ?? $agencias->first()?->id)
                    : null;

                $solicitud = $solicitudService->registrar([
                    'cliente_id' => $cliente->id,
                    'producto_id' => $producto->id,
                    'canal' => $canal->value,
                    'agencia_id' => $agenciaId,
                    'monto' => $monto,
                    'plazo_meses' => $plazo,
                    'documentos_completos' => $docsCompletos,
                ], $actorRegistro);

                // Dejar 2 solicitudes muy recientes en estado Registrada
                if ($idx >= 178) {
                    continue;
                }

                // Evaluar con motor de reglas pocos minutos después
                $momentoMotor = $fechaReg->copy()->addMinutes(mt_rand(1, 8));
                if ($momentoMotor->greaterThan($ahoraReal)) {
                    continue;
                }

                $this->fijarReloj($momentoMotor);
                $solicitud = $solicitudService->procesarConMotor($solicitud, $actorRegistro);

                // Dejar las 4 vencidas en evaluación sin decidir para alertas de SLA
                if (in_array($idx, $indicesVencidas, true)) {
                    continue;
                }

                // Si quedó Observada (por R01): ~60 % subsanan en 6-18 h, ~40 % quedan sin subsanar (abandono ~7-8 %)
                if ($solicitud->estado === EstadoSolicitud::Observada) {
                    if (mt_rand(1, 100) <= 60) {
                        $momentoSub = $momentoMotor->copy()->addHours(mt_rand(6, 18));
                        if ($momentoSub->lessThanOrEqualTo($ahoraReal)) {
                            $this->fijarReloj($momentoSub);
                            $solicitud = $solicitudService->subsanar(
                                $solicitud,
                                $asesor,
                                'Se adjuntó la documentación faltante verificada en agencia.',
                                [],
                                true,
                            );
                            $momentoMotor = $momentoSub;
                        } else {
                            continue;
                        }
                    } else {
                        continue;
                    }
                }

                // Si está en EnEvaluacion o Subsanada -> decisión manual por analista asignado o supervisor
                if (in_array($solicitud->estado, [EstadoSolicitud::EnEvaluacion, EstadoSolicitud::Subsanada], true)) {
                    // Dejar algunas de los últimos 3 días pendientes en bandeja
                    if ($idx >= 172 && mt_rand(1, 100) <= 65) {
                        continue;
                    }

                    // ~90 % decididas dentro del SLA (en el mismo día/turno de evaluación), ~10 % fuera de plazo
                    $enPlazoSim = mt_rand(1, 100) <= 90;
                    if ($enPlazoSim) {
                        $horasRestantesDia = max(1, 20 - (int) $momentoMotor->hour);
                        $horasDemora = mt_rand(1, min(6, $horasRestantesDia));
                    } else {
                        $horasDemora = mt_rand((int) $producto->sla_horas + 4, (int) $producto->sla_horas + 24);
                    }

                    $momentoDecision = $momentoMotor->copy()->addHours($horasDemora);
                    if ($momentoDecision->greaterThan($ahoraReal)) {
                        continue;
                    }

                    $this->fijarReloj($momentoDecision);

                    $decisor = User::find($solicitud->analista_id) ?? $supervisor;
                    if (! $decisor->can('decidir', $solicitud)) {
                        $decisor = $supervisor;
                    }

                    // 75 % aprobadas, 25 % rechazadas
                    if (mt_rand(1, 100) <= 75) {
                        $solicitud = $aprobacionService->decidir(
                            $solicitud,
                            $decisor,
                            DecisionAprobacion::Aprobar,
                            'Evaluación técnica favorable: capacidad de pago y perfil de riesgo conformes.',
                        );
                    } else {
                        $motivo = $motivosRechazo[mt_rand(0, count($motivosRechazo) - 1)];
                        $solicitud = $aprobacionService->decidir(
                            $solicitud,
                            $decisor,
                            DecisionAprobacion::Rechazar,
                            "Solicitud rechazada tras análisis crediticio: {$motivo}.",
                            $motivo,
                        );
                    }
                }

                // Si quedó Aprobada -> ~85 % se desembolsan entre 2 y 18 horas después
                if ($solicitud->estado === EstadoSolicitud::Aprobada && mt_rand(1, 100) <= 85) {
                    $baseDesembolso = $solicitud->fecha_decision ?? $momentoMotor;
                    $momentoDesembolso = $baseDesembolso->copy()->addHours(mt_rand(2, 18));
                    if ($momentoDesembolso->lessThanOrEqualTo($ahoraReal)) {
                        $this->fijarReloj($momentoDesembolso);
                        $solicitudService->desembolsar(
                            $solicitud,
                            $asesor,
                            'Desembolso formalizado y abonado a cuenta de ahorros BCP.',
                        );
                    }
                }
            }
        } finally {
            Date::setTestNow();
            Carbon::setTestNow();
        }

        // Calcular snapshots iniciales de forma síncrona para que el panel tenga datos al arrancar
        CalcularIndicadoresJob::dispatchSync();
    }

    private function fijarReloj(CarbonInterface $momento): void
    {
        Date::setTestNow($momento);
        Carbon::setTestNow($momento);
    }

    /**
     * @return array{asesores: list<User>, analistas: list<User>, supervisor: User}
     */
    private function sembrarUsuarios(): array
    {
        $agencias = Agencia::query()->orderBy('id')->get()->keyBy('codigo');
        $passwordHash = Hash::make('password');

        $definiciones = [
            ['name' => 'Administrador TI', 'email' => 'admin@sigpro-bcp.test', 'rol' => 'Administrador', 'agencia' => 'AG-LIM-01', 'senior' => false],
            ['name' => 'Asesor Agencia Huacho', 'email' => 'asesor@sigpro-bcp.test', 'rol' => 'Asesor de Agencia', 'agencia' => 'AG-HUA-01', 'senior' => false],
            ['name' => 'Asesor Lima Centro', 'email' => 'asesor.lima@sigpro-bcp.test', 'rol' => 'Asesor de Agencia', 'agencia' => 'AG-LIM-01', 'senior' => false],
            ['name' => 'Asesor Miraflores', 'email' => 'asesor.miraflores@sigpro-bcp.test', 'rol' => 'Asesor de Agencia', 'agencia' => 'AG-LIM-02', 'senior' => false],
            ['name' => 'Asesor San Isidro', 'email' => 'asesor.sanisidro@sigpro-bcp.test', 'rol' => 'Asesor de Agencia', 'agencia' => 'AG-LIM-03', 'senior' => false],
            ['name' => 'Analista de Riesgos', 'email' => 'analista@sigpro-bcp.test', 'rol' => 'Analista de Riesgos', 'agencia' => 'AG-LIM-01', 'senior' => false],
            ['name' => 'Analista Riesgos Norte', 'email' => 'analista2@sigpro-bcp.test', 'rol' => 'Analista de Riesgos', 'agencia' => 'AG-HUA-01', 'senior' => false],
            ['name' => 'Analista Riesgos Banca', 'email' => 'analista3@sigpro-bcp.test', 'rol' => 'Analista de Riesgos', 'agencia' => 'AG-LIM-02', 'senior' => false],
            ['name' => 'Analista Senior de Riesgos', 'email' => 'senior@sigpro-bcp.test', 'rol' => 'Analista de Riesgos', 'agencia' => 'AG-LIM-03', 'senior' => true],
            ['name' => 'Supervisor de Créditos', 'email' => 'supervisor@sigpro-bcp.test', 'rol' => 'Supervisor', 'agencia' => 'AG-LIM-01', 'senior' => false],
            ['name' => 'Auditor SBS', 'email' => 'auditor@sigpro-bcp.test', 'rol' => 'Auditor', 'agencia' => null, 'senior' => false],
        ];

        $asesores = [];
        $analistas = [];
        $supervisor = null;

        foreach ($definiciones as $def) {
            $user = User::updateOrCreate(
                ['email' => $def['email']],
                [
                    'name' => $def['name'],
                    'password' => $passwordHash,
                    'agencia_id' => $def['agencia'] ? ($agencias[$def['agencia']]?->id) : null,
                    'activo' => true,
                    'email_verified_at' => now(),
                ],
            );

            $user->syncRoles([$def['rol']]);

            if ($def['senior']) {
                $user->givePermissionTo('aprobaciones.monto_alto');
            } else {
                $user->revokePermissionTo('aprobaciones.monto_alto');
            }

            if ($def['rol'] === 'Asesor de Agencia') {
                $asesores[] = $user;
            } elseif ($def['rol'] === 'Analista de Riesgos') {
                $analistas[] = $user;
            } elseif ($def['rol'] === 'Supervisor') {
                $supervisor = $user;
            }
        }

        return [
            'asesores' => $asesores,
            'analistas' => $analistas,
            'supervisor' => $supervisor,
        ];
    }

    /**
     * @return list<Cliente>
     */
    private function sembrarClientes(Generator $faker): array
    {
        if (Cliente::count() >= 120) {
            return Cliente::query()->limit(120)->get()->all();
        }

        $clientes = [];
        for ($i = 1; $i <= 120; $i++) {
            $esRuc = $i > 102; // 85 % DNI (102), 15 % RUC (18)
            $documento = $esRuc
                ? '20'.str_pad((string) (500000000 + $i * 7919), 9, '0', STR_PAD_LEFT)
                : str_pad((string) (40000000 + $i * 3187), 8, '0', STR_PAD_LEFT);

            // Aproximación normal centrada en ~730 (desviación ~75, rango 380..850)
            $u1 = max(0.0001, mt_rand(1, 9999) / 10000);
            $u2 = mt_rand(1, 9999) / 10000;
            $z = sqrt(-2 * log($u1)) * cos(2 * M_PI * $u2);
            $score = (int) max(380, min(850, round(730 + $z * 75)));

            $ingreso = $esRuc
                ? mt_rand(5500, 15000)
                : mt_rand(1500, 11000);

            $clientes[] = Cliente::updateOrCreate(
                ['documento' => $documento],
                [
                    'tipo_documento' => $esRuc ? TipoDocumento::Ruc : TipoDocumento::Dni,
                    'nombres' => $faker->name(),
                    'razon_social' => $esRuc ? $faker->company().' S.A.C.' : null,
                    'telefono' => '9'.str_pad((string) mt_rand(10000000, 99999999), 8, '0', STR_PAD_LEFT),
                    'email' => "cliente{$i}@correo-demo.pe",
                    'direccion' => $faker->streetAddress().', '.$faker->randomElement(['Lima', 'Huacho', 'Miraflores', 'San Isidro']),
                    'ingreso_mensual' => (string) $ingreso,
                    'score_crediticio' => $score,
                    'fecha_nacimiento' => $esRuc ? null : now()->subYears(mt_rand(23, 62))->subDays(mt_rand(1, 360))->toDateString(),
                ],
            );
        }

        return $clientes;
    }
}
