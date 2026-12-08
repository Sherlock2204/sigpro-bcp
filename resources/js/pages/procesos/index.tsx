import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    Eye,
    FileText,
    FolderTree,
    Pencil,
    Plus,
    Search,
} from 'lucide-react';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { usePermissions } from '@/hooks/use-permissions';
import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';

type ProcesoItem = {
    id: number;
    codigo: string;
    nombre: string;
    categoria: string | null;
    dominio_togaf: string;
    objetivo: string;
    responsable: string | null;
    version: string;
    estado: string;
    tiene_documento: boolean;
    pasos_count: number;
    solicitudes_count: number;
};

type Props = {
    procesos: ProcesoItem[];
    categorias: { id: number; nombre: string }[];
    dominios: string[];
    filtros: {
        buscar: string;
        categoria_id: string;
        dominio_togaf: string;
    };
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Panel de control', href: '/dashboard' },
    { title: 'Procesos', href: '/procesos' },
];

const dominioBadgeClass = (dominio: string): string => {
    switch (dominio) {
        case 'Negocio':
            return 'bg-amber-100 text-amber-900 border-amber-300 dark:bg-amber-950/60 dark:text-amber-200';
        case 'Datos':
            return 'bg-cyan-100 text-cyan-900 border-cyan-300 dark:bg-cyan-950/60 dark:text-cyan-200';
        case 'Aplicaciones':
            return 'bg-blue-100 text-blue-900 border-blue-300 dark:bg-blue-950/60 dark:text-blue-200';
        default:
            return 'bg-emerald-100 text-emerald-900 border-emerald-300 dark:bg-emerald-950/60 dark:text-emerald-200';
    }
};

export default function ProcesosIndex({
    procesos,
    categorias,
    dominios,
    filtros,
}: Props) {
    const { flash } = usePage().props;
    const { can } = usePermissions();
    const puedeGestionar = can('procesos.gestionar');

    const [buscar, setBuscar] = useState(filtros.buscar ?? '');
    const [categoriaId, setCategoriaId] = useState(
        filtros.categoria_id || 'todas',
    );
    const [dominio, setDominio] = useState(filtros.dominio_togaf || 'todos');

    const aplicarFiltros = (next?: {
        buscar?: string;
        categoria_id?: string;
        dominio_togaf?: string;
    }) => {
        const params: Record<string, string> = {};
        const q = next?.buscar ?? buscar;
        const c = next?.categoria_id ?? categoriaId;
        const d = next?.dominio_togaf ?? dominio;

        if (q.trim() !== '') params.buscar = q.trim();
        if (c !== 'todas') params.categoria_id = c;
        if (d !== 'todos') params.dominio_togaf = d;

        router.get('/procesos', params, {
            preserveState: true,
            replace: true,
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Gestión de procesos" />

            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Mapa y documentación de procesos (BCP)
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Macroprocesos alineados a TOGAF/ArchiMate y pasos
                            documentados AS-IS / TO-BE del proceso focalizado.
                        </p>
                    </div>
                    {puedeGestionar && (
                        <div className="flex gap-2">
                            <Button variant="outline" asChild>
                                <Link href="/categorias">
                                    <FolderTree className="mr-1.5 size-4" />
                                    Categorías
                                </Link>
                            </Button>
                            <Button
                                asChild
                                className="bg-[#002A8D] hover:bg-[#001f6b]"
                            >
                                <Link href="/procesos/create">
                                    <Plus className="mr-1.5 size-4" />
                                    Nuevo proceso
                                </Link>
                            </Button>
                        </div>
                    )}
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
                    <CardContent className="pt-6">
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                aplicarFiltros();
                            }}
                            className="grid gap-3 md:grid-cols-4"
                        >
                            <div className="relative md:col-span-2">
                                <Search className="pointer-events-none absolute top-2.5 left-2.5 size-4 text-muted-foreground" />
                                <Input
                                    value={buscar}
                                    onChange={(e) => setBuscar(e.target.value)}
                                    placeholder="Buscar por código, nombre u objetivo..."
                                    className="pl-8"
                                />
                            </div>

                            <Select
                                value={categoriaId}
                                onValueChange={(v) => {
                                    setCategoriaId(v);
                                    aplicarFiltros({ categoria_id: v });
                                }}
                            >
                                <SelectTrigger>
                                    <SelectValue placeholder="Categoría" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="todas">
                                        Todas las categorías
                                    </SelectItem>
                                    {categorias.map((c) => (
                                        <SelectItem
                                            key={c.id}
                                            value={String(c.id)}
                                        >
                                            {c.nombre}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>

                            <div className="flex gap-2">
                                <Select
                                    value={dominio}
                                    onValueChange={(v) => {
                                        setDominio(v);
                                        aplicarFiltros({ dominio_togaf: v });
                                    }}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Dominio TOGAF" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="todos">
                                            Todos los dominios
                                        </SelectItem>
                                        {dominios.map((d) => (
                                            <SelectItem key={d} value={d}>
                                                {d}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <Button type="submit" variant="secondary">
                                    Filtrar
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <div className="grid gap-4 md:grid-cols-2">
                    {procesos.map((p) => (
                        <Card
                            key={p.id}
                            className={
                                p.codigo === 'MP-02'
                                    ? 'border-[#002A8D]/50 ring-1 ring-[#002A8D]/20'
                                    : ''
                            }
                        >
                            <CardHeader className="pb-3">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div className="flex items-center gap-2">
                                        <Badge className="bg-[#002A8D] text-white">
                                            {p.codigo}
                                        </Badge>
                                        <Badge
                                            variant="outline"
                                            className={dominioBadgeClass(
                                                p.dominio_togaf,
                                            )}
                                        >
                                            TOGAF: {p.dominio_togaf}
                                        </Badge>
                                        {p.codigo === 'MP-02' && (
                                            <Badge className="bg-[#FF7800] text-white">
                                                Proceso focalizado
                                            </Badge>
                                        )}
                                    </div>
                                    <Badge
                                        variant={
                                            p.estado === 'vigente'
                                                ? 'secondary'
                                                : 'outline'
                                        }
                                    >
                                        v{p.version} ·{' '}
                                        {p.estado === 'vigente'
                                            ? 'Vigente'
                                            : 'En revisión'}
                                    </Badge>
                                </div>
                                <CardTitle className="mt-2 text-lg">
                                    {p.nombre}
                                </CardTitle>
                                <CardDescription>{p.objetivo}</CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-3">
                                <div className="flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground">
                                    <span>
                                        Categoría:{' '}
                                        <strong className="text-foreground">
                                            {p.categoria ?? '—'}
                                        </strong>
                                    </span>
                                    <span>
                                        Responsable:{' '}
                                        <strong className="text-foreground">
                                            {p.responsable ?? 'Sin asignar'}
                                        </strong>
                                    </span>
                                    <span>
                                        Pasos documentados:{' '}
                                        <strong className="text-foreground">
                                            {p.pasos_count}
                                        </strong>
                                    </span>
                                    {p.tiene_documento && (
                                        <span className="inline-flex items-center gap-1 text-emerald-700 dark:text-emerald-300">
                                            <FileText className="size-3.5" />
                                            Adjunto
                                        </span>
                                    )}
                                </div>

                                <div className="flex justify-end gap-2 pt-1">
                                    <Button variant="outline" size="sm" asChild>
                                        <Link href={`/procesos/${p.id}`}>
                                            <Eye className="mr-1.5 size-3.5" />
                                            Ver ficha y pasos
                                        </Link>
                                    </Button>
                                    {puedeGestionar && (
                                        <Button
                                            variant="secondary"
                                            size="sm"
                                            asChild
                                        >
                                            <Link
                                                href={`/procesos/${p.id}/edit`}
                                            >
                                                <Pencil className="mr-1.5 size-3.5" />
                                                Editar
                                            </Link>
                                        </Button>
                                    )}
                                </div>
                            </CardContent>
                        </Card>
                    ))}
                </div>
            </div>
        </AppLayout>
    );
}
