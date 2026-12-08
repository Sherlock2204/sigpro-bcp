import { Head, Link, router, usePage } from '@inertiajs/react';
import { Bot, Eye, Plus, Search, Smartphone } from 'lucide-react';
import { useState } from 'react';
import { EstadoSolicitudBadge } from '@/components/estado-badge';
import { SlaSemaforo } from '@/components/sla-semaforo';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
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
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { usePermissions } from '@/hooks/use-permissions';
import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';

type SolicitudRow = {
    id: number;
    codigo: string;
    cliente: {
        documento: string;
        tipo_documento: string;
        nombres: string;
    } | null;
    producto: string | null;
    canal: string;
    canal_label: string;
    agencia: string | null;
    analista: string | null;
    monto: number;
    plazo_meses: number;
    estado: string;
    estado_label: string;
    requiere_senior: boolean;
    aprobacion_automatica: boolean;
    fecha_registro: string;
    fecha_limite: string | null;
    fecha_limite_texto: string | null;
    en_plazo: boolean | null;
    vencida: boolean;
};

type Props = {
    solicitudes: {
        data: SolicitudRow[];
        links: { url: string | null; label: string; active: boolean }[];
        total: number;
    };
    filtros: {
        buscar: string;
        estado: string;
        canal: string;
        producto_id: string;
        agencia_id: string;
        analista_id: string;
        desde: string;
        hasta: string;
        solo_vencidas: boolean;
    };
    estados: { value: string; label: string }[];
    canales: { value: string; label: string }[];
    productos: { id: number; nombre: string }[];
    agencias: { id: number; nombre: string }[];
    analistas: { id: number; name: string }[];
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Panel de control', href: '/dashboard' },
    { title: 'Solicitudes', href: '/solicitudes' },
];

export default function SolicitudesIndex({
    solicitudes,
    filtros,
    estados,
    canales,
    productos,
    agencias,
    analistas,
}: Props) {
    const { flash } = usePage().props;
    const { can } = usePermissions();

    const [buscar, setBuscar] = useState(filtros.buscar ?? '');
    const [estado, setEstado] = useState(filtros.estado || 'todos');
    const [canal, setCanal] = useState(filtros.canal || 'todos');
    const [productoId, setProductoId] = useState(
        filtros.producto_id || 'todos',
    );
    const [agenciaId, setAgenciaId] = useState(filtros.agencia_id || 'todas');
    const [analistaId, setAnalistaId] = useState(
        filtros.analista_id || 'todos',
    );
    const [desde, setDesde] = useState(filtros.desde ?? '');
    const [hasta, setHasta] = useState(filtros.hasta ?? '');
    const [soloVencidas, setSoloVencidas] = useState(
        Boolean(filtros.solo_vencidas),
    );

    const aplicar = (
        overrides?: Partial<{
            estado: string;
            canal: string;
            productoId: string;
            agenciaId: string;
            analistaId: string;
            soloVencidas: boolean;
        }>,
    ) => {
        const params: Record<string, string | boolean> = {};
        const e = overrides?.estado ?? estado;
        const c = overrides?.canal ?? canal;
        const p = overrides?.productoId ?? productoId;
        const ag = overrides?.agenciaId ?? agenciaId;
        const an = overrides?.analistaId ?? analistaId;
        const v = overrides?.soloVencidas ?? soloVencidas;

        if (buscar.trim() !== '') params.buscar = buscar.trim();
        if (e !== 'todos') params.estado = e;
        if (c !== 'todos') params.canal = c;
        if (p !== 'todos') params.producto_id = p;
        if (ag !== 'todas') params.agencia_id = ag;
        if (an !== 'todos') params.analista_id = an;
        if (desde) params.desde = desde;
        if (hasta) params.hasta = hasta;
        if (v) params.solo_vencidas = true;

        router.get('/solicitudes', params, {
            preserveState: true,
            replace: true,
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Solicitudes de crédito" />

            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Solicitudes de crédito
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Flujo único multicanal (agencia, web y app móvil)
                            con seguimiento de SLA y trazabilidad ({solicitudes.total}{' '}
                            en tu alcance).
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" asChild>
                            <Link href="/canal-digital">
                                <Smartphone className="mr-1.5 size-4" />
                                Simulador digital
                            </Link>
                        </Button>
                        {can('solicitudes.crear') && (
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
                    </div>
                </div>

                {flash?.success && (
                    <div className="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200">
                        {flash.success}
                    </div>
                )}

                <Card>
                    <CardContent className="pt-6">
                        <form
                            onSubmit={(ev) => {
                                ev.preventDefault();
                                aplicar();
                            }}
                            className="space-y-3"
                        >
                            <div className="grid gap-3 md:grid-cols-4">
                                <div className="relative md:col-span-2">
                                    <Search className="pointer-events-none absolute top-2.5 left-2.5 size-4 text-muted-foreground" />
                                    <Input
                                        value={buscar}
                                        onChange={(e) =>
                                            setBuscar(e.target.value)
                                        }
                                        placeholder="Buscar por código SOL-, DNI/RUC o cliente..."
                                        className="pl-8"
                                    />
                                </div>

                                <Select
                                    value={estado}
                                    onValueChange={(v) => {
                                        setEstado(v);
                                        aplicar({ estado: v });
                                    }}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Estado" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="todos">
                                            Todos los estados
                                        </SelectItem>
                                        {estados.map((e) => (
                                            <SelectItem
                                                key={e.value}
                                                value={e.value}
                                            >
                                                {e.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>

                                <Select
                                    value={canal}
                                    onValueChange={(v) => {
                                        setCanal(v);
                                        aplicar({ canal: v });
                                    }}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Canal" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="todos">
                                            Todos los canales
                                        </SelectItem>
                                        {canales.map((c) => (
                                            <SelectItem
                                                key={c.value}
                                                value={c.value}
                                            >
                                                {c.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="grid gap-3 md:grid-cols-5">
                                <Select
                                    value={productoId}
                                    onValueChange={(v) => {
                                        setProductoId(v);
                                        aplicar({ productoId: v });
                                    }}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Producto" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="todos">
                                            Todos los productos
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

                                <Select
                                    value={agenciaId}
                                    onValueChange={(v) => {
                                        setAgenciaId(v);
                                        aplicar({ agenciaId: v });
                                    }}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Agencia" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="todas">
                                            Todas las agencias
                                        </SelectItem>
                                        {agencias.map((ag) => (
                                            <SelectItem
                                                key={ag.id}
                                                value={String(ag.id)}
                                            >
                                                {ag.nombre}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>

                                <Select
                                    value={analistaId}
                                    onValueChange={(v) => {
                                        setAnalistaId(v);
                                        aplicar({ analistaId: v });
                                    }}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Analista" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="todos">
                                            Todos los analistas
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

                                <Input
                                    type="date"
                                    value={desde}
                                    onChange={(e) => setDesde(e.target.value)}
                                    title="Desde"
                                />
                                <Input
                                    type="date"
                                    value={hasta}
                                    onChange={(e) => setHasta(e.target.value)}
                                    title="Hasta"
                                />
                            </div>

                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div className="flex items-center gap-2">
                                    <Checkbox
                                        id="solo_vencidas"
                                        checked={soloVencidas}
                                        onCheckedChange={(v) => {
                                            const next = v === true;
                                            setSoloVencidas(next);
                                            aplicar({ soloVencidas: next });
                                        }}
                                    />
                                    <Label
                                        htmlFor="solo_vencidas"
                                        className="cursor-pointer text-sm"
                                    >
                                        Mostrar solo solicitudes vencidas
                                    </Label>
                                </div>
                                <Button type="submit" variant="secondary">
                                    Aplicar filtros
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent className="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Código</TableHead>
                                    <TableHead>Cliente</TableHead>
                                    <TableHead>Producto / Monto</TableHead>
                                    <TableHead>Canal</TableHead>
                                    <TableHead>Estado</TableHead>
                                    <TableHead>SLA</TableHead>
                                    <TableHead>Analista</TableHead>
                                    <TableHead className="text-right">
                                        Detalle
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {solicitudes.data.length === 0 ? (
                                    <TableRow>
                                        <TableCell
                                            colSpan={8}
                                            className="py-8 text-center text-muted-foreground"
                                        >
                                            No hay solicitudes para los filtros
                                            seleccionados.
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    solicitudes.data.map((s) => (
                                        <TableRow
                                            key={s.id}
                                            className={
                                                s.vencida
                                                    ? 'bg-red-50/70 dark:bg-red-950/20'
                                                    : ''
                                            }
                                        >
                                            <TableCell>
                                                <Link
                                                    href={`/solicitudes/${s.id}`}
                                                    className="font-mono text-sm font-semibold text-[#002A8D] hover:underline dark:text-blue-300"
                                                >
                                                    {s.codigo}
                                                </Link>
                                                <div className="text-[11px] text-muted-foreground">
                                                    {s.fecha_registro}
                                                </div>
                                            </TableCell>
                                            <TableCell>
                                                <div className="font-medium">
                                                    {s.cliente?.nombres ?? '—'}
                                                </div>
                                                <div className="font-mono text-xs text-muted-foreground">
                                                    {s.cliente?.tipo_documento}{' '}
                                                    {s.cliente?.documento}
                                                </div>
                                            </TableCell>
                                            <TableCell>
                                                <div className="text-sm font-medium">
                                                    S/{' '}
                                                    {s.monto.toLocaleString(
                                                        'es-PE',
                                                        {
                                                            minimumFractionDigits: 2,
                                                        },
                                                    )}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    {s.producto} ({s.plazo_meses}{' '}
                                                    m)
                                                </div>
                                            </TableCell>
                                            <TableCell>
                                                <Badge variant="outline">
                                                    {s.canal_label}
                                                </Badge>
                                                {s.agencia && (
                                                    <div className="mt-0.5 text-[11px] text-muted-foreground">
                                                        {s.agencia}
                                                    </div>
                                                )}
                                            </TableCell>
                                            <TableCell>
                                                <div className="flex flex-col items-start gap-1">
                                                    <EstadoSolicitudBadge
                                                        estado={s.estado}
                                                        label={s.estado_label}
                                                    />
                                                    {s.aprobacion_automatica && (
                                                        <Badge className="gap-1 bg-emerald-600 text-[10px] text-white">
                                                            <Bot className="size-2.5" />
                                                            Motor BRMS
                                                        </Badge>
                                                    )}
                                                    {s.requiere_senior && (
                                                        <Badge className="bg-[#FF7800] text-[10px] text-white">
                                                            Senior
                                                        </Badge>
                                                    )}
                                                </div>
                                            </TableCell>
                                            <TableCell>
                                                <SlaSemaforo
                                                    estado={s.estado}
                                                    fechaLimiteIso={
                                                        s.fecha_limite
                                                    }
                                                    fechaLimiteTexto={
                                                        s.fecha_limite_texto
                                                    }
                                                    vencida={s.vencida}
                                                    enPlazo={s.en_plazo}
                                                />
                                            </TableCell>
                                            <TableCell className="text-sm">
                                                {s.analista ?? '—'}
                                            </TableCell>
                                            <TableCell className="text-right">
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    asChild
                                                >
                                                    <Link
                                                        href={`/solicitudes/${s.id}`}
                                                    >
                                                        <Eye className="mr-1 size-3.5" />
                                                        Ver
                                                    </Link>
                                                </Button>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                )}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>

                {solicitudes.links.length > 3 && (
                    <div className="flex flex-wrap justify-end gap-1">
                        {solicitudes.links.map((link, idx) => (
                            <Button
                                key={idx}
                                variant={link.active ? 'default' : 'outline'}
                                size="sm"
                                disabled={!link.url}
                                onClick={() =>
                                    link.url && router.visit(link.url)
                                }
                                dangerouslySetInnerHTML={{ __html: link.label }}
                            />
                        ))}
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
