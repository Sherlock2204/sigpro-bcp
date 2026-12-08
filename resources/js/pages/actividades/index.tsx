import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    Play,
    Plus,
    UserCog,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { EstadoActividadBadge } from '@/components/estado-badge';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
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
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';

type ActividadRow = {
    id: number;
    solicitud_id: number;
    solicitud_codigo: string | null;
    tipo: string;
    tipo_label: string;
    titulo: string;
    responsable_id: number | null;
    responsable: string;
    estado: string;
    estado_label: string;
    fecha_limite: string;
    fecha_limite_input: string | null;
    vencida: boolean;
    horas_atraso: number;
    completada_en: string | null;
    observacion: string | null;
    puede_gestionar: boolean;
};

type Props = {
    actividades: {
        data: ActividadRow[];
        links: { url: string | null; label: string; active: boolean }[];
        total: number;
    };
    totalVencidas: number;
    puedeVerTodas: boolean;
    puedeReasignar: boolean;
    filtros: {
        ambito: string;
        tipo: string;
        estado: string;
        responsable_id: string;
        desde: string;
        hasta: string;
        solo_vencidas: boolean;
    };
    tipos: { value: string; label: string }[];
    estados: { value: string; label: string }[];
    responsables: { id: number; name: string }[];
    solicitudesActivas: { id: number; codigo: string }[];
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Panel de control', href: '/dashboard' },
    { title: 'Actividades', href: '/actividades' },
];

export default function ActividadesIndex({
    actividades,
    totalVencidas,
    puedeVerTodas,
    puedeReasignar,
    filtros,
    tipos,
    estados,
    responsables,
    solicitudesActivas,
}: Props) {
    const { flash } = usePage().props;

    const [ambito, setAmbito] = useState(filtros.ambito || 'mias');
    const [tipo, setTipo] = useState(filtros.tipo || 'todos');
    const [estado, setEstado] = useState(filtros.estado || 'todos');
    const [responsableId, setResponsableId] = useState(
        filtros.responsable_id || 'todos',
    );
    const [soloVencidas, setSoloVencidas] = useState(
        Boolean(filtros.solo_vencidas),
    );

    const [completarTarget, setCompletarTarget] = useState<ActividadRow | null>(
        null,
    );
    const [reasignarTarget, setReasignarTarget] = useState<ActividadRow | null>(
        null,
    );
    const [crearAbierto, setCrearAbierto] = useState(false);

    const completarForm = useForm({ observacion: '' });
    const reasignarForm = useForm({ responsable_id: '', fecha_limite: '' });
    const crearForm = useForm({
        solicitud_id: solicitudesActivas[0]
            ? String(solicitudesActivas[0].id)
            : '',
        tipo: 'evaluar',
        titulo: '',
        responsable_id: responsables[0] ? String(responsables[0].id) : '',
        fecha_limite: '',
    });

    const aplicar = (
        overrides?: Partial<{
            ambito: string;
            tipo: string;
            estado: string;
            responsableId: string;
            soloVencidas: boolean;
        }>,
    ) => {
        const params: Record<string, string | boolean> = {
            ambito: overrides?.ambito ?? ambito,
        };
        const t = overrides?.tipo ?? tipo;
        const e = overrides?.estado ?? estado;
        const r = overrides?.responsableId ?? responsableId;
        const v = overrides?.soloVencidas ?? soloVencidas;

        if (t !== 'todos') params.tipo = t;
        if (e !== 'todos') params.estado = e;
        if (r !== 'todos') params.responsable_id = r;
        if (v) params.solo_vencidas = true;

        router.get('/actividades', params, {
            preserveState: true,
            replace: true,
        });
    };

    const abrirCompletar = (a: ActividadRow) => {
        setCompletarTarget(a);
        completarForm.setData({ observacion: '' });
    };

    const confirmarCompletar = (e: FormEvent) => {
        e.preventDefault();
        if (!completarTarget) return;
        completarForm.patch(`/actividades/${completarTarget.id}/completar`, {
            onSuccess: () => setCompletarTarget(null),
        });
    };

    const abrirReasignar = (a: ActividadRow) => {
        setReasignarTarget(a);
        reasignarForm.setData({
            responsable_id: a.responsable_id ? String(a.responsable_id) : '',
            fecha_limite: a.fecha_limite_input ?? '',
        });
    };

    const confirmarReasignar = (e: FormEvent) => {
        e.preventDefault();
        if (!reasignarTarget) return;
        reasignarForm.patch(`/actividades/${reasignarTarget.id}/reasignar`, {
            onSuccess: () => setReasignarTarget(null),
        });
    };

    const guardarNueva = (e: FormEvent) => {
        e.preventDefault();
        crearForm.post('/actividades', {
            onSuccess: () => {
                setCrearAbierto(false);
                crearForm.reset('titulo');
            },
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Gestión de actividades" />

            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Gestión de actividades y SLA
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Tareas operativas vinculadas a cada solicitud con
                            responsable, fecha límite y alerta de vencimiento.
                        </p>
                    </div>
                    <div className="flex items-center gap-2">
                        {totalVencidas > 0 && (
                            <Badge variant="destructive" className="gap-1 py-1">
                                <AlertTriangle className="size-3.5" />
                                {totalVencidas} vencida
                                {totalVencidas === 1 ? '' : 's'}
                            </Badge>
                        )}
                        {puedeReasignar && solicitudesActivas.length > 0 && (
                            <Button
                                onClick={() => setCrearAbierto(true)}
                                className="bg-[#002A8D] hover:bg-[#001f6b]"
                            >
                                <Plus className="mr-1.5 size-4" />
                                Nueva actividad
                            </Button>
                        )}
                    </div>
                </div>

                {flash?.success && (
                    <div className="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200">
                        {flash.success}
                    </div>
                )}

                {puedeVerTodas && (
                    <Tabs
                        value={ambito}
                        onValueChange={(v) => {
                            setAmbito(v);
                            aplicar({ ambito: v });
                        }}
                    >
                        <TabsList>
                            <TabsTrigger value="mias">Mis tareas</TabsTrigger>
                            <TabsTrigger value="todas">
                                Todas las actividades
                            </TabsTrigger>
                        </TabsList>
                    </Tabs>
                )}

                <Card>
                    <CardContent className="pt-6">
                        <div className="grid gap-3 md:grid-cols-4">
                            <Select
                                value={tipo}
                                onValueChange={(v) => {
                                    setTipo(v);
                                    aplicar({ tipo: v });
                                }}
                            >
                                <SelectTrigger>
                                    <SelectValue placeholder="Tipo de tarea" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="todos">
                                        Todos los tipos
                                    </SelectItem>
                                    {tipos.map((t) => (
                                        <SelectItem
                                            key={t.value}
                                            value={t.value}
                                        >
                                            {t.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>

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

                            {puedeVerTodas && (
                                <Select
                                    value={responsableId}
                                    onValueChange={(v) => {
                                        setResponsableId(v);
                                        aplicar({ responsableId: v });
                                    }}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Responsable" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="todos">
                                            Todos los responsables
                                        </SelectItem>
                                        {responsables.map((r) => (
                                            <SelectItem
                                                key={r.id}
                                                value={String(r.id)}
                                            >
                                                {r.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            )}

                            <div className="flex items-center gap-2">
                                <Checkbox
                                    id="act_vencidas"
                                    checked={soloVencidas}
                                    onCheckedChange={(v) => {
                                        const next = v === true;
                                        setSoloVencidas(next);
                                        aplicar({ soloVencidas: next });
                                    }}
                                />
                                <Label
                                    htmlFor="act_vencidas"
                                    className="cursor-pointer text-sm"
                                >
                                    Solo vencidas
                                </Label>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent className="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Actividad</TableHead>
                                    <TableHead>Solicitud</TableHead>
                                    <TableHead>Responsable</TableHead>
                                    <TableHead>Fecha límite</TableHead>
                                    <TableHead>Estado</TableHead>
                                    <TableHead className="text-right">
                                        Acciones
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {actividades.data.length === 0 ? (
                                    <TableRow>
                                        <TableCell
                                            colSpan={6}
                                            className="py-8 text-center text-muted-foreground"
                                        >
                                            No hay actividades para mostrar.
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    actividades.data.map((a) => (
                                        <TableRow
                                            key={a.id}
                                            className={
                                                a.vencida
                                                    ? 'bg-red-50/80 dark:bg-red-950/25'
                                                    : ''
                                            }
                                        >
                                            <TableCell>
                                                <div className="font-medium">
                                                    {a.titulo}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    {a.tipo_label}
                                                    {a.observacion
                                                        ? ` · ${a.observacion}`
                                                        : ''}
                                                </div>
                                            </TableCell>
                                            <TableCell>
                                                {a.solicitud_codigo ? (
                                                    <Link
                                                        href={`/solicitudes/${a.solicitud_id}`}
                                                        className="font-mono text-sm font-medium text-[#002A8D] hover:underline dark:text-blue-300"
                                                    >
                                                        {a.solicitud_codigo}
                                                    </Link>
                                                ) : (
                                                    '—'
                                                )}
                                            </TableCell>
                                            <TableCell className="text-sm">
                                                {a.responsable}
                                            </TableCell>
                                            <TableCell>
                                                <div className="text-sm">
                                                    {a.fecha_limite}
                                                </div>
                                                {a.vencida && (
                                                    <Badge
                                                        variant="destructive"
                                                        className="mt-1 text-[10px]"
                                                    >
                                                        Vencida (hace{' '}
                                                        {a.horas_atraso} h)
                                                    </Badge>
                                                )}
                                            </TableCell>
                                            <TableCell>
                                                <EstadoActividadBadge
                                                    estado={a.estado}
                                                    label={a.estado_label}
                                                />
                                            </TableCell>
                                            <TableCell className="text-right">
                                                <div className="flex justify-end gap-1">
                                                    {a.puede_gestionar &&
                                                        a.estado ===
                                                            'pendiente' && (
                                                            <Button
                                                                variant="outline"
                                                                size="sm"
                                                                onClick={() =>
                                                                    router.patch(
                                                                        `/actividades/${a.id}/iniciar`,
                                                                        {},
                                                                        {
                                                                            preserveScroll: true,
                                                                        },
                                                                    )
                                                                }
                                                            >
                                                                <Play className="mr-1 size-3" />
                                                                Iniciar
                                                            </Button>
                                                        )}
                                                    {a.puede_gestionar && (
                                                        <Button
                                                            variant="outline"
                                                            size="sm"
                                                            onClick={() =>
                                                                abrirCompletar(
                                                                    a,
                                                                )
                                                            }
                                                        >
                                                            <CheckCircle2 className="mr-1 size-3 text-emerald-600" />
                                                            Completar
                                                        </Button>
                                                    )}
                                                    {puedeReasignar && (
                                                        <Button
                                                            variant="ghost"
                                                            size="sm"
                                                            onClick={() =>
                                                                abrirReasignar(
                                                                    a,
                                                                )
                                                            }
                                                            title="Reasignar"
                                                        >
                                                            <UserCog className="size-3.5" />
                                                        </Button>
                                                    )}
                                                </div>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                )}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>

                {actividades.links.length > 3 && (
                    <div className="flex flex-wrap justify-end gap-1">
                        {actividades.links.map((link, idx) => (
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

            {/* Modal Completar */}
            <Dialog
                open={completarTarget !== null}
                onOpenChange={(o) => !o && setCompletarTarget(null)}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Completar actividad</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={confirmarCompletar} className="space-y-3">
                        <p className="text-sm text-muted-foreground">
                            {completarTarget?.titulo}
                        </p>
                        <div className="space-y-1">
                            <Label htmlFor="obs_act">
                                Observación (opcional)
                            </Label>
                            <Textarea
                                id="obs_act"
                                rows={3}
                                value={completarForm.data.observacion}
                                onChange={(e) =>
                                    completarForm.setData(
                                        'observacion',
                                        e.target.value,
                                    )
                                }
                            />
                        </div>
                        <div className="flex justify-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setCompletarTarget(null)}
                            >
                                Cancelar
                            </Button>
                            <Button
                                type="submit"
                                disabled={completarForm.processing}
                                className="bg-emerald-700 hover:bg-emerald-800"
                            >
                                Confirmar cierre
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Modal Reasignar */}
            <Dialog
                open={reasignarTarget !== null}
                onOpenChange={(o) => !o && setReasignarTarget(null)}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Reasignar actividad</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={confirmarReasignar} className="space-y-3">
                        <div className="space-y-1">
                            <Label>Responsable</Label>
                            <Select
                                value={reasignarForm.data.responsable_id}
                                onValueChange={(v) =>
                                    reasignarForm.setData('responsable_id', v)
                                }
                            >
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {responsables.map((r) => (
                                        <SelectItem
                                            key={r.id}
                                            value={String(r.id)}
                                        >
                                            {r.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        <div className="space-y-1">
                            <Label>Nueva fecha límite</Label>
                            <Input
                                type="datetime-local"
                                value={reasignarForm.data.fecha_limite}
                                onChange={(e) =>
                                    reasignarForm.setData(
                                        'fecha_limite',
                                        e.target.value,
                                    )
                                }
                                required
                            />
                        </div>
                        <div className="flex justify-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setReasignarTarget(null)}
                            >
                                Cancelar
                            </Button>
                            <Button
                                type="submit"
                                disabled={reasignarForm.processing}
                                className="bg-[#002A8D] hover:bg-[#001f6b]"
                            >
                                Guardar
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Modal Nueva Actividad Manual (Supervisor) */}
            <Dialog open={crearAbierto} onOpenChange={setCrearAbierto}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Crear actividad manual</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={guardarNueva} className="space-y-3">
                        <div className="space-y-1">
                            <Label>Solicitud</Label>
                            <Select
                                value={crearForm.data.solicitud_id}
                                onValueChange={(v) =>
                                    crearForm.setData('solicitud_id', v)
                                }
                            >
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {solicitudesActivas.map((s) => (
                                        <SelectItem
                                            key={s.id}
                                            value={String(s.id)}
                                        >
                                            {s.codigo}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1">
                                <Label>Tipo</Label>
                                <Select
                                    value={crearForm.data.tipo}
                                    onValueChange={(v) =>
                                        crearForm.setData('tipo', v)
                                    }
                                >
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {tipos.map((t) => (
                                            <SelectItem
                                                key={t.value}
                                                value={t.value}
                                            >
                                                {t.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="space-y-1">
                                <Label>Responsable</Label>
                                <Select
                                    value={crearForm.data.responsable_id}
                                    onValueChange={(v) =>
                                        crearForm.setData('responsable_id', v)
                                    }
                                >
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {responsables.map((r) => (
                                            <SelectItem
                                                key={r.id}
                                                value={String(r.id)}
                                            >
                                                {r.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>
                        <div className="space-y-1">
                            <Label>Título</Label>
                            <Input
                                value={crearForm.data.titulo}
                                onChange={(e) =>
                                    crearForm.setData('titulo', e.target.value)
                                }
                                required
                            />
                            <InputError message={crearForm.errors.titulo} />
                        </div>
                        <div className="space-y-1">
                            <Label>Fecha límite</Label>
                            <Input
                                type="datetime-local"
                                value={crearForm.data.fecha_limite}
                                onChange={(e) =>
                                    crearForm.setData(
                                        'fecha_limite',
                                        e.target.value,
                                    )
                                }
                                required
                            />
                            <InputError
                                message={crearForm.errors.fecha_limite}
                            />
                        </div>
                        <div className="flex justify-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setCrearAbierto(false)}
                            >
                                Cancelar
                            </Button>
                            <Button
                                type="submit"
                                disabled={crearForm.processing}
                                className="bg-[#002A8D] hover:bg-[#001f6b]"
                            >
                                Crear actividad
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
