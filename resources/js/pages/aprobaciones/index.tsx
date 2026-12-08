import { Head, Link, router, usePage } from '@inertiajs/react';
import { Scale } from 'lucide-react';
import { useState } from 'react';
import { EstadoSolicitudBadge } from '@/components/estado-badge';
import { SlaSemaforo } from '@/components/sla-semaforo';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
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
import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';

type BandejaRow = {
    id: number;
    codigo: string;
    cliente: {
        tipo_documento: string;
        documento: string;
        nombres: string;
    } | null;
    producto: string | null;
    canal_label: string;
    agencia: string | null;
    analista: string | null;
    monto: number;
    plazo_meses: number;
    score_consultado: number | null;
    estado: string;
    estado_label: string;
    resultado_motor: string | null;
    resultado_motor_label: string | null;
    requiere_senior: boolean;
    fecha_registro: string;
    fecha_limite: string | null;
    fecha_limite_texto: string | null;
    vencida: boolean;
    puede_decidir: boolean;
};

type Props = {
    solicitudes: {
        data: BandejaRow[];
        links: { url: string | null; label: string; active: boolean }[];
        total: number;
    };
    esSupervisor: boolean;
    esSenior: boolean;
    filtros: {
        estado: string;
        solo_senior: boolean;
        solo_vencidas: boolean;
    };
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Panel de control', href: '/dashboard' },
    { title: 'Bandeja de aprobaciones', href: '/aprobaciones' },
];

export default function AprobacionesIndex({
    solicitudes,
    esSupervisor,
    esSenior,
    filtros,
}: Props) {
    const { flash } = usePage().props;
    const [estado, setEstado] = useState(filtros.estado || 'todos');
    const [soloSenior, setSoloSenior] = useState(Boolean(filtros.solo_senior));
    const [soloVencidas, setSoloVencidas] = useState(
        Boolean(filtros.solo_vencidas),
    );

    const aplicar = (
        next?: Partial<{
            estado: string;
            soloSenior: boolean;
            soloVencidas: boolean;
        }>,
    ) => {
        const params: Record<string, string | boolean> = {};
        const e = next?.estado ?? estado;
        const s = next?.soloSenior ?? soloSenior;
        const v = next?.soloVencidas ?? soloVencidas;

        if (e !== 'todos') params.estado = e;
        if (s) params.solo_senior = true;
        if (v) params.solo_vencidas = true;

        router.get('/aprobaciones', params, {
            preserveState: true,
            replace: true,
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Bandeja de aprobaciones" />

            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Bandeja de aprobaciones
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {esSupervisor
                                ? 'Vista de supervisión: todas las solicitudes pendientes ordenadas por vencimiento SLA.'
                                : 'Solicitudes asignadas a tu bandeja ordenadas por vencimiento SLA.'}{' '}
                            ({solicitudes.total} pendientes)
                        </p>
                    </div>
                    {esSenior && (
                        <Badge className="bg-[#FF7800] text-white">
                            Habilitado para montos altos (&gt; S/ 20,000)
                        </Badge>
                    )}
                </div>

                {flash?.success && (
                    <div className="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200">
                        {flash.success}
                    </div>
                )}

                <Card>
                    <CardContent className="flex flex-wrap items-center gap-4 pt-6">
                        <div className="w-52">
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
                                        En evaluación y Subsanadas
                                    </SelectItem>
                                    <SelectItem value="en_evaluacion">
                                        Solo En evaluación
                                    </SelectItem>
                                    <SelectItem value="subsanada">
                                        Solo Subsanadas
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="b_senior"
                                checked={soloSenior}
                                onCheckedChange={(v) => {
                                    const next = v === true;
                                    setSoloSenior(next);
                                    aplicar({ soloSenior: next });
                                }}
                            />
                            <Label htmlFor="b_senior" className="cursor-pointer">
                                Solo monto alto (Senior)
                            </Label>
                        </div>

                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="b_venc"
                                checked={soloVencidas}
                                onCheckedChange={(v) => {
                                    const next = v === true;
                                    setSoloVencidas(next);
                                    aplicar({ soloVencidas: next });
                                }}
                            />
                            <Label htmlFor="b_venc" className="cursor-pointer">
                                Solo vencidas
                            </Label>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent className="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Solicitud</TableHead>
                                    <TableHead>Cliente</TableHead>
                                    <TableHead>Monto / Score</TableHead>
                                    <TableHead>Pre-evaluación BRMS</TableHead>
                                    <TableHead>Estado</TableHead>
                                    <TableHead>SLA</TableHead>
                                    <TableHead className="text-right">
                                        Acción
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {solicitudes.data.length === 0 ? (
                                    <TableRow>
                                        <TableCell
                                            colSpan={7}
                                            className="py-8 text-center text-muted-foreground"
                                        >
                                            No hay solicitudes pendientes en la
                                            bandeja.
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
                                                <div className="font-mono text-sm font-semibold">
                                                    {s.codigo}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    {s.producto} ·{' '}
                                                    {s.canal_label}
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
                                                <div className="font-medium">
                                                    S/{' '}
                                                    {s.monto.toLocaleString(
                                                        'es-PE',
                                                        {
                                                            minimumFractionDigits: 2,
                                                        },
                                                    )}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    Score:{' '}
                                                    {s.score_consultado ?? '—'}{' '}
                                                    · {s.plazo_meses} m
                                                </div>
                                            </TableCell>
                                            <TableCell>
                                                <div className="flex flex-col items-start gap-1">
                                                    <Badge variant="outline">
                                                        {s.resultado_motor_label ??
                                                            'Evaluación manual'}
                                                    </Badge>
                                                    {s.requiere_senior && (
                                                        <Badge className="bg-[#FF7800] text-[10px] text-white">
                                                            Senior
                                                        </Badge>
                                                    )}
                                                </div>
                                            </TableCell>
                                            <TableCell>
                                                <EstadoSolicitudBadge
                                                    estado={s.estado}
                                                    label={s.estado_label}
                                                />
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
                                                />
                                            </TableCell>
                                            <TableCell className="text-right">
                                                {s.puede_decidir ? (
                                                    <Button
                                                        size="sm"
                                                        asChild
                                                        className="bg-[#002A8D] hover:bg-[#001f6b]"
                                                    >
                                                        <Link
                                                            href={`/aprobaciones/${s.id}`}
                                                        >
                                                            <Scale className="mr-1.5 size-3.5" />
                                                            Dictaminar
                                                        </Link>
                                                    </Button>
                                                ) : (
                                                    <Badge variant="outline">
                                                        Requiere Senior
                                                    </Badge>
                                                )}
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
