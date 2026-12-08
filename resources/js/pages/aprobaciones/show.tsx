import { Head, Link, useForm, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
    CheckCircle2,
    Download,
    XCircle,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { DictamenMotor } from '@/components/dictamen-motor';
import type { EvaluacionMotorData } from '@/components/dictamen-motor';
import { EstadoSolicitudBadge } from '@/components/estado-badge';
import InputError from '@/components/input-error';
import { SlaSemaforo } from '@/components/sla-semaforo';
import { TimelineHistorial } from '@/components/timeline-historial';
import type { HistorialItem } from '@/components/timeline-historial';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';

type SolicitudDictamen = {
    id: number;
    codigo: string;
    producto: { codigo: string; nombre: string; sla_horas: number };
    cliente: {
        tipo_documento: string;
        documento: string;
        nombres: string;
        ingreso_mensual: number;
        score_crediticio: number;
    };
    canal_label: string;
    agencia: string | null;
    registrador: string;
    analista: string | null;
    monto: number;
    plazo_meses: number;
    cuota_estimada: number;
    score_consultado: number | null;
    documentos_completos: boolean;
    estado: string;
    estado_label: string;
    requiere_senior: boolean;
    fecha_registro: string;
    fecha_limite: string | null;
    fecha_limite_texto: string | null;
    vencida: boolean;
    documentos: {
        id: number;
        tipo: string;
        nombre_original: string;
        tamano_kb: number;
    }[];
    ultima_evaluacion_motor: EvaluacionMotorData | null;
    historial: HistorialItem[];
};

type Props = {
    solicitud: SolicitudDictamen;
    motivosRechazo: string[];
};

export default function AprobacionShow({ solicitud, motivosRechazo }: Props) {
    const { flash } = usePage().props;

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Panel de control', href: '/dashboard' },
        { title: 'Aprobaciones', href: '/aprobaciones' },
        { title: solicitud.codigo, href: `/aprobaciones/${solicitud.id}` },
    ];

    const { data, setData, post, processing, errors } = useForm({
        decision: 'aprobar',
        comentario: '',
        motivo_rechazo: motivosRechazo[0] ?? '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post(`/aprobaciones/${solicitud.id}/decidir`);
    };

    const ratio =
        solicitud.cliente.ingreso_mensual > 0
            ? (solicitud.cuota_estimada / solicitud.cliente.ingreso_mensual) *
              100
            : 100;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Dictaminar ${solicitud.codigo}`} />

            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <Button variant="ghost" size="sm" asChild>
                        <Link href="/aprobaciones">
                            <ArrowLeft className="mr-1.5 size-4" />
                            Volver a la bandeja
                        </Link>
                    </Button>
                    <SlaSemaforo
                        estado={solicitud.estado}
                        fechaLimiteIso={solicitud.fecha_limite}
                        fechaLimiteTexto={solicitud.fecha_limite_texto}
                        vencida={solicitud.vencida}
                    />
                </div>

                {flash?.error && (
                    <div className="rounded-lg border border-red-300 bg-red-50 px-4 py-2.5 text-sm text-red-900 dark:border-red-800 dark:bg-red-950/50 dark:text-red-200">
                        {flash.error}
                    </div>
                )}

                <div className="grid gap-5 lg:grid-cols-12">
                    {/* Panel izquierdo: expediente y dictamen del motor */}
                    <div className="space-y-4 lg:col-span-7">
                        <Card>
                            <CardHeader>
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="font-mono text-lg font-bold text-[#002A8D] dark:text-blue-300">
                                        {solicitud.codigo}
                                    </span>
                                    <EstadoSolicitudBadge
                                        estado={solicitud.estado}
                                        label={solicitud.estado_label}
                                    />
                                    {solicitud.requiere_senior && (
                                        <Badge className="bg-[#FF7800] text-white">
                                            Senior
                                        </Badge>
                                    )}
                                </div>
                                <CardDescription>
                                    {solicitud.producto.nombre} · Canal{' '}
                                    {solicitud.canal_label}
                                    {solicitud.agencia
                                        ? ` (${solicitud.agencia})`
                                        : ''}{' '}
                                    · Registró: {solicitud.registrador}
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="grid gap-3 text-sm sm:grid-cols-2">
                                <div className="rounded-md border p-3">
                                    <div className="text-xs text-muted-foreground">
                                        Solicitante
                                    </div>
                                    <div className="font-semibold">
                                        {solicitud.cliente.nombres}
                                    </div>
                                    <div className="font-mono text-xs text-muted-foreground">
                                        {solicitud.cliente.tipo_documento}{' '}
                                        {solicitud.cliente.documento}
                                    </div>
                                    <div className="mt-1 text-xs">
                                        Ingreso: S/{' '}
                                        {solicitud.cliente.ingreso_mensual.toLocaleString(
                                            'es-PE',
                                        )}{' '}
                                        · Score:{' '}
                                        <strong>
                                            {solicitud.score_consultado}
                                        </strong>
                                    </div>
                                </div>

                                <div className="rounded-md border p-3">
                                    <div className="text-xs text-muted-foreground">
                                        Condiciones solicitadas
                                    </div>
                                    <div className="text-lg font-semibold">
                                        S/{' '}
                                        {solicitud.monto.toLocaleString(
                                            'es-PE',
                                            { minimumFractionDigits: 2 },
                                        )}
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        {solicitud.plazo_meses} meses · Cuota S/{' '}
                                        {solicitud.cuota_estimada.toFixed(2)} (
                                        {ratio.toFixed(1)}% del ingreso)
                                    </div>
                                    <div className="mt-1 text-xs">
                                        Expediente:{' '}
                                        <strong>
                                            {solicitud.documentos_completos
                                                ? 'Completo'
                                                : 'Incompleto'}
                                        </strong>
                                    </div>
                                </div>
                            </CardContent>
                        </Card>

                        <DictamenMotor
                            evaluacion={solicitud.ultima_evaluacion_motor}
                        />

                        <Card>
                            <CardHeader className="pb-2">
                                <CardTitle className="text-base">
                                    Documentos del expediente (
                                    {solicitud.documentos.length})
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-2">
                                {solicitud.documentos.length === 0 ? (
                                    <p className="text-xs text-muted-foreground">
                                        Sin archivos físicos adjuntos.
                                    </p>
                                ) : (
                                    solicitud.documentos.map((d) => (
                                        <div
                                            key={d.id}
                                            className="flex items-center justify-between rounded-md border p-2.5 text-xs"
                                        >
                                            <div>
                                                <strong>{d.tipo}</strong> —{' '}
                                                {d.nombre_original} (
                                                {d.tamano_kb} KB)
                                            </div>
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                asChild
                                            >
                                                <a
                                                    href={`/solicitudes/${solicitud.id}/documentos/${d.id}`}
                                                >
                                                    <Download className="mr-1 size-3" />
                                                    Descargar
                                                </a>
                                            </Button>
                                        </div>
                                    ))
                                )}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader className="pb-2">
                                <CardTitle className="text-base">
                                    Historial de estados
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <TimelineHistorial
                                    items={solicitud.historial}
                                />
                            </CardContent>
                        </Card>
                    </div>

                    {/* Panel derecho: decisión formal */}
                    <div className="lg:col-span-5">
                        <Card className="sticky top-4 border-[#002A8D]/40">
                            <CardHeader>
                                <CardTitle>Emitir decisión formal</CardTitle>
                                <CardDescription>
                                    Tu decisión quedará registrada en{' '}
                                    <code>aprobaciones</code> y en el historial
                                    inmutable dentro de una misma transacción.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <form onSubmit={submit} className="space-y-4">
                                    <div className="grid grid-cols-3 gap-2">
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setData('decision', 'aprobar')
                                            }
                                            className={`flex flex-col items-center gap-1 rounded-lg border p-3 text-xs font-semibold transition ${
                                                data.decision === 'aprobar'
                                                    ? 'border-emerald-600 bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-200'
                                                    : 'hover:bg-muted'
                                            }`}
                                        >
                                            <CheckCircle2 className="size-5 text-emerald-600" />
                                            Aprobar
                                        </button>

                                        <button
                                            type="button"
                                            onClick={() =>
                                                setData('decision', 'observar')
                                            }
                                            className={`flex flex-col items-center gap-1 rounded-lg border p-3 text-xs font-semibold transition ${
                                                data.decision === 'observar'
                                                    ? 'border-amber-500 bg-amber-50 text-amber-900 dark:bg-amber-950/60 dark:text-amber-200'
                                                    : 'hover:bg-muted'
                                            }`}
                                        >
                                            <AlertTriangle className="size-5 text-amber-500" />
                                            Observar
                                        </button>

                                        <button
                                            type="button"
                                            onClick={() =>
                                                setData('decision', 'rechazar')
                                            }
                                            className={`flex flex-col items-center gap-1 rounded-lg border p-3 text-xs font-semibold transition ${
                                                data.decision === 'rechazar'
                                                    ? 'border-red-600 bg-red-50 text-red-800 dark:bg-red-950/60 dark:text-red-200'
                                                    : 'hover:bg-muted'
                                            }`}
                                        >
                                            <XCircle className="size-5 text-red-600" />
                                            Rechazar
                                        </button>
                                    </div>

                                    {data.decision === 'rechazar' && (
                                        <div className="space-y-1.5">
                                            <Label>
                                                Motivo tipificado de rechazo
                                            </Label>
                                            <Select
                                                value={data.motivo_rechazo}
                                                onValueChange={(v) =>
                                                    setData('motivo_rechazo', v)
                                                }
                                            >
                                                <SelectTrigger>
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {motivosRechazo.map((m) => (
                                                        <SelectItem
                                                            key={m}
                                                            value={m}
                                                        >
                                                            {m}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                            <InputError
                                                message={errors.motivo_rechazo}
                                            />
                                        </div>
                                    )}

                                    <div className="space-y-1.5">
                                        <Label htmlFor="comentario_dec">
                                            Comentario técnico obligatorio (mín.
                                            10 caracteres)
                                        </Label>
                                        <Textarea
                                            id="comentario_dec"
                                            rows={4}
                                            placeholder={
                                                data.decision === 'aprobar'
                                                    ? 'Sustenta la capacidad de pago y conformidad del expediente...'
                                                    : data.decision ===
                                                        'observar'
                                                      ? 'Detalla exactamente qué documento o dato debe subsanar el asesor...'
                                                      : 'Sustenta los criterios de riesgo que motivan el rechazo...'
                                            }
                                            value={data.comentario}
                                            onChange={(e) =>
                                                setData(
                                                    'comentario',
                                                    e.target.value,
                                                )
                                            }
                                            required
                                        />
                                        <InputError
                                            message={errors.comentario}
                                        />
                                    </div>

                                    <Button
                                        type="submit"
                                        disabled={processing}
                                        className={`w-full text-white ${
                                            data.decision === 'aprobar'
                                                ? 'bg-emerald-700 hover:bg-emerald-800'
                                                : data.decision === 'observar'
                                                  ? 'bg-amber-600 hover:bg-amber-700'
                                                  : 'bg-red-700 hover:bg-red-800'
                                        }`}
                                    >
                                        Confirmar{' '}
                                        {data.decision === 'aprobar'
                                            ? 'aprobación'
                                            : data.decision === 'observar'
                                              ? 'observación'
                                              : 'rechazo'}
                                    </Button>
                                </form>
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
