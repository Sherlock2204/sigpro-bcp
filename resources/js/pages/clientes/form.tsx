import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Lock, Save } from 'lucide-react';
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

type ClienteEdit = {
    id: number;
    tipo_documento: string;
    documento: string;
    nombres: string;
    razon_social: string;
    telefono: string;
    email: string;
    direccion: string;
    ingreso_mensual: string;
    score_crediticio: number;
    fecha_nacimiento: string;
};

export default function ClienteForm({
    cliente,
}: {
    cliente: ClienteEdit | null;
}) {
    const esEdicion = cliente !== null;

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Panel de control', href: '/dashboard' },
        { title: 'Clientes (MDM)', href: '/clientes' },
        {
            title: esEdicion ? 'Editar cliente' : 'Registrar cliente',
            href: esEdicion
                ? `/clientes/${cliente.id}/edit`
                : '/clientes/create',
        },
    ];

    const { data, setData, post, put, processing, errors } = useForm({
        tipo_documento: cliente?.tipo_documento ?? 'DNI',
        documento: cliente?.documento ?? '',
        nombres: cliente?.nombres ?? '',
        razon_social: cliente?.razon_social ?? '',
        telefono: cliente?.telefono ?? '',
        email: cliente?.email ?? '',
        direccion: cliente?.direccion ?? '',
        ingreso_mensual: cliente?.ingreso_mensual ?? '3500',
        score_crediticio: cliente?.score_crediticio ?? 680,
        fecha_nacimiento: cliente?.fecha_nacimiento ?? '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (esEdicion) {
            put(`/clientes/${cliente.id}`);
        } else {
            post('/clientes');
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head
                title={esEdicion ? 'Editar cliente MDM' : 'Registrar cliente MDM'}
            />

            <div className="mx-auto flex w-full max-w-2xl flex-1 flex-col gap-4 p-4 md:p-6">
                <div>
                    <Button variant="ghost" size="sm" asChild>
                        <Link href="/clientes">
                            <ArrowLeft className="mr-1.5 size-4" />
                            Volver al maestro de clientes
                        </Link>
                    </Button>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>
                            {esEdicion
                                ? 'Actualizar cliente (MDM)'
                                : 'Registrar cliente en el maestro único'}
                        </CardTitle>
                        <CardDescription>
                            El DNI/RUC es único en toda la plataforma. Teléfono,
                            correo, dirección e ingreso mensual se almacenan
                            cifrados.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-4">
                            <div className="grid gap-4 sm:grid-cols-3">
                                <div className="space-y-1.5">
                                    <Label htmlFor="tipo_documento">Tipo</Label>
                                    <Select
                                        value={data.tipo_documento}
                                        onValueChange={(v) =>
                                            setData('tipo_documento', v)
                                        }
                                    >
                                        <SelectTrigger id="tipo_documento">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="DNI">
                                                DNI (8 dígitos)
                                            </SelectItem>
                                            <SelectItem value="RUC">
                                                RUC (11 dígitos)
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                    <InputError
                                        message={errors.tipo_documento}
                                    />
                                </div>
                                <div className="space-y-1.5 sm:col-span-2">
                                    <Label htmlFor="documento">
                                        Número de documento
                                    </Label>
                                    <Input
                                        id="documento"
                                        placeholder={
                                            data.tipo_documento === 'RUC'
                                                ? '20123456789'
                                                : '71234567'
                                        }
                                        value={data.documento}
                                        onChange={(e) =>
                                            setData('documento', e.target.value)
                                        }
                                        required
                                    />
                                    <InputError message={errors.documento} />
                                </div>
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="nombres">
                                        Nombres y apellidos / Titular
                                    </Label>
                                    <Input
                                        id="nombres"
                                        value={data.nombres}
                                        onChange={(e) =>
                                            setData('nombres', e.target.value)
                                        }
                                        required
                                    />
                                    <InputError message={errors.nombres} />
                                </div>
                                <div className="space-y-1.5">
                                    <Label htmlFor="razon_social">
                                        Razón social (solo RUC)
                                    </Label>
                                    <Input
                                        id="razon_social"
                                        value={data.razon_social}
                                        onChange={(e) =>
                                            setData(
                                                'razon_social',
                                                e.target.value,
                                            )
                                        }
                                    />
                                    <InputError message={errors.razon_social} />
                                </div>
                            </div>

                            <div className="rounded-lg border bg-muted/30 p-3.5">
                                <div className="mb-3 flex items-center gap-1.5 text-xs font-medium text-muted-foreground">
                                    <Lock className="size-3.5" />
                                    Campos personales protegidos con cifrado en
                                    reposo
                                </div>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="space-y-1.5">
                                        <Label htmlFor="telefono">
                                            Teléfono
                                        </Label>
                                        <Input
                                            id="telefono"
                                            value={data.telefono}
                                            onChange={(e) =>
                                                setData(
                                                    'telefono',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                        <InputError message={errors.telefono} />
                                    </div>
                                    <div className="space-y-1.5">
                                        <Label htmlFor="email">Correo</Label>
                                        <Input
                                            id="email"
                                            type="email"
                                            value={data.email}
                                            onChange={(e) =>
                                                setData('email', e.target.value)
                                            }
                                        />
                                        <InputError message={errors.email} />
                                    </div>
                                    <div className="space-y-1.5 sm:col-span-2">
                                        <Label htmlFor="direccion">
                                            Dirección
                                        </Label>
                                        <Input
                                            id="direccion"
                                            value={data.direccion}
                                            onChange={(e) =>
                                                setData(
                                                    'direccion',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                        <InputError
                                            message={errors.direccion}
                                        />
                                    </div>
                                    <div className="space-y-1.5">
                                        <Label htmlFor="ingreso_mensual">
                                            Ingreso mensual (S/)
                                        </Label>
                                        <Input
                                            id="ingreso_mensual"
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            value={data.ingreso_mensual}
                                            onChange={(e) =>
                                                setData(
                                                    'ingreso_mensual',
                                                    e.target.value,
                                                )
                                            }
                                            required
                                        />
                                        <InputError
                                            message={errors.ingreso_mensual}
                                        />
                                    </div>
                                    <div className="space-y-1.5">
                                        <Label htmlFor="fecha_nacimiento">
                                            Fecha de nacimiento
                                        </Label>
                                        <Input
                                            id="fecha_nacimiento"
                                            type="date"
                                            value={data.fecha_nacimiento}
                                            onChange={(e) =>
                                                setData(
                                                    'fecha_nacimiento',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                        <InputError
                                            message={errors.fecha_nacimiento}
                                        />
                                    </div>
                                </div>
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="score_crediticio">
                                    Score crediticio simulado (300–999)
                                </Label>
                                <Input
                                    id="score_crediticio"
                                    type="number"
                                    min={300}
                                    max={999}
                                    value={data.score_crediticio}
                                    onChange={(e) =>
                                        setData(
                                            'score_crediticio',
                                            Number(e.target.value),
                                        )
                                    }
                                    required
                                />
                                <InputError message={errors.score_crediticio} />
                            </div>

                            <div className="flex justify-end gap-2 pt-2">
                                <Button variant="outline" asChild>
                                    <Link href="/clientes">Cancelar</Link>
                                </Button>
                                <Button
                                    type="submit"
                                    disabled={processing}
                                    className="bg-[#002A8D] hover:bg-[#001f6b]"
                                >
                                    <Save className="mr-1.5 size-4" />
                                    {esEdicion
                                        ? 'Guardar cambios'
                                        : 'Registrar cliente'}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
