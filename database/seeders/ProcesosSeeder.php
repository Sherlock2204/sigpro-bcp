<?php

namespace Database\Seeders;

use App\Models\CategoriaProceso;
use App\Models\PasoProceso;
use App\Models\Proceso;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProcesosSeeder extends Seeder
{
    public function run(): void
    {
        $operativos = CategoriaProceso::where('nombre', 'Operativos (Core)')->firstOrFail();
        $control = CategoriaProceso::where('nombre', 'Control y Cumplimiento')->firstOrFail();
        $responsable = User::where('email', 'supervisor@sigpro-bcp.test')->first()
            ?? User::where('email', 'admin@sigpro-bcp.test')->first();

        $macroprocesos = [
            [
                'codigo' => 'MP-01',
                'nombre' => 'Captación y Cuentas',
                'categoria_id' => $operativos->id,
                'dominio_togaf' => 'Negocio',
                'objetivo' => 'Gestionar el onboarding digital, apertura de cuentas de ahorro y mantenimiento de contratos de depósito.',
                'descripcion' => 'Macroproceso encargado de la vinculación comercial de personas naturales y empresas, emisión del expediente cliente 360° y administración de saldos contables.',
                'responsable_id' => $responsable?->id,
                'version' => '1.0',
                'estado' => 'vigente',
            ],
            [
                'codigo' => 'MP-02',
                'nombre' => 'Evaluación Crediticia y Desembolso',
                'categoria_id' => $operativos->id,
                'dominio_togaf' => 'Negocio',
                'objetivo' => 'Evaluar, aprobar y desembolsar solicitudes de crédito de forma omnicanal reduciendo tiempos de atención, abandono y retrasos regulatorios.',
                'descripcion' => 'Proceso focalizado de mejora organizacional del BCP: sustituye las evaluaciones manuales en agencia por un flujo único multicanal (agencia, web y app móvil), validación contra maestro único MDM y un motor de reglas configurable para aprobaciones automáticas de bajo riesgo.',
                'responsable_id' => $responsable?->id,
                'version' => '2.0',
                'estado' => 'vigente',
            ],
            [
                'codigo' => 'MP-03',
                'nombre' => 'Pagos y Liquidación',
                'categoria_id' => $operativos->id,
                'dominio_togaf' => 'Aplicaciones',
                'objetivo' => 'Procesar transferencias inmediatas, locales e interbancarias a través de la banca móvil, Yape y la pasarela CCE/BCRP.',
                'descripcion' => 'Ejecuta la autenticación con token digital, validación de fondos disponibles en el Core Bancario, liquidación interbancaria y emisión de comprobantes.',
                'responsable_id' => $responsable?->id,
                'version' => '1.0',
                'estado' => 'vigente',
            ],
            [
                'codigo' => 'MP-04',
                'nombre' => 'Prevención de Fraude y Cumplimiento SBS',
                'categoria_id' => $control->id,
                'dominio_togaf' => 'Datos',
                'objetivo' => 'Monitorear anomalías en tiempo real y asegurar la trazabilidad auditable para la entrega oportuna de reportes regulatorios a la SBS.',
                'descripcion' => 'Supervisa el cumplimiento de la Resolución SBS N° 504-2021, mantiene trazabilidad inmutable de decisiones crediticias y consolida información para auditoría.',
                'responsable_id' => $responsable?->id,
                'version' => '1.0',
                'estado' => 'vigente',
            ],
        ];

        foreach ($macroprocesos as $data) {
            Proceso::updateOrCreate(['codigo' => $data['codigo']], $data);
        }

        $mp02 = Proceso::where('codigo', 'MP-02')->firstOrFail();

        $pasosMp02 = [
            [
                'orden' => 1,
                'nombre' => 'Recepción multicanal de solicitud',
                'descripcion' => 'Ingreso unificado de la solicitud de crédito desde agencia física, portal web o aplicación móvil con generación de código único SOL-AAAA-0001 y cálculo automático de SLA.',
                'rol_responsable' => 'Asesor de Agencia / Canal Digital',
                'entradas' => 'Datos del solicitante, producto crediticio, monto, plazo y canal de origen',
                'salidas' => 'Solicitud registrada en estado Registrada con fecha límite (SLA)',
                'sla_horas' => 1,
                'automatizado' => true,
                'situacion_as_is' => 'Formularios aislados por canal y digitación manual en agencia que generaban fricción omnicanal.',
                'mejora_to_be' => 'Flujo único omnicanal que asigna correlativo auditable y SLA al instante.',
            ],
            [
                'orden' => 2,
                'nombre' => 'Validación de identidad (MDM) y documentos',
                'descripcion' => 'Verificación del cliente por DNI/RUC único contra el maestro MDM y comprobación de documentos obligatorios según el producto.',
                'rol_responsable' => 'Asesor de Agencia / Sistema',
                'entradas' => 'DNI o RUC, expediente digital adjunto',
                'salidas' => 'Perfil único de cliente validado y bandera de documentos completos',
                'sla_horas' => 2,
                'automatizado' => false,
                'situacion_as_is' => 'Silos entre canales con perfiles duplicados y expedientes incompletos que quedaban sin seguimiento.',
                'mejora_to_be' => 'Maestro único de clientes por DNI/RUC, cifrado de datos sensibles y detección inmediata de faltantes.',
            ],
            [
                'orden' => 3,
                'nombre' => 'Consulta a central de riesgos y cálculo de cuota',
                'descripcion' => 'Obtención del score crediticio (servicio simulado) y cálculo automático de cuota estimada y ratio cuota/ingreso.',
                'rol_responsable' => 'Sistema',
                'entradas' => 'Documento del cliente, monto, plazo, ingreso mensual y tasa referencial',
                'salidas' => 'Score consultado, cuota estimada y contexto de riesgo',
                'sla_horas' => 1,
                'automatizado' => true,
                'situacion_as_is' => 'Consulta manual en portales externos por cada analista, demorando horas en campañas o quincenas.',
                'mejora_to_be' => 'Consulta integrada automática en segundos antes de la evaluación.',
            ],
            [
                'orden' => 4,
                'nombre' => 'Evaluación por Motor de Reglas (BRMS)',
                'descripcion' => 'Aplicación ordenada por prioridad de reglas configurables para aprobación automática, observación por documentos incompletos o derivación a analista senior.',
                'rol_responsable' => 'Sistema (Motor BRMS)',
                'entradas' => 'Contexto de solicitud y reglas activas en reglas_evaluacion',
                'salidas' => 'Dictamen automático registrado en evaluaciones_motor',
                'sla_horas' => 0,
                'automatizado' => true,
                'situacion_as_is' => 'Incluso créditos pequeños y de bajo riesgo pasaban por evaluación manual completa en agencia.',
                'mejora_to_be' => 'Aprobación automática instantánea en casos simples, liberando capacidad analítica.',
            ],
            [
                'orden' => 5,
                'nombre' => 'Evaluación técnica por Analista de Riesgos',
                'descripcion' => 'Revisión especializada de expedientes no resueltos automáticamente, con balanceo por carga y asignación a analista senior para montos mayores a S/ 20,000.',
                'rol_responsable' => 'Analista de Riesgos',
                'entradas' => 'Solicitud en evaluación, expediente y dictamen del motor',
                'salidas' => 'Análisis de riesgo documentado dentro del SLA',
                'sla_horas' => 24,
                'automatizado' => false,
                'situacion_as_is' => 'Asignación informal sin control de carga ni alertas de vencimiento.',
                'mejora_to_be' => 'Bandeja priorizada por SLA con semáforo, balanceo automático y alertas de tareas vencidas.',
            ],
            [
                'orden' => 6,
                'nombre' => 'Decisión formal y gestión de subsanaciones',
                'descripcion' => 'Emisión de decisión auditable (aprobar, observar o rechazar con comentario obligatorio) y circuito trazado de subsanación para solicitudes observadas.',
                'rol_responsable' => 'Analista de Riesgos / Supervisor',
                'entradas' => 'Dictamen técnico o documentos subsanados',
                'salidas' => 'Registro inmutable en aprobaciones e historial de estados',
                'sla_horas' => 4,
                'automatizado' => false,
                'situacion_as_is' => 'Observaciones comunicadas por correo o llamada sin plazo, provocando alto abandono.',
                'mejora_to_be' => 'Tarea formal de subsanación asignada al asesor con trazabilidad y control de abandono.',
            ],
            [
                'orden' => 7,
                'nombre' => 'Ejecución de desembolso',
                'descripcion' => 'Formalización del crédito aprobado y registro de fecha de desembolso cerrando el ciclo operativo de la solicitud.',
                'rol_responsable' => 'Asesor de Agencia',
                'entradas' => 'Solicitud en estado Aprobada',
                'salidas' => 'Solicitud en estado Desembolsada y tarea cerrada',
                'sla_horas' => 8,
                'automatizado' => false,
                'situacion_as_is' => 'Demoras entre la aprobación y el aviso al asesor en agencia.',
                'mejora_to_be' => 'Generación automática de la tarea Desembolsar apenas se aprueba la solicitud.',
            ],
            [
                'orden' => 8,
                'nombre' => 'Medición de indicadores y reporte regulatorio SBS',
                'descripcion' => 'Cálculo programado de KPIs en snapshots, monitoreo Antes vs. Después y generación instantánea de reportes de desempeño y formato tipo SBS.',
                'rol_responsable' => 'Sistema / Supervisor / Auditor',
                'entradas' => 'Historial inmutable y fechas operativas de solicitudes',
                'salidas' => 'Snapshots de indicadores, panel ejecutivo y reportes PDF/Excel',
                'sla_horas' => 0,
                'automatizado' => true,
                'situacion_as_is' => 'Consolidación manual en hojas de cálculo que ocasionaba retrasos en reportes regulatorios SBS.',
                'mejora_to_be' => 'Snapshots automatizados cada 15 minutos y exportación de reportes SBS en un clic.',
            ],
        ];

        foreach ($pasosMp02 as $paso) {
            PasoProceso::updateOrCreate(
                ['proceso_id' => $mp02->id, 'orden' => $paso['orden']],
                $paso,
            );
        }
    }
}
