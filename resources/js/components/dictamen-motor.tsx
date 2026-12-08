import { Bot, CheckCircle2, XCircle } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

export type CondicionEvaluada = {
    campo: string;
    campo_label: string;
    operador: string;
    valor_regla: string;
    valor_actual: unknown;
    cumple: boolean;
};

export type GrupoEvaluado = {
    grupo: string;
    nombre: string;
    prioridad: number;
    resultado: string;
    resultado_label: string;
    cumplida: boolean;
    condiciones: CondicionEvaluada[];
};

export type EvaluacionMotorData = {
    resultado: string;
    resultado_label: string;
    reglas_disparadas: {
        ganadora: GrupoEvaluado | null;
        grupos: GrupoEvaluado[];
    };
    contexto: Record<string, unknown>;
    created_at?: string;
};

const resultadoClass = (res: string): string => {
    switch (res) {
        case 'APROBACION_AUTOMATICA':
            return 'bg-emerald-600 text-white';
        case 'OBSERVAR':
            return 'bg-amber-500 text-white';
        case 'DERIVAR_SENIOR':
            return 'bg-[#FF7800] text-white';
        default:
            return 'bg-blue-600 text-white';
    }
};

const formatValor = (v: unknown): string => {
    if (typeof v === 'boolean') return v ? 'Sí (true)' : 'No (false)';
    if (typeof v === 'number') return String(v);
    return String(v ?? '—');
};

export function DictamenMotor({
    evaluacion,
}: {
    evaluacion: EvaluacionMotorData | null;
}) {
    if (!evaluacion) {
        return (
            <Card>
                <CardContent className="py-6 text-center text-sm text-muted-foreground">
                    Esta solicitud aún no ha sido evaluada por el motor de
                    reglas.
                </CardContent>
            </Card>
        );
    }

    const ganadora = evaluacion.reglas_disparadas?.ganadora ?? null;
    const grupos = evaluacion.reglas_disparadas?.grupos ?? [];

    return (
        <Card>
            <CardHeader className="pb-3">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <div className="flex items-center gap-2">
                        <Bot className="size-5 text-[#002A8D] dark:text-blue-300" />
                        <CardTitle className="text-base">
                            Dictamen del Motor de Reglas (BRMS)
                        </CardTitle>
                    </div>
                    <Badge className={resultadoClass(evaluacion.resultado)}>
                        {evaluacion.resultado_label}
                    </Badge>
                </div>
                <CardDescription>
                    {ganadora
                        ? `Regla disparada: ${ganadora.grupo} — ${ganadora.nombre} (prioridad ${ganadora.prioridad})`
                        : 'Ninguna regla especial coincidió: se aplicó evaluación manual por defecto.'}
                    {evaluacion.created_at
                        ? ` · Evaluado el ${evaluacion.created_at}`
                        : ''}
                </CardDescription>
            </CardHeader>
            <CardContent className="space-y-4">
                <div className="grid grid-cols-2 gap-2 rounded-md bg-muted/40 p-3 text-xs sm:grid-cols-4">
                    <div>
                        <span className="text-muted-foreground">Monto: </span>
                        <strong>
                            S/{' '}
                            {Number(
                                evaluacion.contexto.monto ?? 0,
                            ).toLocaleString('es-PE')}
                        </strong>
                    </div>
                    <div>
                        <span className="text-muted-foreground">Score: </span>
                        <strong>
                            {String(evaluacion.contexto.score_crediticio ?? '—')}
                        </strong>
                    </div>
                    <div>
                        <span className="text-muted-foreground">
                            Ratio cuota/ing.:{' '}
                        </span>
                        <strong>
                            {(
                                Number(
                                    evaluacion.contexto.ratio_cuota_ingreso ??
                                        0,
                                ) * 100
                            ).toFixed(1)}{' '}
                            %
                        </strong>
                    </div>
                    <div>
                        <span className="text-muted-foreground">
                            Docs completos:{' '}
                        </span>
                        <strong>
                            {evaluacion.contexto.documentos_completos
                                ? 'Sí'
                                : 'No'}
                        </strong>
                    </div>
                </div>

                <div className="space-y-2.5">
                    {grupos.map((g) => {
                        const esGanadora = ganadora?.grupo === g.grupo;
                        return (
                            <div
                                key={g.grupo}
                                className={`rounded-lg border p-3 text-xs ${
                                    esGanadora
                                        ? 'border-[#002A8D]/60 bg-[#002A8D]/5 dark:border-blue-400/50 dark:bg-blue-950/30'
                                        : 'bg-background'
                                }`}
                            >
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div className="flex items-center gap-1.5 font-medium">
                                        <Badge variant="outline">
                                            P{g.prioridad} · {g.grupo}
                                        </Badge>
                                        <span>{g.nombre}</span>
                                    </div>
                                    <div className="flex items-center gap-1.5">
                                        <Badge variant="secondary">
                                            {g.resultado_label}
                                        </Badge>
                                        {esGanadora && (
                                            <Badge className="bg-[#002A8D] text-white">
                                                Aplicada
                                            </Badge>
                                        )}
                                    </div>
                                </div>
                                <ul className="mt-2 space-y-1">
                                    {g.condiciones.map((c, idx) => (
                                        <li
                                            key={idx}
                                            className="flex items-center gap-1.5 text-muted-foreground"
                                        >
                                            {c.cumple ? (
                                                <CheckCircle2 className="size-3.5 shrink-0 text-emerald-600" />
                                            ) : (
                                                <XCircle className="size-3.5 shrink-0 text-red-500" />
                                            )}
                                            <span>
                                                <strong className="text-foreground">
                                                    {c.campo_label}
                                                </strong>{' '}
                                                <code>{c.operador}</code>{' '}
                                                <code>{c.valor_regla}</code>{' '}
                                                <span className="text-[11px]">
                                                    (actual:{' '}
                                                    {formatValor(
                                                        c.valor_actual,
                                                    )}
                                                    )
                                                </span>
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        );
                    })}
                </div>
            </CardContent>
        </Card>
    );
}
