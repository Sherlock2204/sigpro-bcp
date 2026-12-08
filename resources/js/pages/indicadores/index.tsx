import { Head, router, useForm, usePage } from '@inertiajs/react';
import {
    ArrowDownRight,
    ArrowUpRight,
    Pencil,
    RefreshCw,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import {
    Bar,
    BarChart,
    CartesianGrid,
    Legend,
    Line,
    LineChart,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import InputError from '@/components/input-error';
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
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';

type ComparativaItem = {
    id: number | null;
    indicador: string;
    nombre: string;
    unidad: string;
    sentido: string;
    valor_base: number;
    valor_actual: number;
    muestra: number;
    es_supuesto: boolean;
    fuente: string;
    mejora_texto: string;
    mejora_numerica: number;
    favorable: boolean;
};

type TendenciaItem = {
    semana: string;
    fecha_inicio: string;
    recibidas: number;
    resueltas: number;
    tiempo_promedio_h: number;
    pct_en_plazo: number;
    pct_aprob_auto: number;
};

type AnalistaItem = {
    analista_id: number;
    nombre: string;
    resueltas: number;
    tiempo_promedio_h: number;
    pct_en_plazo: number;
    productividad_dia: number;
};

type CanalItem = {
    canal: string;
    nombre: string;
    recibidas: number;
    resueltas: number;
    tiempo_promedio_h: number;
    pct_en_plazo: number;
    pct_aprob_auto: number;
    tasa_abandono: number;
};

type ProductoItem = {
    codigo: string;
    nombre: string;
    recibidas: number;
    resueltas: number;
    tiempo_promedio_h: number;
    pct_en_plazo: number;
    pct_aprob_auto: number;
};

type Props = {
    resumen: {
        calculado_en: string | null;
        comparativa: ComparativaItem[];
        tendencia_semanal: TendenciaItem[];
        por_analista: AnalistaItem[];
        por_canal: CanalItem[];
        por_producto: ProductoItem[];
        recibidas_30d: number;
        resueltas_30d: number;
    };
    puedeRecalcular: boolean;
    puedeEditarBase: boolean;
    soloPropio: boolean;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Panel de control', href: '/dashboard' },
    { title: 'Indicadores (KPIs)', href: '/indicadores' },
];

export default function IndicadoresIndex({
    resumen,
    puedeRecalcular,
    puedeEditarBase,
    soloPropio,
}: Props) {
    const { flash } = usePage().props;
    const [recalculando, setRecalculando] = useState(false);
    const [baseEditando, setBaseEditando] = useState<ComparativaItem | null>(
        null,
    );

    const baseForm = useForm({
        valor: '',
        fuente: '',
        es_supuesto: true,
    });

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

    const abrirEditarBase = (item: ComparativaItem) => {
        setBaseEditando(item);
        baseForm.setData({
            valor: String(item.valor_base),
            fuente: item.fuente ?? '',
            es_supuesto: item.es_supuesto,
        });
        baseForm.clearErrors();
    };

    const guardarBase = (e: FormEvent) => {
        e.preventDefault();
        if (!baseEditando?.id) return;
        baseForm.put(`/lineas-base/${baseEditando.id}`, {
            onSuccess: () => setBaseEditando(null),
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Indicadores de desempeño (KPIs)" />

            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Gestión de indicadores (KPIs)
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Ventana de últimos 30 días leída desde snapshots en
                            caché · Último cálculo:{' '}
                            <strong>
                                {resumen.calculado_en ?? 'Sin snapshots'}
                            </strong>
                            {soloPropio
                                ? ' · Vista enfocada en tu desempeño'
                                : ''}
                        </p>
                    </div>
                    {puedeRecalcular && (
                        <Button
                            onClick={recalcular}
                            disabled={recalculando}
                            className="bg-[#002A8D] hover:bg-[#001f6b]"
                        >
                            <RefreshCw
                                className={`mr-1.5 size-4 ${recalculando ? 'animate-spin' : ''}`}
                            />
                            {recalculando
                                ? 'Recalculando...'
                                : 'Recalcular ahora'}
                        </Button>
                    )}
                </div>

                {flash?.success && (
                    <div className="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200">
                        {flash.success}
                    </div>
                )}

                {/* Tarjetas de los 5 KPIs con comparativa AS-IS */}
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                    {resumen.comparativa.map((kpi) => (
                        <Card key={kpi.indicador}>
                            <CardHeader className="pb-2">
                                <div className="flex items-center justify-between gap-1">
                                    <CardDescription className="text-xs font-medium">
                                        {kpi.nombre}
                                    </CardDescription>
                                    {kpi.es_supuesto && (
                                        <Badge
                                            variant="outline"
                                            className="text-[10px]"
                                        >
                                            Supuesto
                                        </Badge>
                                    )}
                                </div>
                                <CardTitle className="text-2xl">
                                    {kpi.valor_actual}{' '}
                                    <span className="text-sm font-normal text-muted-foreground">
                                        {kpi.unidad}
                                    </span>
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-1 text-xs">
                                <div className="flex items-center justify-between">
                                    <span className="text-muted-foreground">
                                        Antes: {kpi.valor_base} {kpi.unidad}
                                    </span>
                                    <Badge
                                        className={
                                            kpi.favorable
                                                ? 'gap-0.5 bg-emerald-600 text-white'
                                                : 'gap-0.5 bg-amber-600 text-white'
                                        }
                                    >
                                        {kpi.favorable ? (
                                            <ArrowUpRight className="size-3" />
                                        ) : (
                                            <ArrowDownRight className="size-3" />
                                        )}
                                        {kpi.mejora_texto}
                                    </Badge>
                                </div>
                                <div className="text-[11px] text-muted-foreground">
                                    Muestra: {kpi.muestra} reg.
                                </div>
                            </CardContent>
                        </Card>
                    ))}
                </div>

                {/* Gráfico de tendencia semanal */}
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">
                            Tendencia semanal (últimas 13 semanas)
                        </CardTitle>
                        <CardDescription>
                            Evolución del volumen recibido/resuelto y del tiempo
                            promedio de evaluación en horas.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="h-72">
                        <ResponsiveContainer width="100%" height="100%">
                            <LineChart data={resumen.tendencia_semanal}>
                                <CartesianGrid strokeDasharray="3 3" />
                                <XAxis dataKey="semana" fontSize={12} />
                                <YAxis fontSize={12} />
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
                                <Line
                                    type="monotone"
                                    dataKey="tiempo_promedio_h"
                                    name="Tiempo prom. (h)"
                                    stroke="#FF7800"
                                    strokeWidth={2}
                                />
                            </LineChart>
                        </ResponsiveContainer>
                    </CardContent>
                </Card>

                <Tabs defaultValue="comparativa" className="w-full">
                    <TabsList>
                        <TabsTrigger value="comparativa">
                            Antes vs. Después (Líneas base)
                        </TabsTrigger>
                        <TabsTrigger value="analistas">
                            Productividad por analista
                        </TabsTrigger>
                        <TabsTrigger value="canales">
                            Por canal y producto
                        </TabsTrigger>
                    </TabsList>

                    <TabsContent value="comparativa" className="mt-4 space-y-4">
                        <Card>
                            <CardContent className="p-0">
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Indicador</TableHead>
                                            <TableHead>
                                                Antes (Línea base)
                                            </TableHead>
                                            <TableHead>
                                                Después (SIGPRO-BCP)
                                            </TableHead>
                                            <TableHead>Variación</TableHead>
                                            <TableHead>Fuente</TableHead>
                                            {puedeEditarBase && (
                                                <TableHead className="text-right">
                                                    Configurar
                                                </TableHead>
                                            )}
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {resumen.comparativa.map((item) => (
                                            <TableRow key={item.indicador}>
                                                <TableCell className="font-medium">
                                                    {item.nombre}
                                                </TableCell>
                                                <TableCell>
                                                    <span>
                                                        {item.valor_base}{' '}
                                                        {item.unidad}
                                                    </span>
                                                    {item.es_supuesto && (
                                                        <Badge
                                                            variant="outline"
                                                            className="ml-2 text-[10px]"
                                                        >
                                                            Supuesto
                                                        </Badge>
                                                    )}
                                                </TableCell>
                                                <TableCell className="font-semibold text-[#002A8D] dark:text-blue-300">
                                                    {item.valor_actual}{' '}
                                                    {item.unidad}
                                                </TableCell>
                                                <TableCell>
                                                    <Badge
                                                        className={
                                                            item.favorable
                                                                ? 'bg-emerald-600 text-white'
                                                                : 'bg-amber-600 text-white'
                                                        }
                                                    >
                                                        {item.mejora_texto}
                                                    </Badge>
                                                </TableCell>
                                                <TableCell className="max-w-xs text-xs text-muted-foreground">
                                                    {item.fuente}
                                                </TableCell>
                                                {puedeEditarBase && (
                                                    <TableCell className="text-right">
                                                        <Button
                                                            variant="outline"
                                                            size="sm"
                                                            onClick={() =>
                                                                abrirEditarBase(
                                                                    item,
                                                                )
                                                            }
                                                        >
                                                            <Pencil className="mr-1 size-3.5" />
                                                            Editar base
                                                        </Button>
                                                    </TableCell>
                                                )}
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </CardContent>
                        </Card>
                        <p className="text-xs text-muted-foreground">
                            Nota académica: las líneas base representan un
                            supuesto configurable del proceso manual tradicional
                            (AS-IS) y los datos operativos son simulados.
                        </p>
                    </TabsContent>

                    <TabsContent value="analistas" className="mt-4 space-y-4">
                        <div className="grid gap-4 lg:grid-cols-2">
                            <Card>
                                <CardHeader>
                                    <CardTitle className="text-base">
                                        Cumplimiento SLA por analista (%)
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="h-64">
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
                                                fill="#002A8D"
                                                radius={[4, 4, 0, 0]}
                                            />
                                        </BarChart>
                                    </ResponsiveContainer>
                                </CardContent>
                            </Card>

                            <Card>
                                <CardContent className="p-0">
                                    <Table>
                                        <TableHeader>
                                            <TableRow>
                                                <TableHead>Analista</TableHead>
                                                <TableHead>Resueltas</TableHead>
                                                <TableHead>Prom. (h)</TableHead>
                                                <TableHead>% Plazo</TableHead>
                                                <TableHead>
                                                    Prod./día
                                                </TableHead>
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {resumen.por_analista.map((an) => (
                                                <TableRow key={an.analista_id}>
                                                    <TableCell className="font-medium">
                                                        {an.nombre}
                                                    </TableCell>
                                                    <TableCell>
                                                        {an.resueltas}
                                                    </TableCell>
                                                    <TableCell>
                                                        {an.tiempo_promedio_h} h
                                                    </TableCell>
                                                    <TableCell>
                                                        {an.pct_en_plazo} %
                                                    </TableCell>
                                                    <TableCell>
                                                        {an.productividad_dia}
                                                    </TableCell>
                                                </TableRow>
                                            ))}
                                        </TableBody>
                                    </Table>
                                </CardContent>
                            </Card>
                        </div>
                    </TabsContent>

                    <TabsContent value="canales" className="mt-4 space-y-4">
                        <div className="grid gap-4 lg:grid-cols-2">
                            <Card>
                                <CardHeader>
                                    <CardTitle className="text-base">
                                        Desempeño por canal (30 días)
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="p-0">
                                    <Table>
                                        <TableHeader>
                                            <TableRow>
                                                <TableHead>Canal</TableHead>
                                                <TableHead>Recib.</TableHead>
                                                <TableHead>Prom. (h)</TableHead>
                                                <TableHead>% Plazo</TableHead>
                                                <TableHead>% Auto</TableHead>
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {resumen.por_canal.map((c) => (
                                                <TableRow key={c.canal}>
                                                    <TableCell className="font-medium">
                                                        {c.nombre}
                                                    </TableCell>
                                                    <TableCell>
                                                        {c.recibidas}
                                                    </TableCell>
                                                    <TableCell>
                                                        {c.tiempo_promedio_h} h
                                                    </TableCell>
                                                    <TableCell>
                                                        {c.pct_en_plazo} %
                                                    </TableCell>
                                                    <TableCell>
                                                        {c.pct_aprob_auto} %
                                                    </TableCell>
                                                </TableRow>
                                            ))}
                                        </TableBody>
                                    </Table>
                                </CardContent>
                            </Card>

                            <Card>
                                <CardHeader>
                                    <CardTitle className="text-base">
                                        Desempeño por producto (30 días)
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="p-0">
                                    <Table>
                                        <TableHeader>
                                            <TableRow>
                                                <TableHead>Producto</TableHead>
                                                <TableHead>Recib.</TableHead>
                                                <TableHead>Prom. (h)</TableHead>
                                                <TableHead>% Plazo</TableHead>
                                                <TableHead>% Auto</TableHead>
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {resumen.por_producto.map((p) => (
                                                <TableRow key={p.codigo}>
                                                    <TableCell className="font-medium">
                                                        {p.nombre}
                                                    </TableCell>
                                                    <TableCell>
                                                        {p.recibidas}
                                                    </TableCell>
                                                    <TableCell>
                                                        {p.tiempo_promedio_h} h
                                                    </TableCell>
                                                    <TableCell>
                                                        {p.pct_en_plazo} %
                                                    </TableCell>
                                                    <TableCell>
                                                        {p.pct_aprob_auto} %
                                                    </TableCell>
                                                </TableRow>
                                            ))}
                                        </TableBody>
                                    </Table>
                                </CardContent>
                            </Card>
                        </div>
                    </TabsContent>
                </Tabs>
            </div>

            {/* Modal editar línea base (solo Administrador) */}
            <Dialog
                open={baseEditando !== null}
                onOpenChange={(o) => !o && setBaseEditando(null)}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Editar línea base (Antes)</DialogTitle>
                        <DialogDescription>
                            {baseEditando?.nombre} ({baseEditando?.unidad})
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={guardarBase} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label htmlFor="lb_valor">Valor base</Label>
                            <Input
                                id="lb_valor"
                                type="number"
                                step="0.01"
                                value={baseForm.data.valor}
                                onChange={(e) =>
                                    baseForm.setData('valor', e.target.value)
                                }
                                required
                            />
                            <InputError message={baseForm.errors.valor} />
                        </div>
                        <div className="space-y-1.5">
                            <Label htmlFor="lb_fuente">
                                Fuente / justificación
                            </Label>
                            <Input
                                id="lb_fuente"
                                value={baseForm.data.fuente}
                                onChange={(e) =>
                                    baseForm.setData('fuente', e.target.value)
                                }
                            />
                        </div>
                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="lb_sup"
                                checked={baseForm.data.es_supuesto}
                                onCheckedChange={(v) =>
                                    baseForm.setData('es_supuesto', v === true)
                                }
                            />
                            <Label htmlFor="lb_sup">
                                Marcar como supuesto académico
                            </Label>
                        </div>
                        <div className="flex justify-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setBaseEditando(null)}
                            >
                                Cancelar
                            </Button>
                            <Button
                                type="submit"
                                disabled={baseForm.processing}
                                className="bg-[#002A8D] hover:bg-[#001f6b]"
                            >
                                Guardar línea base
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
