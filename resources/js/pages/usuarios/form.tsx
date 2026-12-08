import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Save } from 'lucide-react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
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
import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';

type AgenciaOption = {
    id: number;
    codigo: string;
    nombre: string;
    ciudad: string;
};

type UsuarioEdit = {
    id: number;
    name: string;
    email: string;
    agencia_id: number | null;
    activo: boolean;
    rol: string;
    es_senior: boolean;
};

type Props = {
    usuario: UsuarioEdit | null;
    roles: string[];
    agencias: AgenciaOption[];
};

export default function UsuarioForm({ usuario, roles, agencias }: Props) {
    const esEdicion = usuario !== null;

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Panel de control', href: '/dashboard' },
        { title: 'Usuarios', href: '/usuarios' },
        {
            title: esEdicion ? 'Editar usuario' : 'Nuevo usuario',
            href: esEdicion ? `/usuarios/${usuario.id}/edit` : '/usuarios/create',
        },
    ];

    const { data, setData, transform, post, put, processing, errors } = useForm({
        name: usuario?.name ?? '',
        email: usuario?.email ?? '',
        password: '',
        password_confirmation: '',
        rol: usuario?.rol ?? '',
        agencia_id: usuario?.agencia_id ? String(usuario.agencia_id) : 'ninguna',
        activo: usuario?.activo ?? true,
        es_senior: usuario?.es_senior ?? false,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        transform((d) => ({
            ...d,
            agencia_id: d.agencia_id === 'ninguna' ? null : Number(d.agencia_id),
            es_senior: d.rol === 'Analista de Riesgos' ? d.es_senior : false,
        }));

        if (esEdicion) {
            put(`/usuarios/${usuario.id}`);
        } else {
            post('/usuarios');
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={esEdicion ? 'Editar usuario' : 'Nuevo usuario'} />

            <div className="mx-auto flex w-full max-w-2xl flex-1 flex-col gap-4 p-4 md:p-6">
                <div className="flex items-center justify-between">
                    <Button variant="ghost" size="sm" asChild>
                        <Link href="/usuarios">
                            <ArrowLeft className="mr-1.5 size-4" />
                            Volver a usuarios
                        </Link>
                    </Button>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>
                            {esEdicion ? 'Editar usuario' : 'Registrar usuario'}
                        </CardTitle>
                        <CardDescription>
                            Asigna el rol operativo, la agencia y el estado de
                            acceso del colaborador.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-5">
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="name">Nombre completo</Label>
                                    <Input
                                        id="name"
                                        value={data.name}
                                        onChange={(e) =>
                                            setData('name', e.target.value)
                                        }
                                        required
                                    />
                                    <InputError message={errors.name} />
                                </div>

                                <div className="space-y-1.5">
                                    <Label htmlFor="email">
                                        Correo electrónico
                                    </Label>
                                    <Input
                                        id="email"
                                        type="email"
                                        value={data.email}
                                        onChange={(e) =>
                                            setData('email', e.target.value)
                                        }
                                        required
                                    />
                                    <InputError message={errors.email} />
                                </div>
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="rol">Rol</Label>
                                    <Select
                                        value={data.rol}
                                        onValueChange={(v) => setData('rol', v)}
                                    >
                                        <SelectTrigger id="rol">
                                            <SelectValue placeholder="Selecciona un rol" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {roles.map((r) => (
                                                <SelectItem key={r} value={r}>
                                                    {r}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError message={errors.rol} />
                                </div>

                                <div className="space-y-1.5">
                                    <Label htmlFor="agencia_id">
                                        Agencia (opcional)
                                    </Label>
                                    <Select
                                        value={data.agencia_id}
                                        onValueChange={(v) =>
                                            setData('agencia_id', v)
                                        }
                                    >
                                        <SelectTrigger id="agencia_id">
                                            <SelectValue placeholder="Sin agencia asignada" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="ninguna">
                                                Sin agencia
                                            </SelectItem>
                                            {agencias.map((ag) => (
                                                <SelectItem
                                                    key={ag.id}
                                                    value={String(ag.id)}
                                                >
                                                    {ag.nombre} ({ag.ciudad})
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError message={errors.agencia_id} />
                                </div>
                            </div>

                            {data.rol === 'Analista de Riesgos' && (
                                <div className="flex items-start gap-3 rounded-lg border border-amber-200 bg-amber-50/70 p-3 dark:border-amber-900 dark:bg-amber-950/30">
                                    <Checkbox
                                        id="es_senior"
                                        checked={data.es_senior}
                                        onCheckedChange={(checked) =>
                                            setData('es_senior', checked === true)
                                        }
                                    />
                                    <div className="space-y-0.5">
                                        <Label
                                            htmlFor="es_senior"
                                            className="cursor-pointer font-medium"
                                        >
                                            Analista senior (permiso de monto
                                            alto)
                                        </Label>
                                        <p className="text-xs text-muted-foreground">
                                            Otorga el permiso{' '}
                                            <code>aprobaciones.monto_alto</code>{' '}
                                            para decidir solicitudes derivadas
                                            por montos superiores a S/ 20,000.
                                        </p>
                                    </div>
                                </div>
                            )}

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="password">
                                        {esEdicion
                                            ? 'Nueva contraseña (opcional)'
                                            : 'Contraseña'}
                                    </Label>
                                    <Input
                                        id="password"
                                        type="password"
                                        value={data.password}
                                        onChange={(e) =>
                                            setData('password', e.target.value)
                                        }
                                        required={!esEdicion}
                                    />
                                    <InputError message={errors.password} />
                                </div>

                                <div className="space-y-1.5">
                                    <Label htmlFor="password_confirmation">
                                        Confirmar contraseña
                                    </Label>
                                    <Input
                                        id="password_confirmation"
                                        type="password"
                                        value={data.password_confirmation}
                                        onChange={(e) =>
                                            setData(
                                                'password_confirmation',
                                                e.target.value,
                                            )
                                        }
                                        required={!esEdicion}
                                    />
                                </div>
                            </div>

                            <div className="flex items-center gap-3">
                                <Checkbox
                                    id="activo"
                                    checked={data.activo}
                                    onCheckedChange={(checked) =>
                                        setData('activo', checked === true)
                                    }
                                />
                                <Label
                                    htmlFor="activo"
                                    className="cursor-pointer"
                                >
                                    Cuenta activa (habilitada para iniciar
                                    sesión)
                                </Label>
                            </div>

                            <div className="flex justify-end gap-2 pt-2">
                                <Button variant="outline" asChild>
                                    <Link href="/usuarios">Cancelar</Link>
                                </Button>
                                <Button
                                    type="submit"
                                    disabled={processing}
                                    className="bg-[#002A8D] hover:bg-[#001f6b]"
                                >
                                    <Save className="mr-1.5 size-4" />
                                    {esEdicion
                                        ? 'Guardar cambios'
                                        : 'Crear usuario'}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
