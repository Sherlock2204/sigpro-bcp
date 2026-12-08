import { Head, Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowDownRight,
    ArrowUpRight,
    Banknote,
    Bot,
    Clock,
    FileWarning,
    Plus,
    RefreshCw,
    Scale,
} from 'lucide-react';
import { useState } from 'react';
import {
    Bar,
    BarChart,
    CartesianGrid,
    Cell,
    Legend,
    Line,
    LineChart,
    Pie,
    PieChart,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import { EstadoSolicitudBadge } from '@/components/estado-badge';
import { SlaSemaforo } from '@/components/sla-semaforo';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { dashboard } from '@/routes';
import type { BreadcrumbItem } from '@/types';

type ComparativaItem = {
    indicador: string;
    nombre: string;
    unidad: string;
    valor_base: number;
    valor_actual: number;
    es_supuesto: boolean;
    mejora_texto: string;
    favorable: boolean;
};

type ResumenSnapshots = {
    calculado_en: string | null;
    comparativa: ComparativaItem[];
    tendencia_semanal: {
        semana: string;
        recibidas: number;
        resueltas: number;
        tiempo_promedio_h: number;
    }[];
    por_analista: {
        analista_id: number;
        nombre: string;
        resueltas: number;
        tiempo_promedio_h: number;
        pct_en_plazo: number;
        productividad_dia: number;
    }[];
    por_canal: {
        canal: string;
        nombre: string;
        recibidas: number;
        tiempo_promedio_h: number;
        pct_en_plazo: number;
        pct_aprob_auto: number;
    }[];
    por_estado: { estado: string; label: string; total: number }[];
    activas: number;
    vencidas_hoy: number;
};

type VencidaRow = {
    id: number;
    codigo: string;
    cliente: string | null;
    producto: string | null;
    analista: string;
    estado: string;
    estado_label: string;
    fecha_limite: string | null;
    horas_atraso: number;
};

type OperativoAsesor = {
    conteos: Record<string, number>;
    observadas: {
        id: number;
        codigo: string;
        cliente: string | null;
        producto: string | null;
        monto: number;
        fecha_limite: string | null;
        vencida: boolean;
    }[];
    por_desembolsar: {
        id: number;
        codigo: string;
        cliente: string | null;
        producto: string | null;
        monto: number;
        aprobacion_automatica: boolean;
        fecha_decision: string | null;
    }[];
    tareas_vencidas: {
        id: number;
        titulo: string;
        solicitud_id: number;
        solicitud_codigo: string | null;
        fecha_limite: string | null;
    }[];
};

type OperativoAnalista = {
    bandeja: {
        id: number;
        codigo: string;
        cliente: string | null;
        producto: string | null;
        monto: number;
        estado: string;
        estado_label: string;
        requiere_senior: boolean;
        fecha_limite: string | null;
        fecha_limite_texto: string | null;
        vencida: boolean;
    }[];
    mis_vencidas: number;
};

type Props = {
    rol: string;
    verEjecutivo: boolean;
    esAsesor: boolean;
    esAnalista: boolean;
    puedeRecalcular: boolean;
    resumen: ResumenSnapshots | null;
    vencidas: VencidaRow[];
    operativoAsesor: OperativoAsesor | null;
    operativoAnalista: OperativoAnalista | null;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Panel de control', href: dashboard() },
];

const ESTADO_COLORS = [
    '#64748b',
    '#2563eb',
    '#f59e0b',
    '#6366f1',
    '#10b981',
    '#ef4444',
    '#002A8D',
];

export default function Dashboard({
    rol,
    verEjecutivo,
    esAsesor,
    esAnalista,
    puedeRecalcular,
    resumen,
    vencidas,
    operativoAsesor,
    operativoAnalista,
}: Props) {
    const [recalculando, setRecalculando] = useState(false);

    const kpiPorCodigo = (codigo: string) =>
        resumen?.comparativa.find((c) => c.indicador === codigo);

    const recalcular = () => {
        setRecalculando(true);
        router.post(
            '/indicadores/recalcular',
            {},
            {
                preserveScroll: true,
                onFinish: () => setRecalculando(false),
            },
        );
    };

    const datosAntesDespues = (resumen?.comparativa ?? [])
        .filter((c) => c.indicador !== 'productividad_analista_dia')
        .map((c) => ({
            nombre: c.nombre.split(' ').slice(0, 2).join(' '),
            Antes: c.valor_base,
            Despues: c.valor_actual,
        }));

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Panel de control — SIGPRO-BCP" />

            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Panel de control — {rol}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Proceso MP-02: Evaluación Crediticia y Desembolso
                            (BCP)
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        {esAsesor && (
                            <Button
                                asChild
                                className="bg-[#002A8D] hover:bg-[#001f6b]"
                            >
                                <Link href="/solicitudes/create">
                                    <Plus className="mr-1.5 size-4" />
                                    Nueva solicitud
                                </Link>
                            </Button>
                        )}
                        {puedeRecalcular && (
                            <Button
                                variant="outline"
                                onClick={recalcular}
                                disabled={recalculando}
                            >
                                <RefreshCw
                                    className={`mr-1.5 size-4 ${recalculando ? 'animate-spin' : ''}`}
                                />
                                Recalcular indicadores
                            </Button>
                        )}
                    </div>
                </div>

                {/* VISTA EJECUTIVA (Supervisor / Administrador / Auditor) */}
                {verEjecutivo && resumen && (
                    <>
                        {/* Fila 1: 6 tarjetas KPI desde snapshots */}
                        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
                            <Card>
                                <CardHeader className="pb-1">
                                    <CardDescription className="text-xs">
                                        Solicitudes activas
                                    </CardDescription>
                                    <CardTitle className="text-2xl">
                                        {resumen.activas}
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="text-[11px] text-muted-foreground">
                                    En flujo actualmente
                                </CardContent>
                            </Card>

                            <Card>
                                <CardHeader className="pb-1">
                                    <CardDescription className="text-xs">
                                        Tiempo prom. (30 d)
                                    </CardDescription>
                                    <CardTitle className="text-2xl text-[#002A8D] dark:text-blue-300">
                                        {kpiPorCodigo('tiempo_promedio_h')
                                            ?.valor_actual ?? 0}{' '}
                                        h
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="text-[11px] text-emerald-700 dark:text-emerald-300">
                                    {
                                        kpiPorCodigo('tiempo_promedio_h')
                                            ?.mejora_texto
                                    }{' '}
                                    vs. antes
                                </CardContent>
                            </Card>

                            <Card>
                                <CardHeader className="pb-1">
                                    <CardDescription className="text-xs">
                                        Resueltas en plazo
                                    </CardDescription>
                                    <CardTitle className="text-2xl text-emerald-700 dark:text-emerald-300">
                                        {kpiPorCodigo('pct_en_plazo')
                                            ?.valor_actual ?? 0}{' '}
                                        %
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="text-[11px] text-emerald-700 dark:text-emerald-300">
                                    {kpiPorCodigo('pct_en_plazo')?.mejora_texto}{' '}
                                    vs. antes
                                </CardContent>
                            </Card>

                            <Card>
                                <CardHeader className="pb-1">
                                    <CardDescription className="text-xs">
                                        Aprob. automática
                                    </CardDescription>
                                    <CardTitle className="text-2xl text-[#FF7800]">
                                        {kpiPorCodigo('pct_aprob_auto')
                                            ?.valor_actual ?? 0}{' '}
                                        %
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="text-[11px] text-muted-foreground">
                                    Motor BRMS (antes: 0 %)
                                </CardContent>
                            </Card>

                            <Card>
                                <CardHeader className="pb-1">
                                    <CardDescription className="text-xs">
                                        Tasa de abandono
                                    </CardDescription>
                                    <CardTitle className="text-2xl">
                                        {kpiPorCodigo('tasa_abandono')
                                            ?.valor_actual ?? 0}{' '}
                                        %
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="text-[11px] text-emerald-700 dark:text-emerald-300">
                                    {
                                        kpiPorCodigo('tasa_abandono')
                                            ?.mejora_texto
                                    }{' '}
                                    vs. antes
                                </CardContent>
                            </Card>

                            <Card
                                className={
                                    resumen.vencidas_hoy > 0
                                        ? 'border-red-300 bg-red-50/50 dark:border-red-900 dark:bg-red-950/20'
                                        : ''
                                }
                            >
                                <CardHeader className="pb-1">
                                    <CardDescription className="text-xs">
                                        Vencidas hoy
                                    </CardDescription>
                                    <CardTitle className="text-2xl text-red-600 dark:text-red-400">
                                        {resumen.vencidas_hoy}
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="text-[11px] text-muted-foreground">
                                    Requieren atención SLA
                                </CardContent>
                            </Card>
                        </div>

                        {/* Sección destacada: ANTES VS. DESPUÉS */}
                        <Card className="border-[#002A8D]/40">
                            <CardHeader>
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <CardTitle>
                                            Demostración de mejora: Antes
                                            (AS-IS) vs. Después (SIGPRO-BCP)
                                        </CardTitle>
                                        <CardDescription>
                                            Comparación entre la línea base del
                                            proceso manual y los indicadores
                                            actuales (últimos 30 días).
                                        </CardDescription>
                                    </div>
                                    <Badge variant="outline">
                                        Línea base: supuesto configurable
                                    </Badge>
                                </div>
                            </CardHeader>
                            <CardContent className="grid gap-5 lg:grid-cols-12">
                                <div className="lg:col-span-7">
                                    <Table>
                                        <TableHeader>
                                            <TableRow>
                                                <TableHead>Indicador</TableHead>
                                                <TableHead>
                                                    Antes (Supuesto)
                                                </TableHead>
                                                <TableHead>Después</TableHead>
                                                <TableHead>Mejora</TableHead>
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {resumen.comparativa.map((item) => (
                                                <TableRow key={item.indicador}>
                                                    <TableCell className="font-medium">
                                                        {item.nombre}
                                                    </TableCell>
                                                    <TableCell className="text-muted-foreground">
                                                        {item.valor_base}{' '}
                                                        {item.unidad}
                                                    </TableCell>
                                                    <TableCell className="font-semibold text-[#002A8D] dark:text-blue-300">
                                                        {item.valor_actual}{' '}
                                                        {item.unidad}
                                                    </TableCell>
                                                    <TableCell>
                                                        <Badge
                                                            className={
                                                                item.favorable
                                                                    ? 'gap-0.5 bg-emerald-600 text-white'
                                                                    : 'gap-0.5 bg-amber-600 text-white'
                                                            }
                                                        >
                                                            {item.favorable ? (
                                                                <ArrowUpRight className="size-3" />
                                                            ) : (
                                                                <ArrowDownRight className="size-3" />
                                                            )}
                                                            {item.mejora_texto}
                                                        </Badge>
                                                    </TableCell>
                                                </TableRow>
                                            ))}
                                        </TableBody>
                                    </Table>
                                </div>
                                <div className="h-64 lg:col-span-5">
                                    <ResponsiveContainer
                                        width="100%"
                                        height="100%"
                                    >
                                        <BarChart data={datosAntesDespues}>
                                            <CartesianGrid strokeDasharray="3 3" />
                                            <XAxis
                                                dataKey="nombre"
                                                fontSize={11}
                                            />
                                            <YAxis fontSize={11} />
                                            <Tooltip />
                                            <Legend />
                                            <Bar
                                                dataKey="Antes"
                                                fill="#94a3b8"
                                                radius={[4, 4, 0, 0]}
                                            />
                                            <Bar
                                                dataKey="Despues"
                                                name="Después"
                                                fill="#002A8D"
                                                radius={[4, 4, 0, 0]}
                                            />
                                        </BarChart>
                                    </ResponsiveContainer>
                                </div>
                            </CardContent>
                        </Card>

                        {/* Fila de gráficos: Dona por estado + Tendencia semanal */}
                        <div className="grid gap-4 lg:grid-cols-12">
                            <Card className="lg:col-span-5">
                                <CardHeader>
                                    <CardTitle className="text-base">
                                        Solicitudes por estado actual
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="h-64">
                                    <ResponsiveContainer
                                        width="100%"
                                        height="100%"
                                    >
                                        <PieChart>
                                            <Pie
                                                data={resumen.por_estado.filter(
                                                    (e) => e.total > 0,
                                                )}
                                                dataKey="total"
                                                nameKey="label"
                                                innerRadius={50}
                                                outerRadius={85}
                                                paddingAngle={2}
                                            >
                                                {resumen.por_estado
                                                    .filter((e) => e.total > 0)
                                                    .map((entry, idx) => (
                                                        <Cell
                                                            key={entry.estado}
                                                            fill={
                                                                ESTADO_COLORS[
                                                                    idx %
                                                                        ESTADO_COLORS.length
                                                                ]
                                                            }
                                                        />
                                                    ))}
                                            </Pie>
                                            <Tooltip />
                                            <Legend />
                                        </PieChart>
                                    </ResponsiveContainer>
                                </CardContent>
                            </Card>

                            <Card className="lg:col-span-7">
                                <CardHeader>
                                    <CardTitle className="text-base">
                                        Tendencia semanal (recibidas vs.
                                        resueltas)
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="h-64">
                                    <ResponsiveContainer
                                        width="100%"
                                        height="100%"
                                    >
                                        <LineChart
                                            data={resumen.tendencia_semanal}
                                        >
                                            <CartesianGrid strokeDasharray="3 3" />
                                            <XAxis
                                                dataKey="semana"
                                                fontSize={11}
                                            />
                                            <YAxis fontSize={11} />
                                            <Tooltip />
                                            <Legend />
                                            <Line
                                                type="monotone"
                                                dataKey="recibidas"
                                                name="Recibidas"
                                                stroke="#002A8D"
                                                strokeWidth={2}
                                            />
                                            <Line
                                                type="monotone"
                                                dataKey="resueltas"
                                                name="Resueltas"
                                                stroke="#10b981"
                                                strokeWidth={2}
                                            />
                                        </LineChart>
                                    </ResponsiveContainer>
                                </CardContent>
                            </Card>
                        </div>

                        {/* Cumplimiento por analista + Volumen por canal */}
                        <div className="grid gap-4 lg:grid-cols-2">
                            <Card>
                                <CardHeader>
                                    <CardTitle className="text-base">
                                        Cumplimiento de SLA por analista (%)
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="h-60">
                                    <ResponsiveContainer
                                        width="100%"
                                        height="100%"
                                    >
                                        <BarChart data={resumen.por_analista}>
                                            <CartesianGrid strokeDasharray="3 3" />
                                            <XAxis
                                                dataKey="nombre"
                                                fontSize={11}
                                            />
                                            <YAxis domain={[0, 100]} />
                                            <Tooltip />
                                            <Bar
                                                dataKey="pct_en_plazo"
                                                name="% en plazo"
                                                fill="#10b981"
                                                radius={[4, 4, 0, 0]}
                                            />
                                        </BarChart>
                                    </ResponsiveContainer>
                                </CardContent>
                            </Card>

                            <Card>
                                <CardHeader>
                                    <CardTitle className="text-base">
                                        Solicitudes por canal omnicanal (30 d)
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="h-60">
                                    <ResponsiveContainer
                                        width="100%"
                                        height="100%"
                                    >
                                        <BarChart data={resumen.por_canal}>
                                            <CartesianGrid strokeDasharray="3 3" />
                                            <XAxis
                                                dataKey="nombre"
                                                fontSize={12}
                                            />
                                            <YAxis />
                                            <Tooltip />
                                            <Bar
                                                dataKey="recibidas"
                                                name="Solicitudes"
                                                fill="#FF7800"
                                                radius={[4, 4, 0, 0]}
                                            />
                                        </BarChart>
                                    </ResponsiveContainer>
                                </CardContent>
                            </Card>
                        </div>

                        {/* Lista de solicitudes vencidas (máx. 10) */}
                        <Card>
                            <CardHeader className="pb-2">
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <AlertTriangle className="size-4 text-red-600" />
                                    Solicitudes vencidas (top 10 más atrasadas)
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="p-0">
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Código</TableHead>
                                            <TableHead>Cliente</TableHead>
                                            <TableHead>Producto</TableHead>
                                            <TableHead>Analista</TableHead>
                                            <TableHead>Estado</TableHead>
                                            <TableHead>Atraso</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {vencidas.length === 0 ? (
                                            <TableRow>
                                                <TableCell
                                                    colSpan={6}
                                                    className="py-6 text-center text-muted-foreground"
                                                >
                                                    Sin solicitudes vencidas
                                                    actualmente.
                                                </TableCell>
                                            </TableRow>
                                        ) : (
                                            vencidas.map((v) => (
                                                <TableRow
                                                    key={v.id}
                                                    className="bg-red-50/50 dark:bg-red-950/20"
                                                >
                                                    <TableCell>
                                                        <Link
                                                            href={`/solicitudes/${v.id}`}
                                                            className="font-mono text-sm font-semibold text-[#002A8D] hover:underline dark:text-blue-300"
                                                        >
                                                            {v.codigo}
                                                        </Link>
                                                    </TableCell>
                                                    <TableCell>
                                                        {v.cliente}
                                                    </TableCell>
                                                    <TableCell className="text-sm">
                                                        {v.producto}
                                                    </TableCell>
                                                    <TableCell className="text-sm">
                                                        {v.analista}
                                                    </TableCell>
                                                    <TableCell>
                                                        <EstadoSolicitudBadge
                                                            estado={v.estado}
                                                            label={
                                                                v.estado_label
                                                            }
                                                        />
                                                    </TableCell>
                                                    <TableCell>
                                                        <Badge variant="destructive">
                                                            +{v.horas_atraso} h
                                                        </Badge>
                                                    </TableCell>
                                                </TableRow>
                                            ))
                                        )}
                                    </TableBody>
                                </Table>
                            </CardContent>
                        </Card>

                        <p className="text-right text-xs text-muted-foreground">
                            Indicadores calculados el{' '}
                            {resumen.calculado_en ?? '—'} · Datos simulados ·
                            Líneas base marcadas como supuesto.
                        </p>
                    </>
                )}

                {/* VISTA OPERATIVA ASESOR DE AGENCIA */}
                {esAsesor && operativoAsesor && (
                    <div className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-3">
                            <Card>
                                <CardHeader className="pb-2">
                                    <CardDescription>
                                        Observadas por subsanar
                                    </CardDescription>
                                    <CardTitle className="text-2xl text-amber-600">
                                        {operativoAsesor.observadas.length}
                                    </CardTitle>
                                </CardHeader>
                            </Card>
                            <Card>
                                <CardHeader className="pb-2">
                                    <CardDescription>
                                        Aprobadas por desembolsar
                                    </CardDescription>
                                    <CardTitle className="text-2xl text-emerald-600">
                                        {operativoAsesor.por_desembolsar.length}
                                    </CardTitle>
                                </CardHeader>
                            </Card>
                            <Card>
                                <CardHeader className="pb-2">
                                    <CardDescription>
                                        Mis tareas vencidas
                                    </CardDescription>
                                    <CardTitle className="text-2xl text-red-600">
                                        {operativoAsesor.tareas_vencidas.length}
                                    </CardTitle>
                                </CardHeader>
                            </Card>
                        </div>

                        <div className="grid gap-4 lg:grid-cols-2">
                            <Card>
                                <CardHeader>
                                    <CardTitle className="flex items-center gap-2 text-base">
                                        <FileWarning className="size-4 text-amber-600" />
                                        Observadas pendientes de subsanar
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="space-y-2 text-sm">
                                    {operativoAsesor.observadas.length === 0 ? (
                                        <p className="text-muted-foreground">
                                            Sin solicitudes observadas.
                                        </p>
                                    ) : (
                                        operativoAsesor.observadas.map((s) => (
                                            <div
                                                key={s.id}
                                                className="flex items-center justify-between rounded-md border p-2.5"
                                            >
                                                <div>
                                                    <Link
                                                        href={`/solicitudes/${s.id}`}
                                                        className="font-mono font-semibold text-[#002A8D] hover:underline"
                                                    >
                                                        {s.codigo}
                                                    </Link>
                                                    <div className="text-xs text-muted-foreground">
                                                        {s.cliente} ·{' '}
                                                        {s.producto}
                                                    </div>
                                                </div>
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    asChild
                                                >
                                                    <Link
                                                        href={`/solicitudes/${s.id}`}
                                                    >
                                                        Subsanar
                                                    </Link>
                                                </Button>
                                            </div>
                                        ))
                                    )}
                                </CardContent>
                            </Card>

                            <Card>
                                <CardHeader>
                                    <CardTitle className="flex items-center gap-2 text-base">
                                        <Banknote className="size-4 text-emerald-600" />
                                        Aprobadas listas para desembolso
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="space-y-2 text-sm">
                                    {operativoAsesor.por_desembolsar.length ===
                                    0 ? (
                                        <p className="text-muted-foreground">
                                            Sin desembolsos pendientes.
                                        </p>
                                    ) : (
                                        operativoAsesor.por_desembolsar.map(
                                            (s) => (
                                                <div
                                                    key={s.id}
                                                    className="flex items-center justify-between rounded-md border p-2.5"
                                                >
                                                    <div>
                                                        <div className="flex items-center gap-1.5">
                                                            <Link
                                                                href={`/solicitudes/${s.id}`}
                                                                className="font-mono font-semibold text-[#002A8D] hover:underline"
                                                            >
                                                                {s.codigo}
                                                            </Link>
                                                            {s.aprobacion_automatica && (
                                                                <Badge className="gap-1 bg-emerald-600 text-[10px] text-white">
                                                                    <Bot className="size-2.5" />
                                                                    Auto
                                                                </Badge>
                                                            )}
                                                        </div>
                                                        <div className="text-xs text-muted-foreground">
                                                            {s.cliente} · S/{' '}
                                                            {s.monto.toLocaleString(
                                                                'es-PE',
                                                            )}
                                                        </div>
                                                    </div>
                                                    <Button
                                                        size="sm"
                                                        asChild
                                                        className="bg-emerald-700 hover:bg-emerald-800"
                                                    >
                                                        <Link
                                                            href={`/solicitudes/${s.id}`}
                                                        >
                                                            Desembolsar
                                                        </Link>
                                                    </Button>
                                                </div>
                                            ),
                                        )
                                    )}
                                </CardContent>
                            </Card>
                        </div>
                    </div>
                )}

                {/* VISTA OPERATIVA ANALISTA DE RIESGOS */}
                {esAnalista && operativoAnalista && (
                    <div className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-3">
                            <Card>
                                <CardHeader className="pb-2">
                                    <CardDescription>
                                        Pendientes en mi bandeja
                                    </CardDescription>
                                    <CardTitle className="text-2xl text-[#002A8D]">
                                        {operativoAnalista.bandeja.length}
                                    </CardTitle>
                                </CardHeader>
                            </Card>
                            <Card>
                                <CardHeader className="pb-2">
                                    <CardDescription>
                                        Mis actividades vencidas
                                    </CardDescription>
                                    <CardTitle className="text-2xl text-red-600">
                                        {operativoAnalista.mis_vencidas}
                                    </CardTitle>
                                </CardHeader>
                            </Card>
                            <Card>
                                <CardHeader className="pb-2">
                                    <CardDescription>
                                        Mi cumplimiento SLA (30 d)
                                    </CardDescription>
                                    <CardTitle className="text-2xl text-emerald-600">
                                        {resumen?.por_analista[0]
                                            ?.pct_en_plazo ?? 0}{' '}
                                        %
                                    </CardTitle>
                                </CardHeader>
                            </Card>
                        </div>

                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <Scale className="size-4" />
                                    Mi bandeja priorizada por SLA
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="p-0">
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Código</TableHead>
                                            <TableHead>Cliente</TableHead>
                                            <TableHead>Monto</TableHead>
                                            <TableHead>Estado</TableHead>
                                            <TableHead>SLA</TableHead>
                                            <TableHead className="text-right">
                                                Acción
                                            </TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {operativoAnalista.bandeja.length ===
                                        0 ? (
                                            <TableRow>
                                                <TableCell
                                                    colSpan={6}
                                                    className="py-6 text-center text-muted-foreground"
                                                >
                                                    Tu bandeja está al día.
                                                </TableCell>
                                            </TableRow>
                                        ) : (
                                            operativoAnalista.bandeja.map(
                                                (s) => (
                                                    <TableRow key={s.id}>
                                                        <TableCell className="font-mono font-semibold">
                                                            {s.codigo}
                                                        </TableCell>
                                                        <TableCell>
                                                            {s.cliente}
                                                        </TableCell>
                                                        <TableCell>
                                                            S/{' '}
                                                            {s.monto.toLocaleString(
                                                                'es-PE',
                                                            )}
                                                        </TableCell>
                                                        <TableCell>
                                                            <EstadoSolicitudBadge
                                                                estado={
                                                                    s.estado
                                                                }
                                                                label={
                                                                    s.estado_label
                                                                }
                                                            />
                                                        </TableCell>
                                                        <TableCell>
                                                            <SlaSemaforo
                                                                estado={
                                                                    s.estado
                                                                }
                                                                fechaLimiteIso={
                                                                    s.fecha_limite
                                                                }
                                                                fechaLimiteTexto={
                                                                    s.fecha_limite_texto
                                                                }
                                                                vencida={
                                                                    s.vencida
                                                                }
                                                            />
                                                        </TableCell>
                                                        <TableCell className="text-right">
                                                            <Button
                                                                size="sm"
                                                                asChild
                                                                className="bg-[#002A8D] hover:bg-[#001f6b]"
                                                            >
                                                                <Link
                                                                    href={`/aprobaciones/${s.id}`}
                                                                >
                                                                    Dictaminar
                                                                </Link>
                                                            </Button>
                                                        </TableCell>
                                                    </TableRow>
                                                ),
                                            )
                                        )}
                                    </TableBody>
                                </Table>
                            </CardContent>
                        </Card>
                    </div>
                )}

                {/* Fallback para usuario sin rol asignado */}
                {!verEjecutivo && !esAsesor && !esAnalista && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <Clock className="size-4" />
                                Bienvenido a SIGPRO-BCP
                            </CardTitle>
                            <CardDescription>
                                Solicita al Administrador la asignación de tu
                                rol operativo para habilitar los módulos
                                correspondientes.
                            </CardDescription>
                        </CardHeader>
                    </Card>
                )}
            </div>
        </AppLayout>
    );
}
