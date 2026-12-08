import { Head, Link, router, usePage } from '@inertiajs/react';
import { Lock, Pencil, Plus, Search } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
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

type ClienteRow = {
    id: number;
    tipo_documento: string;
    documento: string;
    nombres: string;
    razon_social: string | null;
    telefono: string | null;
    email: string | null;
    score_crediticio: number;
    solicitudes_count: number;
};

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

type Props = {
    clientes: {
        data: ClienteRow[];
        links: PaginationLink[];
        total: number;
    };
    filtros: { buscar: string };
    puedeGestionar: boolean;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Panel de control', href: '/dashboard' },
    { title: 'Clientes (MDM)', href: '/clientes' },
];

export default function ClientesIndex({
    clientes,
    filtros,
    puedeGestionar,
}: Props) {
    const { flash } = usePage().props;
    const [buscar, setBuscar] = useState(filtros.buscar ?? '');

    const scoreColor = (score: number) => {
        if (score >= 700) return 'bg-emerald-600 text-white';
        if (score >= 550) return 'bg-amber-500 text-white';
        return 'bg-red-600 text-white';
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Maestro de Clientes (MDM)" />

            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Maestro único de clientes (MDM)
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Registro centralizado con DNI/RUC único (sin
                            duplicados) y datos de contacto cifrados en reposo (
                            {clientes.total} clientes).
                        </p>
                    </div>
                    {puedeGestionar && (
                        <Button
                            asChild
                            className="bg-[#002A8D] hover:bg-[#001f6b]"
                        >
                            <Link href="/clientes/create">
                                <Plus className="mr-1.5 size-4" />
                                Registrar cliente
                            </Link>
                        </Button>
                    )}
                </div>

                {flash?.success && (
                    <div className="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200">
                        {flash.success}
                    </div>
                )}

                <Card>
                    <CardContent className="pt-6">
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                router.get(
                                    '/clientes',
                                    buscar.trim()
                                        ? { buscar: buscar.trim() }
                                        : {},
                                    { preserveState: true, replace: true },
                                );
                            }}
                            className="flex gap-2"
                        >
                            <div className="relative flex-1">
                                <Search className="pointer-events-none absolute top-2.5 left-2.5 size-4 text-muted-foreground" />
                                <Input
                                    value={buscar}
                                    onChange={(e) => setBuscar(e.target.value)}
                                    placeholder="Buscar por DNI, RUC, nombres o razón social..."
                                    className="pl-8"
                                />
                            </div>
                            <Button type="submit" variant="secondary">
                                Buscar
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent className="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Documento</TableHead>
                                    <TableHead>Cliente / Razón social</TableHead>
                                    <TableHead>
                                        <span className="inline-flex items-center gap-1">
                                            <Lock className="size-3.5" />
                                            Contacto (cifrado)
                                        </span>
                                    </TableHead>
                                    <TableHead>Score (simulado)</TableHead>
                                    <TableHead>Solicitudes</TableHead>
                                    {puedeGestionar && (
                                        <TableHead className="text-right">
                                            Acciones
                                        </TableHead>
                                    )}
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {clientes.data.length === 0 ? (
                                    <TableRow>
                                        <TableCell
                                            colSpan={puedeGestionar ? 6 : 5}
                                            className="py-8 text-center text-muted-foreground"
                                        >
                                            No hay clientes registrados que
                                            coincidan con la búsqueda.
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    clientes.data.map((c) => (
                                        <TableRow key={c.id}>
                                            <TableCell>
                                                <Badge
                                                    variant="outline"
                                                    className="mr-1.5"
                                                >
                                                    {c.tipo_documento}
                                                </Badge>
                                                <span className="font-mono text-sm">
                                                    {c.documento}
                                                </span>
                                            </TableCell>
                                            <TableCell>
                                                <div className="font-medium">
                                                    {c.nombres}
                                                </div>
                                                {c.razon_social && (
                                                    <div className="text-xs text-muted-foreground">
                                                        {c.razon_social}
                                                    </div>
                                                )}
                                            </TableCell>
                                            <TableCell className="text-xs text-muted-foreground">
                                                <div>{c.telefono ?? '—'}</div>
                                                <div>{c.email ?? '—'}</div>
                                            </TableCell>
                                            <TableCell>
                                                <Badge
                                                    className={scoreColor(
                                                        c.score_crediticio,
                                                    )}
                                                >
                                                    {c.score_crediticio}
                                                </Badge>
                                            </TableCell>
                                            <TableCell>
                                                <Badge variant="secondary">
                                                    {c.solicitudes_count}
                                                </Badge>
                                            </TableCell>
                                            {puedeGestionar && (
                                                <TableCell className="text-right">
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        asChild
                                                    >
                                                        <Link
                                                            href={`/clientes/${c.id}/edit`}
                                                        >
                                                            <Pencil className="mr-1 size-3.5" />
                                                            Editar
                                                        </Link>
                                                    </Button>
                                                </TableCell>
                                            )}
                                        </TableRow>
                                    ))
                                )}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>

                {clientes.links.length > 3 && (
                    <div className="flex flex-wrap justify-end gap-1">
                        {clientes.links.map((link, idx) => (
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
