import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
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

type Categoria = {
    id: number;
    nombre: string;
    descripcion: string | null;
    procesos_count: number;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Panel de control', href: '/dashboard' },
    { title: 'Procesos', href: '/procesos' },
    { title: 'Categorías', href: '/categorias' },
];

export default function CategoriasIndex({
    categorias,
}: {
    categorias: Categoria[];
}) {
    const { flash } = usePage().props;
    const [abierto, setAbierto] = useState(false);
    const [editando, setEditando] = useState<Categoria | null>(null);

    const form = useForm({ nombre: '', descripcion: '' });

    const abrirNueva = () => {
        setEditando(null);
        form.setData({ nombre: '', descripcion: '' });
        form.clearErrors();
        setAbierto(true);
    };

    const abrirEditar = (c: Categoria) => {
        setEditando(c);
        form.setData({ nombre: c.nombre, descripcion: c.descripcion ?? '' });
        form.clearErrors();
        setAbierto(true);
    };

    const guardar = (e: FormEvent) => {
        e.preventDefault();
        if (editando) {
            form.put(`/categorias/${editando.id}`, {
                onSuccess: () => setAbierto(false),
            });
        } else {
            form.post('/categorias', {
                onSuccess: () => setAbierto(false),
            });
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Categorías de proceso" />

            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <Button
                            variant="ghost"
                            size="sm"
                            asChild
                            className="mb-1 px-0"
                        >
                            <Link href="/procesos">
                                <ArrowLeft className="mr-1.5 size-4" />
                                Volver a procesos
                            </Link>
                        </Button>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Categorías de proceso
                        </h1>
                    </div>
                    <Button
                        onClick={abrirNueva}
                        className="bg-[#002A8D] hover:bg-[#001f6b]"
                    >
                        <Plus className="mr-1.5 size-4" />
                        Nueva categoría
                    </Button>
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
                    <CardContent className="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Nombre</TableHead>
                                    <TableHead>Descripción</TableHead>
                                    <TableHead>Procesos</TableHead>
                                    <TableHead className="text-right">
                                        Acciones
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {categorias.map((c) => (
                                    <TableRow key={c.id}>
                                        <TableCell className="font-medium">
                                            {c.nombre}
                                        </TableCell>
                                        <TableCell className="text-sm text-muted-foreground">
                                            {c.descripcion ?? '—'}
                                        </TableCell>
                                        <TableCell>
                                            <Badge variant="secondary">
                                                {c.procesos_count}
                                            </Badge>
                                        </TableCell>
                                        <TableCell className="text-right">
                                            <div className="flex justify-end gap-1">
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={() =>
                                                        abrirEditar(c)
                                                    }
                                                >
                                                    <Pencil className="mr-1 size-3.5" />
                                                    Editar
                                                </Button>
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    disabled={
                                                        c.procesos_count > 0
                                                    }
                                                    onClick={() =>
                                                        router.delete(
                                                            `/categorias/${c.id}`,
                                                        )
                                                    }
                                                >
                                                    <Trash2 className="size-3.5 text-destructive" />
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
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {editando ? 'Editar categoría' : 'Nueva categoría'}
                        </DialogTitle>
                    </DialogHeader>
                    <form onSubmit={guardar} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label htmlFor="cat_nombre">Nombre</Label>
                            <Input
                                id="cat_nombre"
                                value={form.data.nombre}
                                onChange={(e) =>
                                    form.setData('nombre', e.target.value)
                                }
                                required
                            />
                            <InputError message={form.errors.nombre} />
                        </div>
                        <div className="space-y-1.5">
                            <Label htmlFor="cat_desc">Descripción</Label>
                            <Textarea
                                id="cat_desc"
                                rows={3}
                                value={form.data.descripcion}
                                onChange={(e) =>
                                    form.setData('descripcion', e.target.value)
                                }
                            />
                            <InputError message={form.errors.descripcion} />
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
