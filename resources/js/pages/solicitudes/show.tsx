import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import {
    ArrowLeft,
    Banknote,
    Bot,
    CheckCircle2,
    Download,
    FileUp,
    Scale,
    Send,
    UserCheck,
    XCircle,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { DictamenMotor } from '@/components/dictamen-motor';
import type { EvaluacionMotorData } from '@/components/dictamen-motor';
import {
    EstadoActividadBadge,
    EstadoSolicitudBadge,
} from '@/components/estado-badge';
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
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';

type SolicitudDetalle = {
    id: number;
    codigo: string;
    proceso: { id: number; codigo: string; nombre: string } | null;
    producto: {
        id: number;
        codigo: string;
        nombre: string;
        sla_horas: number;
        documentos_requeridos: string[];
    };
    cliente: {
        id: number;
        tipo_documento: string;
        documento: string;
        nombres: string;
        razon_social: string | null;
        telefono: string | null;
        email: string | null;
        ingreso_mensual: number;
        score_crediticio: number;
    };
    canal: string;
    canal_label: string;
    agencia: string | null;
    registrador: string;
    analista: { id: number; name: string } | null;
    monto: number;
    plazo_meses: number;
    cuota_estimada: number;
    score_consultado: number | null;
    documentos_completos: boolean;
    estado: string;
    estado_label: string;
    resultado_motor: string | null;
    resultado_motor_label: string | null;
    requiere_senior: boolean;
    aprobacion_automatica: boolean;
    fecha_registro: string;
    fecha_limite: string | null;
    fecha_limite_texto: string | null;
    fecha_decision: string | null;
    fecha_desembolso: string | null;
    en_plazo: boolean | null;
    vencida: boolean;
    motivo_rechazo: string | null;
    documentos: {
        id: number;
        tipo: string;
        nombre_original: string;
        tamano_kb: number;
        subido_por: string;
        created_at: string;
    }[];
    actividades: {
        id: number;
        tipo: string;
        tipo_label: string;
        titulo: string;
        responsable: string;
        estado: string;
        estado_label: string;
        fecha_limite: string;
        vencida: boolean;
        completada_en: string | null;
        observacion: string | null;
    }[];
    aprobaciones: {
        id: number;
        usuario: string;
        origen: string;
        decision: string;
        decision_label: string;
        comentario: string;
        created_at: string;
    }[];
    ultima_evaluacion_motor: EvaluacionMotorData | null;
    historial: HistorialItem[];
};

type Props = {
    solicitud: SolicitudDetalle;
    acciones: {
        puede_enviar: boolean;
        puede_subsanar: boolean;
        puede_desembolsar: boolean;
        puede_reasignar: boolean;
        puede_decidir: boolean;
    };
    analistasDisponibles: { id: number; name: string }[];
};

export default function SolicitudShow({
    solicitud,
    acciones,
    analistasDisponibles,
}: Props) {
    const { flash } = usePage().props;

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Panel de control', href: '/dashboard' },
        { title: 'Solicitudes', href: '/solicitudes' },
        { title: solicitud.codigo, href: `/solicitudes/${solicitud.id}` },
    ];

    const subsanarForm = useForm<{
        comentario: string;
        marcar_documentos_completos: boolean;
        archivos: File[];
        archivos_tipos: string[];
    }>({
        comentario: '',
        marcar_documentos_completos: true,
        archivos: [],
        archivos_tipos: [],
    });

    const desembolsoForm = useForm({
        comentario: 'Desembolso formalizado y abonado a cuenta del cliente.',
    });

    const reasignarForm = useForm({
        analista_id: solicitud.analista ? String(solicitud.analista.id) : '',
    });

    const enviarSubsanacion = (e: FormEvent) => {
        e.preventDefault();
        subsanarForm.post(`/solicitudes/${solicitud.id}/subsanar`, {
            forceFormData: true,
            onSuccess: () => subsanarForm.reset(),
        });
    };

    const ejecutarDesembolso = (e: FormEvent) => {
        e.preventDefault();
        desembolsoForm.post(`/solicitudes/${solicitud.id}/desembolsar`);
    };

    const ejecutarReasignacion = (e: FormEvent) => {
        e.preventDefault();
        reasignarForm.patch(`/solicitudes/${solicitud.id}/reasignar`);
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Solicitud ${solicitud.codigo}`} />

            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <Button variant="ghost" size="sm" asChild>
                        <Link href="/solicitudes">
                            <ArrowLeft className="mr-1.5 size-4" />
                            Volver a solicitudes
                        </Link>
                    </Button>
                    <div className="flex flex-wrap gap-2">
                        {acciones.puede_enviar && (
                            <Button
                                onClick={() =>
                                    router.post(
                                        `/solicitudes/${solicitud.id}/enviar`,
                                    )
                                }
                                className="bg-[#002A8D] hover:bg-[#001f6b]"
                            >
                                <Send className="mr-1.5 size-4" />
                                Evaluar con motor de reglas
                            </Button>
                        )}
                        {acciones.puede_decidir && (
                            <Button
                                asChild
                                className="bg-[#FF7800] text-white hover:bg-[#e56c00]"
                            >
                                <Link href={`/aprobaciones/${solicitud.id}`}>
                                    <Scale className="mr-1.5 size-4" />
                                    Ir a dictaminar
                                </Link>
                            </Button>
                        )}
                    </div>
                </div>

                {flash?.success && (
                    <div className="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200">
                        {flash.success}
                    </div>
                )}
                {flash?.error && (
                    <div className="rounded-lg border border-red-300 bg-red-50 px-4 py-2.5 text-sm text-red-900 dark:border-red-800 dark:bg-red-950/50 dark:text-red-200">
                        {flash.error}
                    </div>
                )}

                <Card>
                    <CardHeader>
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <div className="space-y-1">
                                <div className="flex flex-wrap items-center gap-2">
                                    <span className="font-mono text-xl font-bold text-[#002A8D] dark:text-blue-300">
                                        {solicitud.codigo}
                                    </span>
                                    <EstadoSolicitudBadge
                                        estado={solicitud.estado}
                                        label={solicitud.estado_label}
                                    />
                                    {solicitud.aprobacion_automatica && (
                                        <Badge className="gap-1 bg-emerald-600 text-white">
                                            <Bot className="size-3" />
                                            Aprobación automática
                                        </Badge>
                                    )}
                                    {solicitud.requiere_senior && (
                                        <Badge className="bg-[#FF7800] text-white">
                                            Requiere Analista Senior
                                        </Badge>
                                    )}
                                </div>
                                <CardDescription>
                                    {solicitud.producto.nombre} · Canal{' '}
                                    {solicitud.canal_label}
                                    {solicitud.agencia
                                        ? ` (${solicitud.agencia})`
                                        : ''}{' '}
                                    · Registrada el {solicitud.fecha_registro}
                                </CardDescription>
                            </div>
                            <SlaSemaforo
                                estado={solicitud.estado}
                                fechaLimiteIso={solicitud.fecha_limite}
                                fechaLimiteTexto={solicitud.fecha_limite_texto}
                                vencida={solicitud.vencida}
                                enPlazo={solicitud.en_plazo}
                            />
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div className="grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                            <div className="rounded-md border p-3">
                                <div className="text-xs text-muted-foreground">
                                    Monto / Plazo
                                </div>
                                <div className="mt-1 text-lg font-semibold">
                                    S/{' '}
                                    {solicitud.monto.toLocaleString('es-PE', {
                                        minimumFractionDigits: 2,
                                    })}
                                </div>
                                <div className="text-xs text-muted-foreground">
                                    {solicitud.plazo_meses} meses · Cuota est.
                                    S/ {solicitud.cuota_estimada.toFixed(2)}
                                </div>
                            </div>

                            <div className="rounded-md border p-3">
                                <div className="text-xs text-muted-foreground">
                                    Cliente (MDM)
                                </div>
                                <div className="mt-1 font-semibold">
                                    {solicitud.cliente.nombres}
                                </div>
                                <div className="font-mono text-xs text-muted-foreground">
                                    {solicitud.cliente.tipo_documento}{' '}
                                    {solicitud.cliente.documento}
                                </div>
                                <div className="text-xs text-muted-foreground">
                                    Ingreso: S/{' '}
                                    {solicitud.cliente.ingreso_mensual.toLocaleString(
                                        'es-PE',
                                    )}
                                </div>
                            </div>

                            <div className="rounded-md border p-3">
                                <div className="text-xs text-muted-foreground">
                                    Riesgo y expediente
                                </div>
                                <div className="mt-1 flex items-center gap-2">
                                    <span className="font-semibold">
                                        Score: {solicitud.score_consultado}
                                    </span>
                                    <span className="text-xs text-muted-foreground">
                                        (simulado)
                                    </span>
                                </div>
                                <div className="mt-1 flex items-center gap-1 text-xs">
                                    {solicitud.documentos_completos ? (
                                        <>
                                            <CheckCircle2 className="size-3.5 text-emerald-600" />
                                            <span>Documentos completos</span>
                                        </>
                                    ) : (
                                        <>
                                            <XCircle className="size-3.5 text-amber-600" />
                                            <span>Documentos incompletos</span>
                                        </>
                                    )}
                                </div>
                            </div>

                            <div className="rounded-md border p-3">
                                <div className="text-xs text-muted-foreground">
                                    Responsables
                                </div>
                                <div className="mt-1 text-xs">
                                    Registró:{' '}
                                    <strong className="text-foreground">
                                        {solicitud.registrador}
                                    </strong>
                                </div>
                                <div className="mt-1 text-xs">
                                    Analista:{' '}
                                    <strong className="text-foreground">
                                        {solicitud.analista?.name ??
                                            'Sin asignar'}
                                    </strong>
                                </div>
                                {solicitud.fecha_desembolso && (
                                    <div className="mt-1 text-xs text-emerald-700 dark:text-emerald-300">
                                        Desembolso: {solicitud.fecha_desembolso}
                                    </div>
                                )}
                            </div>
                        </div>
                    </CardContent>
                </Card>

                {/* Acciones contextuales según rol y estado */}
                <div className="grid gap-4 lg:grid-cols-2">
                    {acciones.puede_subsanar && (
                        <Card className="border-amber-300 dark:border-amber-800">
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <FileUp className="size-4 text-amber-600" />
                                    Subsanar observaciones
                                </CardTitle>
                                <CardDescription>
                                    Adjunta documentación faltante y describe la
                                    subsanación para devolver la solicitud al
                                    analista.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <form
                                    onSubmit={enviarSubsanacion}
                                    className="space-y-3"
                                >
                                    <div className="space-y-1">
                                        <Label htmlFor="sub_com">
                                            Detalle de subsanación
                                        </Label>
                                        <Textarea
                                            id="sub_com"
                                            rows={2}
                                            value={subsanarForm.data.comentario}
                                            onChange={(e) =>
                                                subsanarForm.setData(
                                                    'comentario',
                                                    e.target.value,
                                                )
                                            }
                                            required
                                        />
                                        <InputError
                                            message={
                                                subsanarForm.errors.comentario
                                            }
                                        />
                                    </div>
                                    <div className="space-y-1">
                                        <Label>
                                            Adjuntar documento adicional
                                            (opcional)
                                        </Label>
                                        <Input
                                            type="file"
                                            accept=".pdf,.jpg,.jpeg,.png"
                                            onChange={(e) => {
                                                const f =
                                                    e.target.files?.[0] ?? null;
                                                if (f) {
                                                    subsanarForm.setData({
                                                        ...subsanarForm.data,
                                                        archivos: [f],
                                                        archivos_tipos: [
                                                            'Documento de subsanación',
                                                        ],
                                                    });
                                                }
                                            }}
                                        />
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <Checkbox
                                            id="marcar_comp"
                                            checked={
                                                subsanarForm.data
                                                    .marcar_documentos_completos
                                            }
                                            onCheckedChange={(v) =>
                                                subsanarForm.setData(
                                                    'marcar_documentos_completos',
                                                    v === true,
                                                )
                                            }
                                        />
                                        <Label htmlFor="marcar_comp">
                                            Confirmar expediente completo
                                        </Label>
                                    </div>
                                    <Button
                                        type="submit"
                                        disabled={subsanarForm.processing}
                                        className="bg-[#002A8D] hover:bg-[#001f6b]"
                                    >
                                        Registrar subsanación
                                    </Button>
                                </form>
                            </CardContent>
                        </Card>
                    )}

                    {acciones.puede_desembolsar && (
                        <Card className="border-emerald-300 dark:border-emerald-800">
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <Banknote className="size-4 text-emerald-600" />
                                    Ejecutar desembolso
                                </CardTitle>
                                <CardDescription>
                                    La solicitud está aprobada. Registra la
                                    formalización del desembolso.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <form
                                    onSubmit={ejecutarDesembolso}
                                    className="space-y-3"
                                >
                                    <Textarea
                                        rows={2}
                                        value={desembolsoForm.data.comentario}
                                        onChange={(e) =>
                                            desembolsoForm.setData(
                                                'comentario',
                                                e.target.value,
                                            )
                                        }
                                    />
                                    <Button
                                        type="submit"
                                        disabled={desembolsoForm.processing}
                                        className="bg-emerald-700 hover:bg-emerald-800"
                                    >
                                        Confirmar desembolso
                                    </Button>
                                </form>
                            </CardContent>
                        </Card>
                    )}

                    {acciones.puede_reasignar &&
                        analistasDisponibles.length > 0 && (
                            <Card>
                                <CardHeader>
                                    <CardTitle className="flex items-center gap-2 text-base">
                                        <UserCheck className="size-4" />
                                        Reasignar analista (Supervisor)
                                    </CardTitle>
                                </CardHeader>
                                <CardContent>
                                    <form
                                        onSubmit={ejecutarReasignacion}
                                        className="flex gap-2"
                                    >
                                        <Select
                                            value={
                                                reasignarForm.data.analista_id
                                            }
                                            onValueChange={(v) =>
                                                reasignarForm.setData(
                                                    'analista_id',
                                                    v,
                                                )
                                            }
                                        >
                                            <SelectTrigger className="flex-1">
                                                <SelectValue placeholder="Selecciona analista" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {analistasDisponibles.map(
                                                    (an) => (
                                                        <SelectItem
                                                            key={an.id}
                                                            value={String(
                                                                an.id,
                                                            )}
                                                        >
                                                            {an.name}
                                                        </SelectItem>
                                                    ),
                                                )}
                                            </SelectContent>
                                        </Select>
                                        <Button
                                            type="submit"
                                            variant="secondary"
                                            disabled={reasignarForm.processing}
                                        >
                                            Reasignar
                                        </Button>
                                    </form>
                                </CardContent>
                            </Card>
                        )}
                </div>

                <Tabs defaultValue="historial" className="w-full">
                    <TabsList>
                        <TabsTrigger value="historial">
                            Línea de tiempo ({solicitud.historial.length})
                        </TabsTrigger>
                        <TabsTrigger value="motor">
                            Motor BRMS y decisiones (
                            {solicitud.aprobaciones.length})
                        </TabsTrigger>
                        <TabsTrigger value="actividades">
                            Actividades ({solicitud.actividades.length})
                        </TabsTrigger>
                        <TabsTrigger value="documentos">
                            Documentos ({solicitud.documentos.length})
                        </TabsTrigger>
                    </TabsList>

                    <TabsContent value="historial" className="mt-4">
                        <TimelineHistorial items={solicitud.historial} />
                    </TabsContent>

                    <TabsContent value="motor" className="mt-4 space-y-4">
                        <DictamenMotor
                            evaluacion={solicitud.ultima_evaluacion_motor}
                        />
                        {solicitud.aprobaciones.length > 0 && (
                            <Card>
                                <CardHeader className="pb-2">
                                    <CardTitle className="text-base">
                                        Registro de decisiones (aprobaciones)
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="space-y-2.5 text-sm">
                                    {solicitud.aprobaciones.map((ap) => (
                                        <div
                                            key={ap.id}
                                            className="rounded-md border p-3"
                                        >
                                            <div className="flex flex-wrap items-center justify-between gap-2">
                                                <div className="flex items-center gap-2">
                                                    <Badge variant="secondary">
                                                        {ap.decision_label}
                                                    </Badge>
                                                    <Badge variant="outline">
                                                        {ap.origen === 'motor'
                                                            ? 'Motor BRMS'
                                                            : 'Manual'}
                                                    </Badge>
                                                    <span className="font-medium">
                                                        {ap.usuario}
                                                    </span>
                                                </div>
                                                <span className="text-xs text-muted-foreground">
                                                    {ap.created_at}
                                                </span>
                                            </div>
                                            <p className="mt-1.5 text-muted-foreground">
                                                {ap.comentario}
                                            </p>
                                        </div>
                                    ))}
                                </CardContent>
                            </Card>
                        )}
                    </TabsContent>

                    <TabsContent value="actividades" className="mt-4 space-y-2">
                        {solicitud.actividades.map((a) => (
                            <Card
                                key={a.id}
                                className={
                                    a.vencida
                                        ? 'border-red-300 bg-red-50/50 dark:border-red-900 dark:bg-red-950/20'
                                        : ''
                                }
                            >
                                <CardContent className="flex flex-wrap items-center justify-between gap-2 py-3 text-sm">
                                    <div>
                                        <div className="font-medium">
                                            {a.titulo}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            Responsable: {a.responsable} ·
                                            Límite: {a.fecha_limite}
                                            {a.observacion
                                                ? ` · ${a.observacion}`
                                                : ''}
                                        </div>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        {a.vencida && (
                                            <Badge variant="destructive">
                                                Vencida
                                            </Badge>
                                        )}
                                        <EstadoActividadBadge
                                            estado={a.estado}
                                            label={a.estado_label}
                                        />
                                    </div>
                                </CardContent>
                            </Card>
                        ))}
                    </TabsContent>

                    <TabsContent value="documentos" className="mt-4 space-y-2">
                        {solicitud.documentos.length === 0 ? (
                            <Card>
                                <CardContent className="py-6 text-center text-sm text-muted-foreground">
                                    No hay archivos adjuntos cargados
                                    físicamente en esta solicitud.
                                </CardContent>
                            </Card>
                        ) : (
                            solicitud.documentos.map((d) => (
                                <Card key={d.id}>
                                    <CardContent className="flex flex-wrap items-center justify-between gap-2 py-3 text-sm">
                                        <div>
                                            <div className="font-medium">
                                                {d.tipo} — {d.nombre_original}
                                            </div>
                                            <div className="text-xs text-muted-foreground">
                                                {d.tamano_kb} KB · Subido por{' '}
                                                {d.subido_por} el {d.created_at}
                                            </div>
                                        </div>
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            asChild
                                        >
                                            <a
                                                href={`/solicitudes/${solicitud.id}/documentos/${d.id}`}
                                            >
                                                <Download className="mr-1.5 size-3.5" />
                                                Descargar
                                            </a>
                                        </Button>
                                    </CardContent>
                                </Card>
                            ))
                        )}
                    </TabsContent>
                </Tabs>
            </div>
        </AppLayout>
    );
}
