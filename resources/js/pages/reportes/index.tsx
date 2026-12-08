import { Head, router } from '@inertiajs/react';
import { Download, FileSpreadsheet, FileText } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';

type Filtros = {
    tipo: string;
    agrupacion: string;
    desde: string;
    hasta: string;
    producto_id: string | number | null;
    canal: string | null;
    agencia_id: string | number | null;
    analista_id: string | number | null;
};

type Props = {
    filtros: Filtros;
    datos: Record<string, any>;
    productos: { id: number; nombre: string }[];
    agencias: { id: number; nombre: string }[];
    analistas: { id: number; name: string }[];
    esSoloAnalista: boolean;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Panel de control', href: '/dashboard' },
    { title: 'Reportes', href: '/reportes' },
];

export default function ReportesIndex({
    filtros,
    datos,
    productos,
    agencias,
    analistas,
    esSoloAnalista,
}: Props) {
    const [tipo, setTipo] = useState(filtros.tipo || 'periodo');
    const [agrupacion, setAgrupacion] = useState(
        filtros.agrupacion || 'semana',
    );
    const [desde, setDesde] = useState(filtros.desde);
    const [hasta, setHasta] = useState(filtros.hasta);
    const [productoId, setProductoId] = useState(
        filtros.producto_id ? String(filtros.producto_id) : 'todos',
    );
    const [canal, setCanal] = useState(filtros.canal || 'todos');
    const [agenciaId, setAgenciaId] = useState(
        filtros.agencia_id ? String(filtros.agencia_id) : 'todas',
    );
    const [analistaId, setAnalistaId] = useState(
        filtros.analista_id ? String(filtros.analista_id) : 'todos',
    );

    const construirParams = (overrides?: { tipo?: string }) => {
        const params: Record<string, string> = {
            tipo: overrides?.tipo ?? tipo,
            agrupacion,
            desde,
            hasta,
        };
        if (productoId !== 'todos') params.producto_id = productoId;
        if (canal !== 'todos') params.canal = canal;
        if (agenciaId !== 'todas') params.agencia_id = agenciaId;
        if (!esSoloAnalista && analistaId !== 'todos') {
            params.analista_id = analistaId;
        }
        return params;
    };

    const aplicar = (overrides?: { tipo?: string }) => {
        router.get('/reportes', construirParams(overrides), {
            preserveState: true,
            replace: true,
        });
    };

    const queryString = new URLSearchParams(construirParams()).toString();

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Reportes de desempeño y tipo SBS" />

            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Reportes de desempeño y cumplimiento
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Vista previa filtrable con exportación inmediata en
                            PDF (DomPDF) y Excel (.xlsx).
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button
                            variant="outline"
                            asChild
                            className="border-red-300 text-red-700 hover:bg-red-50 dark:border-red-900 dark:text-red-300"
                        >
                            <a href={`/reportes/pdf?${queryString}`}>
                                <FileText className="mr-1.5 size-4" />
                                Descargar PDF
                            </a>
                        </Button>
                        <Button
                            asChild
                            className="bg-emerald-700 text-white hover:bg-emerald-800"
                        >
                            <a href={`/reportes/excel?${queryString}`}>
                                <FileSpreadsheet className="mr-1.5 size-4" />
                                Descargar Excel
                            </a>
                        </Button>
                    </div>
                </div>

                <Tabs
                    value={tipo}
                    onValueChange={(v) => {
                        setTipo(v);
                        aplicar({ tipo: v });
                    }}
                >
                    <TabsList className="flex flex-wrap">
                        <TabsTrigger value="periodo">
                            Desempeño por periodo
                        </TabsTrigger>
                        <TabsTrigger value="analista">
                            Desempeño por analista
                        </TabsTrigger>
                        <TabsTrigger value="canal">
                            Desempeño por canal
                        </TabsTrigger>
                        <TabsTrigger value="sbs">
                            Reporte tipo SBS
                        </TabsTrigger>
                    </TabsList>
                </Tabs>

                <Card>
                    <CardContent className="pt-6">
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                aplicar();
                            }}
                            className="grid gap-3 md:grid-cols-6"
                        >
                            <div className="space-y-1">
                                <Label className="text-xs">Desde</Label>
                                <Input
                                    type="date"
                                    value={desde}
                                    onChange={(e) => setDesde(e.target.value)}
                                />
                            </div>
                            <div className="space-y-1">
                                <Label className="text-xs">Hasta</Label>
                                <Input
                                    type="date"
                                    value={hasta}
                                    onChange={(e) => setHasta(e.target.value)}
                                />
                            </div>
                            {tipo === 'periodo' && (
                                <div className="space-y-1">
                                    <Label className="text-xs">
                                        Agrupación
                                    </Label>
                                    <Select
                                        value={agrupacion}
                                        onValueChange={setAgrupacion}
                                    >
                                        <SelectTrigger>
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="dia">
                                                Por día
                                            </SelectItem>
                                            <SelectItem value="semana">
                                                Por semana
                                            </SelectItem>
                                            <SelectItem value="mes">
                                                Por mes
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                            )}
                            <div className="space-y-1">
                                <Label className="text-xs">Producto</Label>
                                <Select
                                    value={productoId}
                                    onValueChange={setProductoId}
                                >
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="todos">
                                            Todos
                                        </SelectItem>
                                        {productos.map((p) => (
                                            <SelectItem
                                                key={p.id}
                                                value={String(p.id)}
                                            >
                                                {p.nombre}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="space-y-1">
                                <Label className="text-xs">Canal</Label>
                                <Select value={canal} onValueChange={setCanal}>
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="todos">
                                            Todos
                                        </SelectItem>
                                        <SelectItem value="agencia">
                                            Agencia
                                        </SelectItem>
                                        <SelectItem value="web">Web</SelectItem>
                                        <SelectItem value="movil">
                                            App Móvil
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="space-y-1">
                                <Label className="text-xs">Agencia</Label>
                                <Select
                                    value={agenciaId}
                                    onValueChange={setAgenciaId}
                                >
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="todas">
                                            Todas
                                        </SelectItem>
                                        {agencias.map((a) => (
                                            <SelectItem
                                                key={a.id}
                                                value={String(a.id)}
                                            >
                                                {a.nombre}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            {!esSoloAnalista && (
                                <div className="space-y-1">
                                    <Label className="text-xs">Analista</Label>
                                    <Select
                                        value={analistaId}
                                        onValueChange={setAnalistaId}
                                    >
                                        <SelectTrigger>
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="todos">
                                                Todos
                                            </SelectItem>
                                            {analistas.map((an) => (
                                                <SelectItem
                                                    key={an.id}
                                                    value={String(an.id)}
                                                >
                                                    {an.name}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                            )}

                            <div className="flex items-end">
                                <Button
                                    type="submit"
                                    className="w-full bg-[#002A8D] hover:bg-[#001f6b]"
                                >
                                    <Download className="mr-1.5 size-4" />
                                    Generar vista previa
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                {/* VISTA PREVIA: PERIODO */}
                {tipo === 'periodo' && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                {datos.titulo}
                            </CardTitle>
                            <CardDescription>
                                Total recibidas: {datos.resumen?.recibidas ?? 0}{' '}
                                · Resueltas: {datos.resumen?.resueltas ?? 0} ·
                                Tiempo prom.:{' '}
                                {datos.resumen?.tiempo_promedio_h ?? 0} h · En
                                plazo: {datos.resumen?.pct_en_plazo ?? 0} %
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="p-0">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Periodo</TableHead>
                                        <TableHead>Recibidas</TableHead>
                                        <TableHead>Resueltas</TableHead>
                                        <TableHead>Tiempo prom. (h)</TableHead>
                                        <TableHead>% En plazo</TableHead>
                                        <TableHead>% Automáticas</TableHead>
                                        <TableHead>Abandono (%)</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {(datos.filas ?? []).map((f: any) => (
                                        <TableRow key={f.periodo}>
                                            <TableCell className="font-mono">
                                                {f.periodo}
                                            </TableCell>
                                            <TableCell>{f.recibidas}</TableCell>
                                            <TableCell>{f.resueltas}</TableCell>
                                            <TableCell>
                                                {f.tiempo_promedio_h} h
                                            </TableCell>
                                            <TableCell>
                                                {f.pct_en_plazo} %
                                            </TableCell>
                                            <TableCell>
                                                {f.pct_aprob_auto} %
                                            </TableCell>
                                            <TableCell>
                                                {f.tasa_abandono} %
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>
                )}

                {/* VISTA PREVIA: ANALISTA */}
                {tipo === 'analista' && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                {datos.titulo}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="p-0">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Analista</TableHead>
                                        <TableHead>Decisiones</TableHead>
                                        <TableHead>Aprobadas</TableHead>
                                        <TableHead>Observadas</TableHead>
                                        <TableHead>Rechazadas</TableHead>
                                        <TableHead>Tiempo prom. (h)</TableHead>
                                        <TableHead>% En plazo</TableHead>
                                        <TableHead>Prod./día</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {(datos.filas ?? []).map((f: any) => (
                                        <TableRow key={f.analista}>
                                            <TableCell className="font-medium">
                                                {f.analista}
                                            </TableCell>
                                            <TableCell>
                                                {f.decisiones}
                                            </TableCell>
                                            <TableCell>{f.aprobadas}</TableCell>
                                            <TableCell>
                                                {f.observadas}
                                            </TableCell>
                                            <TableCell>
                                                {f.rechazadas}
                                            </TableCell>
                                            <TableCell>
                                                {f.tiempo_promedio_h} h
                                            </TableCell>
                                            <TableCell>
                                                {f.pct_en_plazo} %
                                            </TableCell>
                                            <TableCell>
                                                {f.productividad_dia}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>
                )}

                {/* VISTA PREVIA: CANAL */}
                {tipo === 'canal' && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                {datos.titulo}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="p-0">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Canal</TableHead>
                                        <TableHead>Recibidas</TableHead>
                                        <TableHead>Resueltas</TableHead>
                                        <TableHead>Monto Total (S/)</TableHead>
                                        <TableHead>Tiempo prom. (h)</TableHead>
                                        <TableHead>% Aprobación</TableHead>
                                        <TableHead>% Automáticas</TableHead>
                                        <TableHead>Abandono (%)</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {(datos.filas ?? []).map((f: any) => (
                                        <TableRow key={f.canal}>
                                            <TableCell className="font-medium">
                                                {f.canal}
                                            </TableCell>
                                            <TableCell>{f.recibidas}</TableCell>
                                            <TableCell>{f.resueltas}</TableCell>
                                            <TableCell>
                                                S/{' '}
                                                {Number(
                                                    f.monto_total,
                                                ).toLocaleString('es-PE', {
                                                    minimumFractionDigits: 2,
                                                })}
                                            </TableCell>
                                            <TableCell>
                                                {f.tiempo_promedio_h} h
                                            </TableCell>
                                            <TableCell>
                                                {f.pct_aprobacion} %
                                            </TableCell>
                                            <TableCell>
                                                {f.pct_aprob_auto} %
                                            </TableCell>
                                            <TableCell>
                                                {f.tasa_abandono} %
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>
                )}

                {/* VISTA PREVIA: REPORTE TIPO SBS */}
                {tipo === 'sbs' && (
                    <div className="space-y-4">
                        <div className="rounded-lg border border-amber-300 bg-amber-50 px-4 py-2.5 text-xs text-amber-900 dark:border-amber-800 dark:bg-amber-950/50 dark:text-amber-200">
                            <strong>Aviso referencial:</strong> {datos.leyenda}
                        </div>

                        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <Card>
                                <CardHeader className="pb-2">
                                    <CardDescription>
                                        Solicitudes / Aprobadas
                                    </CardDescription>
                                    <CardTitle className="text-xl">
                                        {datos.resumen?.total_solicitudes ?? 0}{' '}
                                        /{' '}
                                        {datos.resumen?.total_aprobadas ?? 0}
                                    </CardTitle>
                                </CardHeader>
                            </Card>
                            <Card>
                                <CardHeader className="pb-2">
                                    <CardDescription>
                                        Monto aprobado
                                    </CardDescription>
                                    <CardTitle className="text-xl text-[#002A8D]">
                                        S/{' '}
                                        {Number(
                                            datos.resumen?.monto_aprobado ?? 0,
                                        ).toLocaleString('es-PE', {
                                            minimumFractionDigits: 2,
                                        })}
                                    </CardTitle>
                                </CardHeader>
                            </Card>
                            <Card>
                                <CardHeader className="pb-2">
                                    <CardDescription>
                                        Monto desembolsado
                                    </CardDescription>
                                    <CardTitle className="text-xl text-emerald-700">
                                        S/{' '}
                                        {Number(
                                            datos.resumen?.monto_desembolsado ??
                                                0,
                                        ).toLocaleString('es-PE', {
                                            minimumFractionDigits: 2,
                                        })}
                                    </CardTitle>
                                </CardHeader>
                            </Card>
                            <Card>
                                <CardHeader className="pb-2">
                                    <CardDescription>
                                        Cumplimiento SLA / Auto BRMS
                                    </CardDescription>
                                    <CardTitle className="text-xl">
                                        {datos.resumen?.pct_en_plazo ?? 0} % ·{' '}
                                        {datos.resumen?.pct_aprob_auto ?? 0} %
                                    </CardTitle>
                                </CardHeader>
                            </Card>
                        </div>

                        <Card>
                            <CardHeader>
                                <CardTitle className="text-base">
                                    Operaciones por producto y canal
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="p-0">
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Producto</TableHead>
                                            <TableHead>Canal</TableHead>
                                            <TableHead>Total</TableHead>
                                            <TableHead>Aprobadas</TableHead>
                                            <TableHead>
                                                Monto aprobado (S/)
                                            </TableHead>
                                            <TableHead>Desembolsadas</TableHead>
                                            <TableHead>
                                                Monto desembolsado (S/)
                                            </TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {(datos.por_producto_canal ?? []).map(
                                            (f: any, i: number) => (
                                                <TableRow key={i}>
                                                    <TableCell className="font-medium">
                                                        {f.producto}
                                                    </TableCell>
                                                    <TableCell>
                                                        {f.canal}
                                                    </TableCell>
                                                    <TableCell>
                                                        {f.total}
                                                    </TableCell>
                                                    <TableCell>
                                                        {f.aprobadas}
                                                    </TableCell>
                                                    <TableCell>
                                                        S/{' '}
                                                        {Number(
                                                            f.monto_aprobado,
                                                        ).toLocaleString(
                                                            'es-PE',
                                                            {
                                                                minimumFractionDigits: 2,
                                                            },
                                                        )}
                                                    </TableCell>
                                                    <TableCell>
                                                        {f.desembolsadas}
                                                    </TableCell>
                                                    <TableCell>
                                                        S/{' '}
                                                        {Number(
                                                            f.monto_desembolsado,
                                                        ).toLocaleString(
                                                            'es-PE',
                                                            {
                                                                minimumFractionDigits: 2,
                                                            },
                                                        )}
                                                    </TableCell>
                                                </TableRow>
                                            ),
                                        )}
                                    </TableBody>
                                </Table>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle className="text-base">
                                    Muestra de trazabilidad auditable (últimas
                                    25 decisiones)
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="p-0">
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Código</TableHead>
                                            <TableHead>Documento</TableHead>
                                            <TableHead>Producto</TableHead>
                                            <TableHead>Monto</TableHead>
                                            <TableHead>Estado</TableHead>
                                            <TableHead>Origen</TableHead>
                                            <TableHead>Plazo</TableHead>
                                            <TableHead>UUID Traza</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {(datos.trazabilidad ?? []).map(
                                            (t: any) => (
                                                <TableRow key={t.codigo}>
                                                    <TableCell className="font-mono text-xs font-semibold">
                                                        {t.codigo}
                                                    </TableCell>
                                                    <TableCell className="font-mono text-xs">
                                                        {t.documento}
                                                    </TableCell>
                                                    <TableCell className="text-xs">
                                                        {t.producto}
                                                    </TableCell>
                                                    <TableCell className="text-xs">
                                                        S/{' '}
                                                        {Number(
                                                            t.monto,
                                                        ).toLocaleString(
                                                            'es-PE',
                                                        )}
                                                    </TableCell>
                                                    <TableCell>
                                                        <Badge variant="outline">
                                                            {t.estado}
                                                        </Badge>
                                                    </TableCell>
                                                    <TableCell className="text-xs">
                                                        {t.origen}
                                                    </TableCell>
                                                    <TableCell className="text-xs">
                                                        {t.en_plazo}
                                                    </TableCell>
                                                    <TableCell className="font-mono text-[11px] text-muted-foreground">
                                                        {t.uuid_traza}
                                                    </TableCell>
                                                </TableRow>
                                            ),
                                        )}
                                    </TableBody>
                                </Table>
                            </CardContent>
                        </Card>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
