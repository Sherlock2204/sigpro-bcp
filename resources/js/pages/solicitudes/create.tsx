import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, CheckCircle2, Search, Send } from 'lucide-react';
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

type ProductoOption = {
    id: number;
    codigo: string;
    nombre: string;
    tasa_referencial_anual: number;
    sla_horas: number;
    monto_min: number;
    monto_max: number;
    plazo_max_meses: number;
    documentos_requeridos: string[];
};

type AgenciaOption = {
    id: number;
    codigo: string;
    nombre: string;
    ciudad: string;
};

type ClienteEncontrado = {
    id: number;
    tipo_documento: string;
    documento: string;
    nombres: string;
    razon_social: string | null;
    ingreso_mensual: number;
    score_crediticio: number;
};

type Props = {
    productos: ProductoOption[];
    agencias: AgenciaOption[];
    agenciaDefaultId: number | null;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Panel de control', href: '/dashboard' },
    { title: 'Solicitudes', href: '/solicitudes' },
    { title: 'Nueva solicitud', href: '/solicitudes/create' },
];

export default function SolicitudCreate({
    productos,
    agencias,
    agenciaDefaultId,
}: Props) {
    const [docBusqueda, setDocBusqueda] = useState('');
    const [buscando, setBuscando] = useState(false);
    const [clienteEncontrado, setClienteEncontrado] =
        useState<ClienteEncontrado | null>(null);
    const [busquedaRealizada, setBusquedaRealizada] = useState(false);

    const productoInicial = productos[0] ?? null;

    const { data, setData, transform, post, processing, errors } = useForm<{
        cliente_id: number | null;
        cliente: {
            tipo_documento: string;
            documento: string;
            nombres: string;
            razon_social: string;
            telefono: string;
            email: string;
            ingreso_mensual: string;
            score_crediticio: number;
        };
        producto_id: string;
        canal: string;
        agencia_id: string;
        monto: string;
        plazo_meses: string;
        documentos_declarados: string[];
        archivos: File[];
        archivos_tipos: string[];
        enviar_ahora: boolean;
    }>({
        cliente_id: null,
        cliente: {
            tipo_documento: 'DNI',
            documento: '',
            nombres: '',
            razon_social: '',
            telefono: '',
            email: '',
            ingreso_mensual: '3500',
            score_crediticio: 700,
        },
        producto_id: productoInicial ? String(productoInicial.id) : '',
        canal: 'agencia',
        agencia_id: agenciaDefaultId ? String(agenciaDefaultId) : '',
        monto: '4500',
        plazo_meses: '24',
        documentos_declarados: productoInicial?.documentos_requeridos ?? [],
        archivos: [],
        archivos_tipos: [],
        enviar_ahora: true,
    });

    const productoActual = productos.find(
        (p) => String(p.id) === data.producto_id,
    );

    const buscarClienteMdm = async () => {
        if (!docBusqueda.trim()) return;
        setBuscando(true);
        try {
            const resp = await fetch(
                `/clientes/buscar?documento=${encodeURIComponent(docBusqueda.trim())}`,
                { headers: { Accept: 'application/json' } },
            );
            const json = await resp.json();
            setBusquedaRealizada(true);
            if (json.cliente) {
                setClienteEncontrado(json.cliente);
                setData('cliente_id', json.cliente.id);
            } else {
                setClienteEncontrado(null);
                setData((prev) => ({
                    ...prev,
                    cliente_id: null,
                    cliente: {
                        ...prev.cliente,
                        tipo_documento:
                            docBusqueda.trim().length === 11 ? 'RUC' : 'DNI',
                        documento: docBusqueda.trim(),
                    },
                }));
            }
        } finally {
            setBuscando(false);
        }
    };

    const cambiarProducto = (id: string) => {
        const prod = productos.find((p) => String(p.id) === id);
        setData((prev) => ({
            ...prev,
            producto_id: id,
            documentos_declarados: prod?.documentos_requeridos ?? [],
        }));
    };

    const toggleDocDeclarado = (doc: string, checked: boolean) => {
        const next = checked
            ? [...new Set([...data.documentos_declarados, doc])]
            : data.documentos_declarados.filter((d) => d !== doc);
        setData('documentos_declarados', next);
    };

    const onArchivoSeleccionado = (tipo: string, file: File | null) => {
        if (!file) return;
        const idx = data.archivos_tipos.indexOf(tipo);
        const nuevosTipos = [...data.archivos_tipos];
        const nuevosArchivos = [...data.archivos];
        if (idx >= 0) {
            nuevosArchivos[idx] = file;
        } else {
            nuevosTipos.push(tipo);
            nuevosArchivos.push(file);
        }
        setData((prev) => ({
            ...prev,
            archivos_tipos: nuevosTipos,
            archivos: nuevosArchivos,
            documentos_declarados: [
                ...new Set([...prev.documentos_declarados, tipo]),
            ],
        }));
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        transform((d) => ({
            ...d,
            producto_id: Number(d.producto_id),
            agencia_id:
                d.canal === 'agencia' && d.agencia_id
                    ? Number(d.agencia_id)
                    : null,
            monto: Number(d.monto),
            plazo_meses: Number(d.plazo_meses),
        }));
        post('/solicitudes', { forceFormData: true });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Registrar solicitud de crédito" />

            <div className="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-4 p-4 md:p-6">
                <div>
                    <Button variant="ghost" size="sm" asChild>
                        <Link href="/solicitudes">
                            <ArrowLeft className="mr-1.5 size-4" />
                            Volver a solicitudes
                        </Link>
                    </Button>
                </div>

                <form onSubmit={submit} className="space-y-4">
                    <Card>
                        <CardHeader>
                            <CardTitle>
                                1. Identificación del cliente (Maestro MDM)
                            </CardTitle>
                            <CardDescription>
                                Busca por DNI o RUC para evitar duplicados. Si
                                no existe, podrás registrarlo aquí mismo.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="flex gap-2">
                                <Input
                                    value={docBusqueda}
                                    onChange={(e) =>
                                        setDocBusqueda(e.target.value)
                                    }
                                    placeholder="Ingresa DNI (8 dígitos) o RUC (11 dígitos)..."
                                />
                                <Button
                                    type="button"
                                    variant="secondary"
                                    onClick={buscarClienteMdm}
                                    disabled={buscando}
                                >
                                    <Search className="mr-1.5 size-4" />
                                    {buscando ? 'Buscando...' : 'Buscar MDM'}
                                </Button>
                            </div>

                            {clienteEncontrado ? (
                                <div className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-emerald-300 bg-emerald-50 p-3 text-sm dark:border-emerald-800 dark:bg-emerald-950/40">
                                    <div className="space-y-0.5">
                                        <div className="flex items-center gap-1.5 font-semibold text-emerald-900 dark:text-emerald-200">
                                            <CheckCircle2 className="size-4" />
                                            {clienteEncontrado.nombres}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {clienteEncontrado.tipo_documento}{' '}
                                            {clienteEncontrado.documento} ·
                                            Score simulado:{' '}
                                            <strong>
                                                {
                                                    clienteEncontrado.score_crediticio
                                                }
                                            </strong>{' '}
                                            · Ingreso: S/{' '}
                                            {clienteEncontrado.ingreso_mensual.toLocaleString(
                                                'es-PE',
                                            )}
                                        </div>
                                    </div>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() => {
                                            setClienteEncontrado(null);
                                            setData('cliente_id', null);
                                        }}
                                    >
                                        Cambiar cliente
                                    </Button>
                                </div>
                            ) : (
                                <div className="space-y-3 rounded-lg border bg-muted/30 p-3.5">
                                    {busquedaRealizada && (
                                        <p className="text-xs text-amber-800 dark:text-amber-300">
                                            No encontrado en MDM. Completa los
                                            datos para darlo de alta
                                            automáticamente.
                                        </p>
                                    )}
                                    <div className="grid gap-3 sm:grid-cols-3">
                                        <div className="space-y-1">
                                            <Label>Tipo</Label>
                                            <Select
                                                value={
                                                    data.cliente.tipo_documento
                                                }
                                                onValueChange={(v) =>
                                                    setData('cliente', {
                                                        ...data.cliente,
                                                        tipo_documento: v,
                                                    })
                                                }
                                            >
                                                <SelectTrigger>
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem value="DNI">
                                                        DNI
                                                    </SelectItem>
                                                    <SelectItem value="RUC">
                                                        RUC
                                                    </SelectItem>
                                                </SelectContent>
                                            </Select>
                                        </div>
                                        <div className="space-y-1">
                                            <Label>Documento</Label>
                                            <Input
                                                value={data.cliente.documento}
                                                onChange={(e) =>
                                                    setData('cliente', {
                                                        ...data.cliente,
                                                        documento:
                                                            e.target.value,
                                                    })
                                                }
                                                required={!clienteEncontrado}
                                            />
                                            <InputError
                                                message={
                                                    (
                                                        errors as Record<
                                                            string,
                                                            string
                                                        >
                                                    )['cliente.documento']
                                                }
                                            />
                                        </div>
                                        <div className="space-y-1">
                                            <Label>Nombres / Titular</Label>
                                            <Input
                                                value={data.cliente.nombres}
                                                onChange={(e) =>
                                                    setData('cliente', {
                                                        ...data.cliente,
                                                        nombres: e.target.value,
                                                    })
                                                }
                                                required={!clienteEncontrado}
                                            />
                                            <InputError
                                                message={
                                                    (
                                                        errors as Record<
                                                            string,
                                                            string
                                                        >
                                                    )['cliente.nombres']
                                                }
                                            />
                                        </div>
                                    </div>
                                    <div className="grid gap-3 sm:grid-cols-4">
                                        <div className="space-y-1">
                                            <Label>Teléfono</Label>
                                            <Input
                                                value={data.cliente.telefono}
                                                onChange={(e) =>
                                                    setData('cliente', {
                                                        ...data.cliente,
                                                        telefono:
                                                            e.target.value,
                                                    })
                                                }
                                            />
                                        </div>
                                        <div className="space-y-1">
                                            <Label>Email</Label>
                                            <Input
                                                type="email"
                                                value={data.cliente.email}
                                                onChange={(e) =>
                                                    setData('cliente', {
                                                        ...data.cliente,
                                                        email: e.target.value,
                                                    })
                                                }
                                            />
                                        </div>
                                        <div className="space-y-1">
                                            <Label>Ingreso mensual (S/)</Label>
                                            <Input
                                                type="number"
                                                step="0.01"
                                                value={
                                                    data.cliente.ingreso_mensual
                                                }
                                                onChange={(e) =>
                                                    setData('cliente', {
                                                        ...data.cliente,
                                                        ingreso_mensual:
                                                            e.target.value,
                                                    })
                                                }
                                                required={!clienteEncontrado}
                                            />
                                        </div>
                                        <div className="space-y-1">
                                            <Label>Score (sim.)</Label>
                                            <Input
                                                type="number"
                                                min={300}
                                                max={999}
                                                value={
                                                    data.cliente
                                                        .score_crediticio
                                                }
                                                onChange={(e) =>
                                                    setData('cliente', {
                                                        ...data.cliente,
                                                        score_crediticio:
                                                            Number(
                                                                e.target.value,
                                                            ),
                                                    })
                                                }
                                            />
                                        </div>
                                    </div>
                                </div>
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>
                                2. Datos del crédito y canal de ingreso
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label>Producto crediticio</Label>
                                    <Select
                                        value={data.producto_id}
                                        onValueChange={cambiarProducto}
                                    >
                                        <SelectTrigger>
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {productos.map((p) => (
                                                <SelectItem
                                                    key={p.id}
                                                    value={String(p.id)}
                                                >
                                                    {p.nombre} (SLA{' '}
                                                    {p.sla_horas} h)
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError message={errors.producto_id} />
                                </div>

                                <div className="space-y-1.5">
                                    <Label>Canal de ingreso</Label>
                                    <Select
                                        value={data.canal}
                                        onValueChange={(v) =>
                                            setData('canal', v)
                                        }
                                    >
                                        <SelectTrigger>
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="agencia">
                                                Agencia física
                                            </SelectItem>
                                            <SelectItem value="web">
                                                Vía BCP Web
                                            </SelectItem>
                                            <SelectItem value="movil">
                                                App Banca Móvil
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                            </div>

                            {data.canal === 'agencia' && (
                                <div className="space-y-1.5">
                                    <Label>Agencia</Label>
                                    <Select
                                        value={data.agencia_id}
                                        onValueChange={(v) =>
                                            setData('agencia_id', v)
                                        }
                                    >
                                        <SelectTrigger>
                                            <SelectValue placeholder="Selecciona agencia" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {agencias.map((a) => (
                                                <SelectItem
                                                    key={a.id}
                                                    value={String(a.id)}
                                                >
                                                    {a.nombre} ({a.ciudad})
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                            )}

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label htmlFor="monto">
                                        Monto solicitado (S/)
                                    </Label>
                                    <Input
                                        id="monto"
                                        type="number"
                                        step="0.01"
                                        value={data.monto}
                                        onChange={(e) =>
                                            setData('monto', e.target.value)
                                        }
                                        required
                                    />
                                    {productoActual && (
                                        <p className="text-xs text-muted-foreground">
                                            Rango: S/{' '}
                                            {Number(
                                                productoActual.monto_min,
                                            ).toLocaleString('es-PE')}{' '}
                                            a S/{' '}
                                            {Number(
                                                productoActual.monto_max,
                                            ).toLocaleString('es-PE')}
                                        </p>
                                    )}
                                    <InputError message={errors.monto} />
                                </div>

                                <div className="space-y-1.5">
                                    <Label htmlFor="plazo_meses">
                                        Plazo (meses)
                                    </Label>
                                    <Input
                                        id="plazo_meses"
                                        type="number"
                                        min={1}
                                        value={data.plazo_meses}
                                        onChange={(e) =>
                                            setData(
                                                'plazo_meses',
                                                e.target.value,
                                            )
                                        }
                                        required
                                    />
                                    {productoActual && (
                                        <p className="text-xs text-muted-foreground">
                                            Máximo{' '}
                                            {productoActual.plazo_max_meses}{' '}
                                            meses · TEA ref.{' '}
                                            {
                                                productoActual.tasa_referencial_anual
                                            }
                                            %
                                        </p>
                                    )}
                                    <InputError message={errors.plazo_meses} />
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    {productoActual && (
                        <Card>
                            <CardHeader>
                                <CardTitle>
                                    3. Expediente y documentos requeridos
                                </CardTitle>
                                <CardDescription>
                                    Marca los documentos recibidos o adjunta los
                                    archivos (PDF/JPG/PNG, máx. 5 MB). Si falta
                                    alguno, la solicitud quedará con expediente
                                    incompleto.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-3">
                                {productoActual.documentos_requeridos.map(
                                    (doc) => {
                                        const marcado =
                                            data.documentos_declarados.includes(
                                                doc,
                                            );
                                        return (
                                            <div
                                                key={doc}
                                                className="flex flex-col justify-between gap-2 rounded-lg border p-3 sm:flex-row sm:items-center"
                                            >
                                                <div className="flex items-center gap-2.5">
                                                    <Checkbox
                                                        checked={marcado}
                                                        onCheckedChange={(v) =>
                                                            toggleDocDeclarado(
                                                                doc,
                                                                v === true,
                                                            )
                                                        }
                                                    />
                                                    <span className="text-sm font-medium">
                                                        {doc}
                                                    </span>
                                                    {marcado ? (
                                                        <Badge variant="secondary">
                                                            Recibido
                                                        </Badge>
                                                    ) : (
                                                        <Badge variant="outline">
                                                            Pendiente
                                                        </Badge>
                                                    )}
                                                </div>
                                                <Input
                                                    type="file"
                                                    accept=".pdf,.jpg,.jpeg,.png"
                                                    className="max-w-xs text-xs"
                                                    onChange={(e) =>
                                                        onArchivoSeleccionado(
                                                            doc,
                                                            e.target
                                                                .files?.[0] ??
                                                                null,
                                                        )
                                                    }
                                                />
                                            </div>
                                        );
                                    },
                                )}

                                <div className="flex items-center gap-2 pt-2">
                                    <Checkbox
                                        id="enviar_ahora"
                                        checked={data.enviar_ahora}
                                        onCheckedChange={(v) =>
                                            setData('enviar_ahora', v === true)
                                        }
                                    />
                                    <Label
                                        htmlFor="enviar_ahora"
                                        className="cursor-pointer"
                                    >
                                        Enviar inmediatamente a evaluación tras
                                        registrar
                                    </Label>
                                </div>
                            </CardContent>
                        </Card>
                    )}

                    <div className="flex justify-end gap-2">
                        <Button variant="outline" asChild>
                            <Link href="/solicitudes">Cancelar</Link>
                        </Button>
                        <Button
                            type="submit"
                            disabled={processing}
                            className="bg-[#002A8D] hover:bg-[#001f6b]"
                        >
                            <Send className="mr-1.5 size-4" />
                            Registrar solicitud
                        </Button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
