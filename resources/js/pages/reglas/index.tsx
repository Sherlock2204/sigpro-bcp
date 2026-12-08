import { Head, router, useForm, usePage } from '@inertiajs/react';
import {
    FlaskConical,
    Pencil,
    Plus,
    Power,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { DictamenMotor } from '@/components/dictamen-motor';
import type { EvaluacionMotorData } from '@/components/dictamen-motor';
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
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';

type Condicion = {
    id?: number;
    campo: string;
    campo_label?: string;
    operador: string;
    valor: string;
};

type GrupoRegla = {
    grupo: string;
    nombre: string;
    resultado: string;
    resultado_label: string;
    prioridad: number;
    activa: boolean;
    condiciones: Condicion[];
};

type Option = { value: string; label: string; tipo?: string };

type Props = {
    grupos: GrupoRegla[];
    campos: Option[];
    operadores: Option[];
    resultados: Option[];
    canales: Option[];
    productos: { codigo: string; nombre: string }[];
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Panel de control', href: '/dashboard' },
    { title: 'Motor de reglas (BRMS)', href: '/reglas' },
];

const getXsrfToken = (): string => {
    const match = document.cookie
        .split('; ')
        .find((row) => row.startsWith('XSRF-TOKEN='));
    return match ? decodeURIComponent(match.split('=')[1]) : '';
};

export default function ReglasIndex({
    grupos,
    campos,
    operadores,
    resultados,
    canales,
    productos,
}: Props) {
    const { flash } = usePage().props;
    const [modalAbierto, setModalAbierto] = useState(false);
    const [grupoEditando, setGrupoEditando] = useState<string | null>(null);

    const form = useForm({
        grupo: '',
        nombre: '',
        resultado: 'APROBACION_AUTOMATICA',
        prioridad: 60,
        activa: true,
        condiciones: [
            { campo: 'monto', operador: '<=', valor: '5000' },
        ] as { campo: string; operador: string; valor: string }[],
    });

    // Estado del simulador interactivo
    const [sim, setSim] = useState({
        monto: '8000',
        score_crediticio: '780',
        documentos_completos: true,
        ratio_cuota_ingreso: '0.28',
        plazo_meses: '24',
        canal: 'movil',
        producto: productos[0]?.codigo ?? 'PRESTAMO_PERSONAL',
    });
    const [simResultado, setSimResultado] =
        useState<EvaluacionMotorData | null>(null);
    const [probando, setProbando] = useState(false);

    const abrirNueva = () => {
        setGrupoEditando(null);
        form.setData({
            grupo: `R0${grupos.length + 1}`,
            nombre: '',
            resultado: 'APROBACION_AUTOMATICA',
            prioridad: (grupos.length + 1) * 10,
            activa: true,
            condiciones: [{ campo: 'monto', operador: '<=', valor: '5000' }],
        });
        form.clearErrors();
        setModalAbierto(true);
    };

    const abrirEditar = (g: GrupoRegla) => {
        setGrupoEditando(g.grupo);
        form.setData({
            grupo: g.grupo,
            nombre: g.nombre,
            resultado: g.resultado,
            prioridad: g.prioridad,
            activa: g.activa,
            condiciones: g.condiciones.map((c) => ({
                campo: c.campo,
                operador: c.operador,
                valor: c.valor,
            })),
        });
        form.clearErrors();
        setModalAbierto(true);
    };

    const agregarCondicion = () => {
        form.setData('condiciones', [
            ...form.data.condiciones,
            { campo: 'score_crediticio', operador: '>=', valor: '700' },
        ]);
    };

    const quitarCondicion = (idx: number) => {
        if (form.data.condiciones.length <= 1) return;
        form.setData(
            'condiciones',
            form.data.condiciones.filter((_, i) => i !== idx),
        );
    };

    const actualizarCondicion = (
        idx: number,
        key: 'campo' | 'operador' | 'valor',
        value: string,
    ) => {
        const next = form.data.condiciones.map((c, i) =>
            i === idx ? { ...c, [key]: value } : c,
        );
        form.setData('condiciones', next);
    };

    const guardarRegla = (e: FormEvent) => {
        e.preventDefault();
        if (grupoEditando) {
            form.put(`/reglas/${grupoEditando}`, {
                onSuccess: () => setModalAbierto(false),
            });
        } else {
            form.post('/reglas', {
                onSuccess: () => setModalAbierto(false),
            });
        }
    };

    const ejecutarPrueba = async (e: FormEvent) => {
        e.preventDefault();
        setProbando(true);
        try {
            const res = await fetch('/reglas/probar', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': getXsrfToken(),
                },
                body: JSON.stringify({
                    monto: Number(sim.monto),
                    score_crediticio: Number(sim.score_crediticio),
                    documentos_completos: sim.documentos_completos,
                    ratio_cuota_ingreso: Number(sim.ratio_cuota_ingreso),
                    plazo_meses: Number(sim.plazo_meses),
                    canal: sim.canal,
                    producto: sim.producto,
                }),
            });
            if (res.ok) {
                const json = await res.json();
                setSimResultado({
                    resultado: json.resultado,
                    resultado_label: json.resultado_label,
                    reglas_disparadas: {
                        ganadora: json.regla_ganadora,
                        grupos: json.evaluacion_grupos,
                    },
                    contexto: json.contexto,
                });
            }
        } finally {
            setProbando(false);
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Motor de reglas (BRMS)" />

            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Motor de reglas de evaluación (BRMS)
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Se evalúan en orden de prioridad ascendente. Las
                            condiciones dentro del mismo grupo se combinan con{' '}
                            <strong>Y (AND)</strong>. El motor nunca rechaza.
                        </p>
                    </div>
                    <Button
                        onClick={abrirNueva}
                        className="bg-[#002A8D] hover:bg-[#001f6b]"
                    >
                        <Plus className="mr-1.5 size-4" />
                        Nueva regla
                    </Button>
                </div>

                {flash?.success && (
                    <div className="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200">
                        {flash.success}
                    </div>
                )}

                <div className="grid gap-5 lg:grid-cols-12">
                    {/* Listado de grupos de reglas */}
                    <div className="space-y-3 lg:col-span-7">
                        {grupos.map((g) => (
                            <Card
                                key={g.grupo}
                                className={!g.activa ? 'opacity-65' : ''}
                            >
                                <CardHeader className="pb-2">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <Badge className="bg-[#002A8D] text-white">
                                                P{g.prioridad} · {g.grupo}
                                            </Badge>
                                            <Badge variant="secondary">
                                                {g.resultado_label}
                                            </Badge>
                                            {g.activa ? (
                                                <Badge className="bg-emerald-600 text-white">
                                                    Activa
                                                </Badge>
                                            ) : (
                                                <Badge variant="outline">
                                                    Inactiva
                                                </Badge>
                                            )}
                                        </div>
                                        <div className="flex gap-1">
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                onClick={() =>
                                                    router.patch(
                                                        `/reglas/${g.grupo}/toggle`,
                                                        {},
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            >
                                                <Power className="mr-1 size-3.5" />
                                                {g.activa
                                                    ? 'Desactivar'
                                                    : 'Activar'}
                                            </Button>
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                onClick={() => abrirEditar(g)}
                                            >
                                                <Pencil className="size-3.5" />
                                            </Button>
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                onClick={() =>
                                                    router.delete(
                                                        `/reglas/${g.grupo}`,
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            >
                                                <Trash2 className="size-3.5 text-destructive" />
                                            </Button>
                                        </div>
                                    </div>
                                    <CardTitle className="mt-1 text-base">
                                        {g.nombre}
                                    </CardTitle>
                                </CardHeader>
                                <CardContent>
                                    <div className="flex flex-wrap items-center gap-2 text-xs">
                                        {g.condiciones.map((c, idx) => (
                                            <div
                                                key={idx}
                                                className="flex items-center gap-2"
                                            >
                                                {idx > 0 && (
                                                    <span className="font-bold text-[#FF7800]">
                                                        Y
                                                    </span>
                                                )}
                                                <span className="rounded-md border bg-muted/50 px-2 py-1 font-mono">
                                                    {c.campo_label ?? c.campo}{' '}
                                                    {c.operador} {c.valor}
                                                </span>
                                            </div>
                                        ))}
                                    </div>
                                </CardContent>
                            </Card>
                        ))}
                    </div>

                    {/* Simulador / Probar motor */}
                    <div className="space-y-4 lg:col-span-5">
                        <Card>
                            <CardHeader>
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <FlaskConical className="size-4 text-[#FF7800]" />
                                    Probar motor de reglas
                                </CardTitle>
                                <CardDescription>
                                    Simula una solicitud contra las reglas
                                    activas actuales sin modificar la base de
                                    datos.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <form
                                    onSubmit={ejecutarPrueba}
                                    className="space-y-3"
                                >
                                    <div className="grid grid-cols-2 gap-3">
                                        <div className="space-y-1">
                                            <Label>Monto (S/)</Label>
                                            <Input
                                                type="number"
                                                value={sim.monto}
                                                onChange={(e) =>
                                                    setSim({
                                                        ...sim,
                                                        monto: e.target.value,
                                                    })
                                                }
                                            />
                                        </div>
                                        <div className="space-y-1">
                                            <Label>Score crediticio</Label>
                                            <Input
                                                type="number"
                                                value={sim.score_crediticio}
                                                onChange={(e) =>
                                                    setSim({
                                                        ...sim,
                                                        score_crediticio:
                                                            e.target.value,
                                                    })
                                                }
                                            />
                                        </div>
                                    </div>

                                    <div className="grid grid-cols-2 gap-3">
                                        <div className="space-y-1">
                                            <Label>Ratio cuota/ingreso</Label>
                                            <Input
                                                type="number"
                                                step="0.01"
                                                value={sim.ratio_cuota_ingreso}
                                                onChange={(e) =>
                                                    setSim({
                                                        ...sim,
                                                        ratio_cuota_ingreso:
                                                            e.target.value,
                                                    })
                                                }
                                            />
                                        </div>
                                        <div className="space-y-1">
                                            <Label>Plazo (meses)</Label>
                                            <Input
                                                type="number"
                                                value={sim.plazo_meses}
                                                onChange={(e) =>
                                                    setSim({
                                                        ...sim,
                                                        plazo_meses:
                                                            e.target.value,
                                                    })
                                                }
                                            />
                                        </div>
                                    </div>

                                    <div className="grid grid-cols-2 gap-3">
                                        <div className="space-y-1">
                                            <Label>Canal</Label>
                                            <Select
                                                value={sim.canal}
                                                onValueChange={(v) =>
                                                    setSim({ ...sim, canal: v })
                                                }
                                            >
                                                <SelectTrigger>
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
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
                                        <div className="space-y-1">
                                            <Label>Producto</Label>
                                            <Select
                                                value={sim.producto}
                                                onValueChange={(v) =>
                                                    setSim({
                                                        ...sim,
                                                        producto: v,
                                                    })
                                                }
                                            >
                                                <SelectTrigger>
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {productos.map((p) => (
                                                        <SelectItem
                                                            key={p.codigo}
                                                            value={p.codigo}
                                                        >
                                                            {p.nombre}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                        </div>
                                    </div>

                                    <div className="flex items-center gap-2">
                                        <Checkbox
                                            id="sim_docs"
                                            checked={sim.documentos_completos}
                                            onCheckedChange={(v) =>
                                                setSim({
                                                    ...sim,
                                                    documentos_completos:
                                                        v === true,
                                                })
                                            }
                                        />
                                        <Label htmlFor="sim_docs">
                                            Documentos completos
                                        </Label>
                                    </div>

                                    <Button
                                        type="submit"
                                        disabled={probando}
                                        className="w-full bg-[#FF7800] text-white hover:bg-[#e56c00]"
                                    >
                                        {probando
                                            ? 'Evaluando...'
                                            : 'Simular evaluación'}
                                    </Button>
                                </form>
                            </CardContent>
                        </Card>

                        {simResultado && (
                            <DictamenMotor evaluacion={simResultado} />
                        )}
                    </div>
                </div>
            </div>

            {/* Modal Crear/Editar Regla */}
            <Dialog open={modalAbierto} onOpenChange={setModalAbierto}>
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>
                            {grupoEditando
                                ? `Editar regla ${grupoEditando}`
                                : 'Nueva regla de evaluación'}
                        </DialogTitle>
                        <DialogDescription>
                            Agrupa una o más condiciones que deben cumplirse en
                            simultáneo (Y / AND).
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={guardarRegla} className="space-y-4">
                        <div className="grid gap-3 sm:grid-cols-4">
                            <div className="space-y-1">
                                <Label>Código grupo</Label>
                                <Input
                                    value={form.data.grupo}
                                    onChange={(e) =>
                                        form.setData('grupo', e.target.value)
                                    }
                                    required
                                />
                                <InputError message={form.errors.grupo} />
                            </div>
                            <div className="space-y-1 sm:col-span-2">
                                <Label>Nombre descriptivo</Label>
                                <Input
                                    value={form.data.nombre}
                                    onChange={(e) =>
                                        form.setData('nombre', e.target.value)
                                    }
                                    required
                                />
                                <InputError message={form.errors.nombre} />
                            </div>
                            <div className="space-y-1">
                                <Label>Prioridad</Label>
                                <Input
                                    type="number"
                                    min={1}
                                    value={form.data.prioridad}
                                    onChange={(e) =>
                                        form.setData(
                                            'prioridad',
                                            Number(e.target.value),
                                        )
                                    }
                                    required
                                />
                            </div>
                        </div>

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1">
                                <Label>Resultado si se cumple</Label>
                                <Select
                                    value={form.data.resultado}
                                    onValueChange={(v) =>
                                        form.setData('resultado', v)
                                    }
                                >
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {resultados.map((r) => (
                                            <SelectItem
                                                key={r.value}
                                                value={r.value}
                                            >
                                                {r.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="flex items-end pb-2">
                                <div className="flex items-center gap-2">
                                    <Checkbox
                                        id="regla_activa"
                                        checked={form.data.activa}
                                        onCheckedChange={(v) =>
                                            form.setData('activa', v === true)
                                        }
                                    />
                                    <Label htmlFor="regla_activa">
                                        Regla activa
                                    </Label>
                                </div>
                            </div>
                        </div>

                        <div className="space-y-2">
                            <div className="flex items-center justify-between">
                                <Label>Condiciones (unidas con Y)</Label>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={agregarCondicion}
                                >
                                    <Plus className="mr-1 size-3.5" />
                                    Agregar condición
                                </Button>
                            </div>

                            {form.data.condiciones.map((c, idx) => (
                                <div
                                    key={idx}
                                    className="grid items-center gap-2 sm:grid-cols-12"
                                >
                                    <div className="sm:col-span-5">
                                        <Select
                                            value={c.campo}
                                            onValueChange={(v) =>
                                                actualizarCondicion(
                                                    idx,
                                                    'campo',
                                                    v,
                                                )
                                            }
                                        >
                                            <SelectTrigger>
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {campos.map((op) => (
                                                    <SelectItem
                                                        key={op.value}
                                                        value={op.value}
                                                    >
                                                        {op.label}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                    </div>
                                    <div className="sm:col-span-3">
                                        <Select
                                            value={c.operador}
                                            onValueChange={(v) =>
                                                actualizarCondicion(
                                                    idx,
                                                    'operador',
                                                    v,
                                                )
                                            }
                                        >
                                            <SelectTrigger>
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {operadores.map((op) => (
                                                    <SelectItem
                                                        key={op.value}
                                                        value={op.value}
                                                    >
                                                        {op.value}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                    </div>
                                    <div className="sm:col-span-3">
                                        <Input
                                            value={c.valor}
                                            onChange={(e) =>
                                                actualizarCondicion(
                                                    idx,
                                                    'valor',
                                                    e.target.value,
                                                )
                                            }
                                            placeholder="Valor"
                                            required
                                        />
                                    </div>
                                    <div className="flex justify-end sm:col-span-1">
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            disabled={
                                                form.data.condiciones.length <=
                                                1
                                            }
                                            onClick={() => quitarCondicion(idx)}
                                        >
                                            <Trash2 className="size-3.5 text-destructive" />
                                        </Button>
                                    </div>
                                </div>
                            ))}
                        </div>

                        <div className="flex justify-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setModalAbierto(false)}
                            >
                                Cancelar
                            </Button>
                            <Button
                                type="submit"
                                disabled={form.processing}
                                className="bg-[#002A8D] hover:bg-[#001f6b]"
                            >
                                Guardar regla
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
