import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    CheckCircle2,
    Pencil,
    Plus,
    Power,
    Search,
    ShieldCheck,
    XCircle,
} from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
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

type UsuarioRow = {
    id: number;
    name: string;
    email: string;
    activo: boolean;
    rol: string | null;
    es_senior: boolean;
    agencia: { id: number; codigo: string; nombre: string } | null;
    two_factor_enabled: boolean;
    ultimo_acceso_at: string | null;
    created_at: string | null;
};

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

type Props = {
    usuarios: {
        data: UsuarioRow[];
        links: PaginationLink[];
        total: number;
    };
    filtros: {
        buscar: string;
        rol: string;
        estado: string;
    };
    roles: string[];
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Panel de control', href: '/dashboard' },
    { title: 'Usuarios', href: '/usuarios' },
];

export default function UsuariosIndex({ usuarios, filtros, roles }: Props) {
    const { auth, flash } = usePage().props;
    const [buscar, setBuscar] = useState(filtros.buscar ?? '');
    const [rol, setRol] = useState(filtros.rol || 'todos');
    const [estado, setEstado] = useState(filtros.estado || 'todos');

    const aplicarFiltros = (next?: {
        buscar?: string;
        rol?: string;
        estado?: string;
    }) => {
        const params: Record<string, string> = {};
        const q = next?.buscar ?? buscar;
        const r = next?.rol ?? rol;
        const e = next?.estado ?? estado;

        if (q.trim() !== '') params.buscar = q.trim();
        if (r !== 'todos') params.rol = r;
        if (e !== 'todos') params.estado = e;

        router.get('/usuarios', params, {
            preserveState: true,
            replace: true,
        });
    };

    const toggleActive = (u: UsuarioRow) => {
        router.patch(`/usuarios/${u.id}/activar`, {}, { preserveScroll: true });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Gestión de usuarios" />

            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Gestión de usuarios
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Administra cuentas, roles, agencias y activación de
                            acceso al sistema ({usuarios.total} registrados).
                        </p>
                    </div>
                    <Button asChild className="bg-[#002A8D] hover:bg-[#001f6b]">
                        <Link href="/usuarios/create">
                            <Plus className="mr-1.5 size-4" />
                            Nuevo usuario
                        </Link>
                    </Button>
                </div>

                {flash?.success && (
                    <div className="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200">
                        {flash.success}
                    </div>
                )}

                <Card>
                    <CardHeader className="pb-3">
                        <CardTitle className="text-base">Filtros</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={(ev) => {
                                ev.preventDefault();
                                aplicarFiltros();
                            }}
                            className="grid gap-3 md:grid-cols-4"
                        >
                            <div className="relative md:col-span-2">
                                <Search className="pointer-events-none absolute top-2.5 left-2.5 size-4 text-muted-foreground" />
                                <Input
                                    value={buscar}
                                    onChange={(e) => setBuscar(e.target.value)}
                                    placeholder="Buscar por nombre o correo..."
                                    className="pl-8"
                                />
                            </div>

                            <Select
                                value={rol}
                                onValueChange={(v) => {
                                    setRol(v);
                                    aplicarFiltros({ rol: v });
                                }}
                            >
                                <SelectTrigger>
                                    <SelectValue placeholder="Todos los roles" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="todos">
                                        Todos los roles
                                    </SelectItem>
                                    <SelectItem value="sin_rol">
                                        Sin rol asignado
                                    </SelectItem>
                                    {roles.map((r) => (
                                        <SelectItem key={r} value={r}>
                                            {r}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>

                            <div className="flex gap-2">
                                <Select
                                    value={estado}
                                    onValueChange={(v) => {
                                        setEstado(v);
                                        aplicarFiltros({ estado: v });
                                    }}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Estado" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="todos">
                                            Todos
                                        </SelectItem>
                                        <SelectItem value="activos">
                                            Activos
                                        </SelectItem>
                                        <SelectItem value="inactivos">
                                            Inactivos
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <Button type="submit" variant="secondary">
                                    Buscar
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
                                    <TableHead>Usuario</TableHead>
                                    <TableHead>Rol</TableHead>
                                    <TableHead>Agencia</TableHead>
                                    <TableHead>Estado</TableHead>
                                    <TableHead>2FA</TableHead>
                                    <TableHead>Último acceso</TableHead>
                                    <TableHead className="text-right">
                                        Acciones
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {usuarios.data.length === 0 ? (
                                    <TableRow>
                                        <TableCell
                                            colSpan={7}
                                            className="py-8 text-center text-muted-foreground"
                                        >
                                            No se encontraron usuarios con los
                                            filtros aplicados.
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    usuarios.data.map((u) => (
                                        <TableRow key={u.id}>
                                            <TableCell>
                                                <div className="font-medium">
                                                    {u.name}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    {u.email}
                                                </div>
                                            </TableCell>
                                            <TableCell>
                                                <div className="flex flex-wrap items-center gap-1.5">
                                                    {u.rol ? (
                                                        <Badge variant="secondary">
                                                            {u.rol}
                                                        </Badge>
                                                    ) : (
                                                        <Badge variant="outline">
                                                            Sin rol
                                                        </Badge>
                                                    )}
                                                    {u.es_senior && (
                                                        <Badge className="bg-[#FF7800] text-white hover:bg-[#e56c00]">
                                                            Senior
                                                        </Badge>
                                                    )}
                                                </div>
                                            </TableCell>
                                            <TableCell className="text-sm">
                                                {u.agencia?.nombre ?? '—'}
                                            </TableCell>
                                            <TableCell>
                                                {u.activo ? (
                                                    <Badge className="gap-1 bg-emerald-600 text-white hover:bg-emerald-700">
                                                        <CheckCircle2 className="size-3" />
                                                        Activo
                                                    </Badge>
                                                ) : (
                                                    <Badge
                                                        variant="destructive"
                                                        className="gap-1"
                                                    >
                                                        <XCircle className="size-3" />
                                                        Inactivo
                                                    </Badge>
                                                )}
                                            </TableCell>
                                            <TableCell>
                                                {u.two_factor_enabled ? (
                                                    <Badge
                                                        variant="outline"
                                                        className="gap-1 border-emerald-500 text-emerald-700 dark:text-emerald-300"
                                                    >
                                                        <ShieldCheck className="size-3" />
                                                        TOTP
                                                    </Badge>
                                                ) : (
                                                    <span className="text-xs text-muted-foreground">
                                                        Opcional
                                                    </span>
                                                )}
                                            </TableCell>
                                            <TableCell className="text-xs text-muted-foreground">
                                                {u.ultimo_acceso_at ?? 'Nunca'}
                                            </TableCell>
                                            <TableCell className="text-right">
                                                <div className="flex justify-end gap-1.5">
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        asChild
                                                    >
                                                        <Link
                                                            href={`/usuarios/${u.id}/edit`}
                                                        >
                                                            <Pencil className="mr-1 size-3.5" />
                                                            Editar
                                                        </Link>
                                                    </Button>
                                                    {auth.user.id !== u.id && (
                                                        <Button
                                                            variant="outline"
                                                            size="sm"
                                                            onClick={() =>
                                                                toggleActive(u)
                                                            }
                                                        >
                                                            <Power className="mr-1 size-3.5" />
                                                            {u.activo
                                                                ? 'Desactivar'
                                                                : 'Activar'}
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

                {usuarios.links.length > 3 && (
                    <div className="flex flex-wrap justify-end gap-1">
                        {usuarios.links.map((link, idx) => (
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
