import { Head, Link, useForm } from '@inertiajs/react';
import {
    CheckCircle2,
    Globe,
    Landmark,
    Send,
    Smartphone,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { DemoBanner } from '@/components/demo-banner';
import { EstadoSolicitudBadge } from '@/components/estado-badge';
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

type Producto = {
    id: number;
    codigo: string;
    nombre: string;
    tasa_referencial_anual: number;
    sla_horas: number;
    monto_min: number;
    monto_max: number;
    plazo_max_meses: number;
};

type Confirmacion = {
    codigo: string;
    estado: string;
    estado_label: string;
    canal: string;
    monto: number;
    cuota_estimada: number;
    aprobacion_automatica?: boolean;
    resultado_motor_label?: string | null;
    fecha_limite: string | null;
};

type Props = {
    productos: Producto[];
    confirmacion: Confirmacion | null;
};

export default function CanalDigitalIndex({ productos, confirmacion }: Props) {
    const productoInicial = productos[0] ?? null;

    const { data, setData, transform, post, processing, errors } = useForm({
        website: '',
        canal: 'movil',
        tipo_documento: 'DNI',
        documento: '',
        nombres: '',
        telefono: '',
        email: '',
        ingreso_mensual: '4500',
        score_crediticio: '750',
        producto_id: productoInicial ? String(productoInicial.id) : '',
        monto: '3500',
        plazo_meses: '18',
        documentos_completos: true,
    });

    const productoActual = productos.find(
        (p) => String(p.id) === data.producto_id,
    );

    const submit = (e: FormEvent) => {
        e.preventDefault();
        transform((d) => ({
            ...d,
            producto_id: Number(d.producto_id),
            ingreso_mensual: Number(d.ingreso_mensual),
            score_crediticio: Number(d.score_crediticio),
            monto: Number(d.monto),
            plazo_meses: Number(d.plazo_meses),
        }));
        post('/canal-digital');
    };

    return (
        <div className="min-h-svh bg-slate-50 dark:bg-background">
            <DemoBanner />
            <header className="border-b bg-[#002A8D] text-white">
                <div className="mx-auto flex max-w-2xl items-center justify-between px-4 py-3">
                    <Link href="/" className="flex items-center gap-2 hover:opacity-90">
                        <Landmark className="size-5 text-[#FF7800]" />
                        <div>
                            <div className="text-sm font-bold tracking-tight">
                                SIGPRO-BCP · Canal Digital
                            </div>
                            <div className="text-[11px] text-blue-100">
                                Simulador académico (Web / App Móvil)
                            </div>
                        </div>
                    </Link>
                    <Button
                        variant="secondary"
                        size="sm"
                        asChild
                        className="text-xs"
                    >
                        <Link href="/login">Acceso interno</Link>
                    </Button>
                </div>
            </header>

            <main className="mx-auto max-w-2xl space-y-5 px-4 py-6">
                <Head title="Simulador de Canal Digital — SIGPRO-BCP" />

                {confirmacion && (
                    <Card className="border-emerald-400 bg-emerald-50/70 dark:border-emerald-800 dark:bg-emerald-950/40">
                        <CardHeader className="pb-2">
                            <div className="flex items-center gap-2 text-emerald-800 dark:text-emerald-200">
                                <CheckCircle2 className="size-5" />
                                <CardTitle className="text-lg">
                                    Solicitud recibida: {confirmacion.codigo}
                                </CardTitle>
                            </div>
                            <CardDescription>
                                Ingresó al flujo único omnicanal (
                                {confirmacion.canal}) con trazabilidad completa.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-2 text-sm">
                            <div className="flex flex-wrap items-center gap-2">
                                <span>Estado actual:</span>
                                <EstadoSolicitudBadge
                                    estado={confirmacion.estado}
                                    label={confirmacion.estado_label}
                                />
                                {confirmacion.aprobacion_automatica && (
                                    <Badge className="bg-emerald-600 text-white">
                                        Aprobación automática (Motor BRMS)
                                    </Badge>
                                )}
                            </div>
                            <div className="text-xs text-muted-foreground">
                                Monto: S/{' '}
                                {confirmacion.monto.toLocaleString('es-PE', {
                                    minimumFractionDigits: 2,
                                })}{' '}
                                · Cuota referencial: S/{' '}
                                {confirmacion.cuota_estimada.toFixed(2)} · SLA
                                límite: {confirmacion.fecha_limite}
                            </div>
                        </CardContent>
                    </Card>
                )}

                <Card>
                    <CardHeader>
                        <div className="flex items-center justify-between gap-2">
                            <CardTitle className="text-xl">
                                Solicita tu crédito digital
                            </CardTitle>
                            <Badge variant="outline">Simulador académico</Badge>
                        </div>
                        <CardDescription>
                            Envía una solicitud simulando los canales Web o App
                            Móvil. Ingresa por el mismo{' '}
                            <code>SolicitudService</code> que una agencia.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-4">
                            {/* Campo trampa oculto anti-bots */}
                            <input
                                type="text"
                                name="website"
                                value={data.website}
                                onChange={(e) =>
                                    setData('website', e.target.value)
                                }
                                tabIndex={-1}
                                autoComplete="off"
                                className="hidden"
                                aria-hidden="true"
                            />

                            <div className="grid grid-cols-2 gap-3">
                                <button
                                    type="button"
                                    onClick={() => setData('canal', 'movil')}
                                    className={`flex items-center justify-center gap-2 rounded-lg border p-3 text-sm font-medium transition ${
                                        data.canal === 'movil'
                                            ? 'border-[#002A8D] bg-[#002A8D]/10 text-[#002A8D] dark:border-blue-400 dark:text-blue-200'
                                            : 'hover:bg-muted'
                                    }`}
                                >
                                    <Smartphone className="size-4" />
                                    App Banca Móvil
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setData('canal', 'web')}
                                    className={`flex items-center justify-center gap-2 rounded-lg border p-3 text-sm font-medium transition ${
                                        data.canal === 'web'
                                            ? 'border-[#002A8D] bg-[#002A8D]/10 text-[#002A8D] dark:border-blue-400 dark:text-blue-200'
                                            : 'hover:bg-muted'
                                    }`}
                                >
                                    <Globe className="size-4" />
                                    Vía BCP Web
                                </button>
                            </div>

                            <div className="grid gap-3 sm:grid-cols-3">
                                <div className="space-y-1">
                                    <Label>Tipo doc.</Label>
                                    <Select
                                        value={data.tipo_documento}
                                        onValueChange={(v) =>
                                            setData('tipo_documento', v)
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
                                <div className="space-y-1 sm:col-span-2">
                                    <Label>Número de documento</Label>
                                    <Input
                                        placeholder="71234567"
                                        value={data.documento}
                                        onChange={(e) =>
                                            setData('documento', e.target.value)
                                        }
                                        required
                                    />
                                    <InputError message={errors.documento} />
                                </div>
                            </div>

                            <div className="space-y-1">
                                <Label>Nombres completos</Label>
                                <Input
                                    value={data.nombres}
                                    onChange={(e) =>
                                        setData('nombres', e.target.value)
                                    }
                                    required
                                />
                                <InputError message={errors.nombres} />
                            </div>

                            <div className="grid gap-3 sm:grid-cols-2">
                                <div className="space-y-1">
                                    <Label>Ingreso mensual (S/)</Label>
                                    <Input
                                        type="number"
                                        step="0.01"
                                        value={data.ingreso_mensual}
                                        onChange={(e) =>
                                            setData(
                                                'ingreso_mensual',
                                                e.target.value,
                                            )
                                        }
                                        required
                                    />
                                </div>
                                <div className="space-y-1">
                                    <Label>
                                        Score crediticio simulado (300–999)
                                    </Label>
                                    <Input
                                        type="number"
                                        min={300}
                                        max={999}
                                        value={data.score_crediticio}
                                        onChange={(e) =>
                                            setData(
                                                'score_crediticio',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </div>
                            </div>

                            <div className="space-y-1">
                                <Label>Producto</Label>
                                <Select
                                    value={data.producto_id}
                                    onValueChange={(v) =>
                                        setData('producto_id', v)
                                    }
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
                                                {p.nombre} (S/{' '}
                                                {Number(
                                                    p.monto_min,
                                                ).toLocaleString('es-PE')}{' '}
                                                – S/{' '}
                                                {Number(
                                                    p.monto_max,
                                                ).toLocaleString('es-PE')}
                                                )
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="grid gap-3 sm:grid-cols-2">
                                <div className="space-y-1">
                                    <Label>Monto (S/)</Label>
                                    <Input
                                        type="number"
                                        step="0.01"
                                        value={data.monto}
                                        onChange={(e) =>
                                            setData('monto', e.target.value)
                                        }
                                        required
                                    />
                                    <InputError message={errors.monto} />
                                </div>
                                <div className="space-y-1">
                                    <Label>
                                        Plazo (meses, máx.{' '}
                                        {productoActual?.plazo_max_meses ?? 60})
                                    </Label>
                                    <Input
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
                                    <InputError message={errors.plazo_meses} />
                                </div>
                            </div>

                            <div className="flex items-center gap-2">
                                <Checkbox
                                    id="dig_docs"
                                    checked={data.documentos_completos}
                                    onCheckedChange={(v) =>
                                        setData(
                                            'documentos_completos',
                                            v === true,
                                        )
                                    }
                                />
                                <Label
                                    htmlFor="dig_docs"
                                    className="cursor-pointer text-sm"
                                >
                                    Simular envío con documentos digitales
                                    completos
                                </Label>
                            </div>

                            <Button
                                type="submit"
                                disabled={processing}
                                className="w-full bg-[#FF7800] text-white hover:bg-[#e56c00]"
                            >
                                <Send className="mr-1.5 size-4" />
                                Enviar solicitud digital
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            </main>
        </div>
    );
}
