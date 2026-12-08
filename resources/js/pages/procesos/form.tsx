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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';

type ProcesoEdit = {
    id: number;
    codigo: string;
    nombre: string;
    categoria_id: number;
    dominio_togaf: string;
    objetivo: string;
    descripcion: string;
    responsable_id: number | null;
    version: string;
    estado: string;
    tiene_documento: boolean;
};

type Props = {
    proceso: ProcesoEdit | null;
    categorias: { id: number; nombre: string }[];
    responsables: { id: number; name: string }[];
    dominios: string[];
};

export default function ProcesoForm({
    proceso,
    categorias,
    responsables,
    dominios,
}: Props) {
    const esEdicion = proceso !== null;

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Panel de control', href: '/dashboard' },
        { title: 'Procesos', href: '/procesos' },
        {
            title: esEdicion ? `Editar ${proceso.codigo}` : 'Nuevo proceso',
            href: esEdicion
                ? `/procesos/${proceso.id}/edit`
                : '/procesos/create',
        },
    ];

    const { data, setData, transform, post, processing, errors } = useForm<{
        codigo: string;
        nombre: string;
        categoria_id: string;
        dominio_togaf: string;
        objetivo: string;
        descripcion: string;
        responsable_id: string;
        version: string;
        estado: string;
        documento: File | null;
        _method?: string;
    }>({
        codigo: proceso?.codigo ?? '',
        nombre: proceso?.nombre ?? '',
        categoria_id: proceso ? String(proceso.categoria_id) : '',
        dominio_togaf: proceso?.dominio_togaf ?? 'Negocio',
        objetivo: proceso?.objetivo ?? '',
        descripcion: proceso?.descripcion ?? '',
        responsable_id: proceso?.responsable_id
            ? String(proceso.responsable_id)
            : 'ninguno',
        version: proceso?.version ?? '1.0',
        estado: proceso?.estado ?? 'vigente',
        documento: null,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        transform((d) => ({
            ...d,
            categoria_id: d.categoria_id ? Number(d.categoria_id) : '',
            responsable_id:
                d.responsable_id === 'ninguno'
                    ? null
                    : Number(d.responsable_id),
            ...(esEdicion ? { _method: 'put' } : {}),
        }));

        post(esEdicion ? `/procesos/${proceso.id}` : '/procesos', {
            forceFormData: true,
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={esEdicion ? 'Editar proceso' : 'Nuevo proceso'} />

            <div className="mx-auto flex w-full max-w-2xl flex-1 flex-col gap-4 p-4 md:p-6">
                <div>
                    <Button variant="ghost" size="sm" asChild>
                        <Link href="/procesos">
                            <ArrowLeft className="mr-1.5 size-4" />
                            Volver a procesos
                        </Link>
                    </Button>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>
                            {esEdicion
                                ? `Editar proceso ${proceso.codigo}`
                                : 'Registrar proceso organizacional'}
                        </CardTitle>
                        <CardDescription>
                            Clasifica el proceso en la arquitectura TOGAF y
                            adjunta su documentación (PDF o imagen ArchiMate).
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-4">
                            <div className="grid gap-4 sm:grid-cols-3">
                                <div className="space-y-1.5">
                                    <Label htmlFor="codigo">Código</Label>
                                    <Input
                                        id="codigo"
                                        placeholder="MP-05"
                                        value={data.codigo}
                                        onChange={(e) =>
                                            setData('codigo', e.target.value)
                                        }
                                        required
                                    />
                                    <InputError message={errors.codigo} />
                                </div>
                                <div className="space-y-1.5 sm:col-span-2">
                                    <Label htmlFor="nombre">Nombre</Label>
                                    <Input
                                        id="nombre"
                                        value={data.nombre}
                                        onChange={(e) =>
                                            setData('nombre', e.target.value)
                                        }
                                        required
                                    />
                                    <InputError message={errors.nombre} />
                                </div>
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="categoria_id">
                                        Categoría
                                    </Label>
                                    <Select
                                        value={data.categoria_id}
                                        onValueChange={(v) =>
                                            setData('categoria_id', v)
                                        }
                                    >
                                        <SelectTrigger id="categoria_id">
                                            <SelectValue placeholder="Selecciona categoría" />
                                        </SelectTrigger>
                                        <SelectContent>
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
                                    <InputError message={errors.categoria_id} />
                                </div>

                                <div className="space-y-1.5">
                                    <Label htmlFor="dominio_togaf">
                                        Dominio TOGAF
                                    </Label>
                                    <Select
                                        value={data.dominio_togaf}
                                        onValueChange={(v) =>
                                            setData('dominio_togaf', v)
                                        }
                                    >
                                        <SelectTrigger id="dominio_togaf">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {dominios.map((d) => (
                                                <SelectItem key={d} value={d}>
                                                    {d}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError
                                        message={errors.dominio_togaf}
                                    />
                                </div>
                            </div>

                            <div className="grid gap-4 sm:grid-cols-3">
                                <div className="space-y-1.5">
                                    <Label htmlFor="responsable_id">
                                        Responsable
                                    </Label>
                                    <Select
                                        value={data.responsable_id}
                                        onValueChange={(v) =>
                                            setData('responsable_id', v)
                                        }
                                    >
                                        <SelectTrigger id="responsable_id">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="ninguno">
                                                Sin asignar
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
                                </div>
                                <div className="space-y-1.5">
                                    <Label htmlFor="version">Versión</Label>
                                    <Input
                                        id="version"
                                        value={data.version}
                                        onChange={(e) =>
                                            setData('version', e.target.value)
                                        }
                                        required
                                    />
                                    <InputError message={errors.version} />
                                </div>
                                <div className="space-y-1.5">
                                    <Label htmlFor="estado">Estado</Label>
                                    <Select
                                        value={data.estado}
                                        onValueChange={(v) =>
                                            setData('estado', v)
                                        }
                                    >
                                        <SelectTrigger id="estado">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="vigente">
                                                Vigente
                                            </SelectItem>
                                            <SelectItem value="en_revision">
                                                En revisión
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="objetivo">Objetivo</Label>
                                <Textarea
                                    id="objetivo"
                                    rows={2}
                                    value={data.objetivo}
                                    onChange={(e) =>
                                        setData('objetivo', e.target.value)
                                    }
                                    required
                                />
                                <InputError message={errors.objetivo} />
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="descripcion">
                                    Descripción detallada
                                </Label>
                                <Textarea
                                    id="descripcion"
                                    rows={3}
                                    value={data.descripcion}
                                    onChange={(e) =>
                                        setData('descripcion', e.target.value)
                                    }
                                />
                                <InputError message={errors.descripcion} />
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="documento">
                                    Documentación / Diagrama ArchiMate (PDF,
                                    PNG, JPG, máx. 5 MB)
                                </Label>
                                <Input
                                    id="documento"
                                    type="file"
                                    accept=".pdf,.png,.jpg,.jpeg"
                                    onChange={(e) =>
                                        setData(
                                            'documento',
                                            e.target.files?.[0] ?? null,
                                        )
                                    }
                                />
                                {proceso?.tiene_documento && (
                                    <p className="text-xs text-muted-foreground">
                                        Ya existe un archivo adjunto; subir otro
                                        lo reemplazará.
                                    </p>
                                )}
                                <InputError message={errors.documento} />
                            </div>

                            <div className="flex justify-end gap-2 pt-2">
                                <Button variant="outline" asChild>
                                    <Link href="/procesos">Cancelar</Link>
                                </Button>
                                <Button
                                    type="submit"
                                    disabled={processing}
                                    className="bg-[#002A8D] hover:bg-[#001f6b]"
                                >
                                    <Save className="mr-1.5 size-4" />
                                    {esEdicion
                                        ? 'Guardar cambios'
                                        : 'Registrar proceso'}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
