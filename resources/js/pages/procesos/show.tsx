import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import {
    ArrowLeft,
    Bot,
    Clock,
    Download,
    Pencil,
    Plus,
    Trash2,
    User as UserIcon,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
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
import { Textarea } from '@/components/ui/textarea';
import { usePermissions } from '@/hooks/use-permissions';
import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';

type Paso = {
    id: number;
    orden: number;
    nombre: string;
    descripcion: string | null;
    rol_responsable: string;
    entradas: string | null;
    salidas: string | null;
    sla_horas: number;
    automatizado: boolean;
    situacion_as_is: string | null;
    mejora_to_be: string | null;
};

type ProcesoDetalle = {
    id: number;
    codigo: string;
    nombre: string;
    categoria: string | null;
    dominio_togaf: string;
    objetivo: string;
    descripcion: string | null;
    responsable: string | null;
    version: string;
    estado: string;
    tiene_documento: boolean;
    documento_nombre: string | null;
    pasos: Paso[];
};

export default function ProcesoShow({ proceso }: { proceso: ProcesoDetalle }) {
    const { flash } = usePage().props;
    const { can } = usePermissions();
    const puedeGestionar = can('procesos.gestionar');

    const [modalAbierto, setModalAbierto] = useState(false);
    const [pasoEditando, setPasoEditando] = useState<Paso | null>(null);

    const form = useForm({
        orden: proceso.pasos.length + 1,
        nombre: '',
        descripcion: '',
        rol_responsable: '',
        entradas: '',
        salidas: '',
        sla_horas: 4,
        automatizado: false,
        situacion_as_is: '',
        mejora_to_be: '',
    });

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Panel de control', href: '/dashboard' },
        { title: 'Procesos', href: '/procesos' },
        { title: proceso.codigo, href: `/procesos/${proceso.id}` },
    ];

    const abrirNuevoPaso = () => {
        setPasoEditando(null);
        form.setData({
            orden: proceso.pasos.length + 1,
            nombre: '',
            descripcion: '',
            rol_responsable: '',
            entradas: '',
            salidas: '',
            sla_horas: 4,
            automatizado: false,
            situacion_as_is: '',
            mejora_to_be: '',
        });
        form.clearErrors();
        setModalAbierto(true);
    };

    const abrirEditarPaso = (paso: Paso) => {
        setPasoEditando(paso);
        form.setData({
            orden: paso.orden,
            nombre: paso.nombre,
            descripcion: paso.descripcion ?? '',
            rol_responsable: paso.rol_responsable,
            entradas: paso.entradas ?? '',
            salidas: paso.salidas ?? '',
            sla_horas: paso.sla_horas,
            automatizado: paso.automatizado,
            situacion_as_is: paso.situacion_as_is ?? '',
            mejora_to_be: paso.mejora_to_be ?? '',
        });
        form.clearErrors();
        setModalAbierto(true);
    };

    const guardarPaso = (e: FormEvent) => {
        e.preventDefault();
        if (pasoEditando) {
            form.put(`/procesos/${proceso.id}/pasos/${pasoEditando.id}`, {
                onSuccess: () => setModalAbierto(false),
            });
        } else {
            form.post(`/procesos/${proceso.id}/pasos`, {
                onSuccess: () => setModalAbierto(false),
            });
        }
    };

    const eliminarPaso = (paso: Paso) => {
        router.delete(`/procesos/${proceso.id}/pasos/${paso.id}`, {
            preserveScroll: true,
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`${proceso.codigo} — ${proceso.nombre}`} />

            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <Button variant="ghost" size="sm" asChild>
                        <Link href="/procesos">
                            <ArrowLeft className="mr-1.5 size-4" />
                            Volver a procesos
                        </Link>
                    </Button>
                    <div className="flex flex-wrap gap-2">
                        {proceso.tiene_documento && (
                            <Button variant="outline" size="sm" asChild>
                                <a href={`/procesos/${proceso.id}/documento`}>
                                    <Download className="mr-1.5 size-4" />
                                    Descargar documentación
                                </a>
                            </Button>
                        )}
                        {puedeGestionar && (
                            <>
                                <Button variant="outline" size="sm" asChild>
                                    <Link href={`/procesos/${proceso.id}/edit`}>
                                        <Pencil className="mr-1.5 size-4" />
                                        Editar ficha
                                    </Link>
                                </Button>
                                <Button
                                    size="sm"
                                    onClick={abrirNuevoPaso}
                                    className="bg-[#002A8D] hover:bg-[#001f6b]"
                                >
                                    <Plus className="mr-1.5 size-4" />
                                    Agregar paso
                                </Button>
                            </>
                        )}
                    </div>
                </div>

                {flash?.success && (
                    <div className="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200">
                        {flash.success}
                    </div>
                )}

                <Card>
                    <CardHeader>
                        <div className="flex flex-wrap items-center gap-2">
                            <Badge className="bg-[#002A8D] text-white">
                                {proceso.codigo}
                            </Badge>
                            <Badge variant="outline">
                                Dominio TOGAF: {proceso.dominio_togaf}
                            </Badge>
                            <Badge variant="secondary">
                                {proceso.categoria ?? 'Sin categoría'}
                            </Badge>
                            <Badge variant="outline">
                                Versión {proceso.version}
                            </Badge>
                        </div>
                        <CardTitle className="mt-2 text-2xl">
                            {proceso.nombre}
                        </CardTitle>
                        <CardDescription className="text-sm">
                            {proceso.objetivo}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {proceso.descripcion && (
                            <p className="text-sm text-muted-foreground">
                                {proceso.descripcion}
                            </p>
                        )}
                        <div className="flex flex-wrap gap-6 text-xs text-muted-foreground">
                            <span>
                                Responsable:{' '}
                                <strong className="text-foreground">
                                    {proceso.responsable ?? 'Sin asignar'}
                                </strong>
                            </span>
                            <span>
                                Estado:{' '}
                                <strong className="text-foreground">
                                    {proceso.estado === 'vigente'
                                        ? 'Vigente'
                                        : 'En revisión'}
                                </strong>
                            </span>
                            <span>
                                Total de pasos:{' '}
                                <strong className="text-foreground">
                                    {proceso.pasos.length}
                                </strong>
                            </span>
                        </div>
                    </CardContent>
                </Card>

                <div className="space-y-3">
                    <h2 className="text-lg font-semibold tracking-tight">
                        Flujo documentado paso a paso (AS-IS vs. TO-BE)
                    </h2>

                    {proceso.pasos.length === 0 ? (
                        <Card>
                            <CardContent className="py-8 text-center text-sm text-muted-foreground">
                                Este proceso aún no tiene pasos documentados.
                            </CardContent>
                        </Card>
                    ) : (
                        <div className="relative space-y-4 pl-6 before:absolute before:top-2 before:bottom-2 before:left-2.5 before:w-0.5 before:bg-border">
                            {proceso.pasos.map((paso) => (
                                <Card key={paso.id} className="relative">
                                    <span className="absolute top-5 -left-6 flex size-5 items-center justify-center rounded-full bg-[#002A8D] text-[11px] font-bold text-white">
                                        {paso.orden}
                                    </span>
                                    <CardHeader className="pb-2">
                                        <div className="flex flex-wrap items-start justify-between gap-2">
                                            <div>
                                                <CardTitle className="text-base">
                                                    {paso.nombre}
                                                </CardTitle>
                                                <div className="mt-1 flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                                                    <span className="inline-flex items-center gap-1">
                                                        <UserIcon className="size-3.5" />
                                                        {paso.rol_responsable}
                                                    </span>
                                                    <span className="inline-flex items-center gap-1">
                                                        <Clock className="size-3.5" />
                                                        SLA:{' '}
                                                        {paso.sla_horas === 0
                                                            ? 'Inmediato'
                                                            : `${paso.sla_horas} h`}
                                                    </span>
                                                    {paso.automatizado ? (
                                                        <Badge className="gap-1 bg-emerald-600 text-white">
                                                            <Bot className="size-3" />
                                                            Automatizado
                                                        </Badge>
                                                    ) : (
                                                        <Badge variant="outline">
                                                            Gestión manual
                                                        </Badge>
                                                    )}
                                                </div>
                                            </div>
                                            {puedeGestionar && (
                                                <div className="flex gap-1">
                                                    <Button
                                                        variant="ghost"
                                                        size="sm"
                                                        onClick={() =>
                                                            abrirEditarPaso(
                                                                paso,
                                                            )
                                                        }
                                                    >
                                                        <Pencil className="size-3.5" />
                                                    </Button>
                                                    <Button
                                                        variant="ghost"
                                                        size="sm"
                                                        onClick={() =>
                                                            eliminarPaso(paso)
                                                        }
                                                    >
                                                        <Trash2 className="size-3.5 text-destructive" />
                                                    </Button>
                                                </div>
                                            )}
                                        </div>
                                    </CardHeader>
                                    <CardContent className="space-y-3 text-sm">
                                        {paso.descripcion && (
                                            <p className="text-muted-foreground">
                                                {paso.descripcion}
                                            </p>
                                        )}

                                        {(paso.entradas || paso.salidas) && (
                                            <div className="grid gap-2 rounded-md bg-muted/50 p-3 text-xs md:grid-cols-2">
                                                <div>
                                                    <span className="font-semibold">
                                                        Entradas:{' '}
                                                    </span>
                                                    {paso.entradas ?? '—'}
                                                </div>
                                                <div>
                                                    <span className="font-semibold">
                                                        Salidas:{' '}
                                                    </span>
                                                    {paso.salidas ?? '—'}
                                                </div>
                                            </div>
                                        )}

                                        {(paso.situacion_as_is ||
                                            paso.mejora_to_be) && (
                                            <div className="grid gap-3 md:grid-cols-2">
                                                <div className="rounded-md border border-red-200 bg-red-50/70 p-3 text-xs dark:border-red-900/50 dark:bg-red-950/20">
                                                    <div className="mb-1 font-semibold text-red-800 dark:text-red-300">
                                                        Situación AS-IS (Antes)
                                                    </div>
                                                    <p className="text-red-950/90 dark:text-red-100/80">
                                                        {paso.situacion_as_is ??
                                                            '—'}
                                                    </p>
                                                </div>
                                                <div className="rounded-md border border-emerald-200 bg-emerald-50/70 p-3 text-xs dark:border-emerald-900/50 dark:bg-emerald-950/20">
                                                    <div className="mb-1 font-semibold text-emerald-800 dark:text-emerald-300">
                                                        Mejora TO-BE (SIGPRO-BCP)
                                                    </div>
                                                    <p className="text-emerald-950/90 dark:text-emerald-100/80">
                                                        {paso.mejora_to_be ??
                                                            '—'}
                                                    </p>
                                                </div>
                                            </div>
                                        )}
                                    </CardContent>
                                </Card>
                            ))}
                        </div>
                    )}
                </div>
            </div>

            <Dialog open={modalAbierto} onOpenChange={setModalAbierto}>
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-xl">
                    <DialogHeader>
                        <DialogTitle>
                            {pasoEditando
                                ? 'Editar paso del proceso'
                                : 'Agregar paso al proceso'}
                        </DialogTitle>
                        <DialogDescription>
                            Documenta responsable, SLA y comparativa AS-IS /
                            TO-BE.
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={guardarPaso} className="space-y-4">
                        <div className="grid gap-3 sm:grid-cols-4">
                            <div className="space-y-1">
                                <Label htmlFor="orden">Orden</Label>
                                <Input
                                    id="orden"
                                    type="number"
                                    min={1}
                                    value={form.data.orden}
                                    onChange={(e) =>
                                        form.setData(
                                            'orden',
                                            Number(e.target.value),
                                        )
                                    }
                                    required
                                />
                                <InputError message={form.errors.orden} />
                            </div>
                            <div className="space-y-1 sm:col-span-3">
                                <Label htmlFor="nombre_paso">Nombre</Label>
                                <Input
                                    id="nombre_paso"
                                    value={form.data.nombre}
                                    onChange={(e) =>
                                        form.setData('nombre', e.target.value)
                                    }
                                    required
                                />
                                <InputError message={form.errors.nombre} />
                            </div>
                        </div>

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1">
                                <Label htmlFor="rol_responsable">
                                    Rol responsable
                                </Label>
                                <Input
                                    id="rol_responsable"
                                    value={form.data.rol_responsable}
                                    onChange={(e) =>
                                        form.setData(
                                            'rol_responsable',
                                            e.target.value,
                                        )
                                    }
                                    required
                                />
                                <InputError
                                    message={form.errors.rol_responsable}
                                />
                            </div>
                            <div className="space-y-1">
                                <Label htmlFor="sla_horas">SLA (horas)</Label>
                                <Input
                                    id="sla_horas"
                                    type="number"
                                    min={0}
                                    value={form.data.sla_horas}
                                    onChange={(e) =>
                                        form.setData(
                                            'sla_horas',
                                            Number(e.target.value),
                                        )
                                    }
                                    required
                                />
                                <InputError message={form.errors.sla_horas} />
                            </div>
                        </div>

                        <div className="space-y-1">
                            <Label htmlFor="desc_paso">Descripción</Label>
                            <Textarea
                                id="desc_paso"
                                rows={2}
                                value={form.data.descripcion}
                                onChange={(e) =>
                                    form.setData('descripcion', e.target.value)
                                }
                            />
                        </div>

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1">
                                <Label htmlFor="entradas">Entradas</Label>
                                <Input
                                    id="entradas"
                                    value={form.data.entradas}
                                    onChange={(e) =>
                                        form.setData('entradas', e.target.value)
                                    }
                                />
                            </div>
                            <div className="space-y-1">
                                <Label htmlFor="salidas">Salidas</Label>
                                <Input
                                    id="salidas"
                                    value={form.data.salidas}
                                    onChange={(e) =>
                                        form.setData('salidas', e.target.value)
                                    }
                                />
                            </div>
                        </div>

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1">
                                <Label htmlFor="as_is">Situación AS-IS</Label>
                                <Textarea
                                    id="as_is"
                                    rows={2}
                                    value={form.data.situacion_as_is}
                                    onChange={(e) =>
                                        form.setData(
                                            'situacion_as_is',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                            <div className="space-y-1">
                                <Label htmlFor="to_be">Mejora TO-BE</Label>
                                <Textarea
                                    id="to_be"
                                    rows={2}
                                    value={form.data.mejora_to_be}
                                    onChange={(e) =>
                                        form.setData(
                                            'mejora_to_be',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                        </div>

                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="automatizado"
                                checked={form.data.automatizado}
                                onCheckedChange={(v) =>
                                    form.setData('automatizado', v === true)
                                }
                            />
                            <Label htmlFor="automatizado">
                                Paso automatizado por el sistema
                            </Label>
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
                                Guardar paso
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
