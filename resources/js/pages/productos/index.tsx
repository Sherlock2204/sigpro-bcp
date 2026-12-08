import { Head, router, useForm, usePage } from '@inertiajs/react';
import { Pencil, Plus, Power } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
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
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';

type Producto = {
    id: number;
    codigo: string;
    nombre: string;
    tasa_referencial_anual: number;
    sla_horas: number;
    monto_min: number;
    monto_max: number;
    plazo_max_meses: number;
    documentos_requeridos: string[];
    activo: boolean;
    solicitudes_count: number;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Panel de control', href: '/dashboard' },
    { title: 'Productos crediticios', href: '/productos' },
];

export default function ProductosIndex({
    productos,
}: {
    productos: Producto[];
}) {
    const { flash } = usePage().props;
    const [abierto, setAbierto] = useState(false);
    const [editando, setEditando] = useState<Producto | null>(null);
    const [docsTexto, setDocsTexto] = useState('');

    const form = useForm({
        codigo: '',
        nombre: '',
        tasa_referencial_anual: 18,
        sla_horas: 48,
        monto_min: 1000,
        monto_max: 80000,
        plazo_max_meses: 60,
        documentos_requeridos: [] as string[],
        activo: true,
    });

    const abrirNuevo = () => {
        setEditando(null);
        setDocsTexto('DNI vigente\nBoleta de pago');
        form.setData({
            codigo: '',
            nombre: '',
            tasa_referencial_anual: 18,
            sla_horas: 48,
            monto_min: 1000,
            monto_max: 80000,
            plazo_max_meses: 60,
            documentos_requeridos: ['DNI vigente', 'Boleta de pago'],
            activo: true,
        });
        form.clearErrors();
        setAbierto(true);
    };

    const abrirEditar = (p: Producto) => {
        setEditando(p);
        setDocsTexto(p.documentos_requeridos.join('\n'));
        form.setData({
            codigo: p.codigo,
            nombre: p.nombre,
            tasa_referencial_anual: p.tasa_referencial_anual,
            sla_horas: p.sla_horas,
            monto_min: p.monto_min,
            monto_max: p.monto_max,
            plazo_max_meses: p.plazo_max_meses,
            documentos_requeridos: p.documentos_requeridos,
            activo: p.activo,
        });
        form.clearErrors();
        setAbierto(true);
    };

    const guardar = (e: FormEvent) => {
        e.preventDefault();
        const docs = docsTexto
            .split('\n')
            .map((s) => s.trim())
            .filter(Boolean);

        form.transform((d) => ({
            ...d,
            documentos_requeridos: docs,
        }));

        if (editando) {
            form.put(`/productos/${editando.id}`, {
                onSuccess: () => setAbierto(false),
            });
        } else {
            form.post('/productos', {
                onSuccess: () => setAbierto(false),
            });
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Productos crediticios" />

            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Productos crediticios
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Configura límites, tasa referencial, plazo SLA y
                            documentos obligatorios por producto.
                        </p>
                    </div>
                    <Button
                        onClick={abrirNuevo}
                        className="bg-[#002A8D] hover:bg-[#001f6b]"
                    >
                        <Plus className="mr-1.5 size-4" />
                        Nuevo producto
                    </Button>
                </div>

                {flash?.success && (
                    <div className="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200">
                        {flash.success}
                    </div>
                )}

                <Card>
                    <CardContent className="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Producto</TableHead>
                                    <TableHead>TEA Ref.</TableHead>
                                    <TableHead>SLA</TableHead>
                                    <TableHead>Rango (S/)</TableHead>
                                    <TableHead>Documentos</TableHead>
                                    <TableHead>Estado</TableHead>
                                    <TableHead className="text-right">
                                        Acciones
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {productos.map((p) => (
                                    <TableRow key={p.id}>
                                        <TableCell>
                                            <div className="font-medium">
                                                {p.nombre}
                                            </div>
                                            <div className="text-xs text-muted-foreground">
                                                {p.codigo} · máx.{' '}
                                                {p.plazo_max_meses} meses
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            {p.tasa_referencial_anual.toFixed(2)}{' '}
                                            %
                                        </TableCell>
                                        <TableCell>
                                            <Badge variant="outline">
                                                {p.sla_horas} h
                                            </Badge>
                                        </TableCell>
                                        <TableCell className="text-sm">
                                            S/{' '}
                                            {p.monto_min.toLocaleString('es-PE')}{' '}
                                            – S/{' '}
                                            {p.monto_max.toLocaleString('es-PE')}
                                        </TableCell>
                                        <TableCell>
                                            <div className="flex flex-wrap gap-1">
                                                {p.documentos_requeridos.map(
                                                    (d, idx) => (
                                                        <Badge
                                                            key={idx}
                                                            variant="secondary"
                                                            className="text-[11px]"
                                                        >
                                                            {d}
                                                        </Badge>
                                                    ),
                                                )}
                                            </div>
                                        </TableCell>
                                        <TableCell>
                                            {p.activo ? (
                                                <Badge className="bg-emerald-600 text-white">
                                                    Activo
                                                </Badge>
                                            ) : (
                                                <Badge variant="outline">
                                                    Inactivo
                                                </Badge>
                                            )}
                                        </TableCell>
                                        <TableCell className="text-right">
                                            <div className="flex justify-end gap-1.5">
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={() =>
                                                        abrirEditar(p)
                                                    }
                                                >
                                                    <Pencil className="mr-1 size-3.5" />
                                                    Editar
                                                </Button>
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={() =>
                                                        router.patch(
                                                            `/productos/${p.id}/activar`,
                                                            {},
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        )
                                                    }
                                                >
                                                    <Power className="size-3.5" />
                                                </Button>
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
            </div>

            <Dialog open={abierto} onOpenChange={setAbierto}>
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>
                            {editando ? 'Editar producto' : 'Nuevo producto'}
                        </DialogTitle>
                    </DialogHeader>
                    <form onSubmit={guardar} className="space-y-4">
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1">
                                <Label htmlFor="prod_codigo">Código</Label>
                                <Input
                                    id="prod_codigo"
                                    value={form.data.codigo}
                                    onChange={(e) =>
                                        form.setData('codigo', e.target.value)
                                    }
                                    required
                                />
                                <InputError message={form.errors.codigo} />
                            </div>
                            <div className="space-y-1">
                                <Label htmlFor="prod_nombre">Nombre</Label>
                                <Input
                                    id="prod_nombre"
                                    value={form.data.nombre}
                                    onChange={(e) =>
                                        form.setData('nombre', e.target.value)
                                    }
                                    required
                                />
                                <InputError message={form.errors.nombre} />
                            </div>
                        </div>

                        <div className="grid gap-3 sm:grid-cols-3">
                            <div className="space-y-1">
                                <Label htmlFor="tea">TEA (%)</Label>
                                <Input
                                    id="tea"
                                    type="number"
                                    step="0.01"
                                    value={form.data.tasa_referencial_anual}
                                    onChange={(e) =>
                                        form.setData(
                                            'tasa_referencial_anual',
                                            Number(e.target.value),
                                        )
                                    }
                                    required
                                />
                            </div>
                            <div className="space-y-1">
                                <Label htmlFor="sla">SLA (horas)</Label>
                                <Input
                                    id="sla"
                                    type="number"
                                    min={1}
                                    value={form.data.sla_horas}
                                    onChange={(e) =>
                                        form.setData(
                                            'sla_horas',
                                            Number(e.target.value),
                                        )
                                    }
                                    required
                                />
                            </div>
                            <div className="space-y-1">
                                <Label htmlFor="plazo">Plazo máx. (m)</Label>
                                <Input
                                    id="plazo"
                                    type="number"
                                    min={1}
                                    value={form.data.plazo_max_meses}
                                    onChange={(e) =>
                                        form.setData(
                                            'plazo_max_meses',
                                            Number(e.target.value),
                                        )
                                    }
                                    required
                                />
                            </div>
                        </div>

                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1">
                                <Label htmlFor="mmin">Monto mín. (S/)</Label>
                                <Input
                                    id="mmin"
                                    type="number"
                                    step="0.01"
                                    value={form.data.monto_min}
                                    onChange={(e) =>
                                        form.setData(
                                            'monto_min',
                                            Number(e.target.value),
                                        )
                                    }
                                    required
                                />
                            </div>
                            <div className="space-y-1">
                                <Label htmlFor="mmax">Monto máx. (S/)</Label>
                                <Input
                                    id="mmax"
                                    type="number"
                                    step="0.01"
                                    value={form.data.monto_max}
                                    onChange={(e) =>
                                        form.setData(
                                            'monto_max',
                                            Number(e.target.value),
                                        )
                                    }
                                    required
                                />
                            </div>
                        </div>

                        <div className="space-y-1">
                            <Label htmlFor="docs">
                                Documentos requeridos (uno por línea)
                            </Label>
                            <Textarea
                                id="docs"
                                rows={4}
                                value={docsTexto}
                                onChange={(e) => setDocsTexto(e.target.value)}
                                required
                            />
                            <InputError
                                message={form.errors.documentos_requeridos}
                            />
                        </div>

                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="prod_activo"
                                checked={form.data.activo}
                                onCheckedChange={(v) =>
                                    form.setData('activo', v === true)
                                }
                            />
                            <Label htmlFor="prod_activo">Producto activo</Label>
                        </div>

                        <div className="flex justify-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setAbierto(false)}
                            >
                                Cancelar
                            </Button>
                            <Button
                                type="submit"
                                disabled={form.processing}
                                className="bg-[#002A8D] hover:bg-[#001f6b]"
                            >
                                Guardar
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
