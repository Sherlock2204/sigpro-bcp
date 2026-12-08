import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    BarChart3,
    CheckSquare,
    ChevronDown,
    FileSpreadsheet,
    FileStack,
    GitBranch,
    Landmark,
    LayoutGrid,
    Lock,
    Scale,
    ShieldCheck,
    Sliders,
    Smartphone,
    Users,
    Zap,
} from 'lucide-react';
import { useState } from 'react';
import { DemoBanner } from '@/components/demo-banner';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { dashboard, login, register } from '@/routes';

const MODULOS = [
    {
        numero: '01',
        titulo: 'Usuarios y RBAC',
        descripcion:
            '5 roles con mínimo privilegio, activación controlada, políticas estrictas y 2FA TOTP opcional.',
        icon: Users,
    },
    {
        numero: '02',
        titulo: 'Procesos y Catálogos',
        descripcion:
            'Macroprocesos TOGAF/ArchiMate, pasos AS-IS vs. TO-BE del MP-02, productos y maestro único de clientes (MDM).',
        icon: GitBranch,
    },
    {
        numero: '03',
        titulo: 'Actividades y SLA',
        descripcion:
            'Tareas automáticas por estado, semáforo de vencimiento, alertas operativas y reasignación por supervisor.',
        icon: CheckSquare,
    },
    {
        numero: '04',
        titulo: 'Solicitudes Omnicanal',
        descripcion:
            'Ingreso único desde Agencia, Web y App Móvil con correlativo atómico, documentos privados e historial inmutable.',
        icon: FileStack,
    },
    {
        numero: '05',
        titulo: 'Aprobaciones y Motor BRMS',
        descripcion:
            'Reglas configurables por prioridad y grupos AND: aprobación automática para montos bajos y derivación a analista senior.',
        icon: Scale,
    },
    {
        numero: '06',
        titulo: 'Indicadores y Líneas Base',
        descripcion:
            '5 KPIs clave calculados en snapshots programados con caché versionada y comparación frente a supuestos AS-IS.',
        icon: BarChart3,
    },
    {
        numero: '07',
        titulo: 'Reportes PDF y Excel',
        descripcion:
            'Desempeño por periodo, analista, canal y reporte referencial tipo SBS con descarga inmediata.',
        icon: FileSpreadsheet,
    },
    {
        numero: '08',
        titulo: 'Panel de Control por Rol',
        descripcion:
            'Vista ejecutiva Antes vs. Después para supervisores y bandejas operativas enfocadas para asesores y analistas.',
        icon: LayoutGrid,
    },
];

const CUENTAS_DEMO = [
    {
        rol: 'Supervisor',
        correo: 'supervisor@sigpro-bcp.test',
        enfoque: 'Panel Antes vs. Después, procesos MP-02, indicadores y reasignación',
    },
    {
        rol: 'Asesor de Agencia',
        correo: 'asesor@sigpro-bcp.test',
        enfoque: 'Registro de solicitudes (Huacho), subsanación y desembolso',
    },
    {
        rol: 'Analista de Riesgos',
        correo: 'analista@sigpro-bcp.test',
        enfoque: 'Bandeja de evaluación y dictamen con motor de reglas',
    },
    {
        rol: 'Analista Senior',
        correo: 'senior@sigpro-bcp.test',
        enfoque: 'Evaluación de montos altos (> S/ 20,000, permiso senior)',
    },
    {
        rol: 'Administrador',
        correo: 'admin@sigpro-bcp.test',
        enfoque: 'Gestión de usuarios, catálogo de productos y motor BRMS (sin aprobar)',
    },
    {
        rol: 'Auditor (solo lectura)',
        correo: 'auditor@sigpro-bcp.test',
        enfoque: 'Consulta íntegra, historial inmutable y reporte tipo SBS',
    },
];

export default function Welcome({
    canRegister = true,
}: {
    canRegister?: boolean;
}) {
    const { auth, demo } = usePage().props;
    const [mostrarCuentas, setMostrarCuentas] = useState(false);

    return (
        <div className="flex min-h-svh flex-col bg-slate-50 text-slate-900 dark:bg-background dark:text-foreground">
            <Head title="SIGPRO-BCP — Gestión del Proceso de Evaluación Crediticia" />

            <DemoBanner />

            {/* Encabezado institucional */}
            <header className="sticky top-0 z-20 border-b border-blue-950/20 bg-[#002A8D] text-white shadow-sm">
                <div className="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3.5 sm:px-6">
                    <div className="flex items-center gap-3">
                        <div className="flex size-9 items-center justify-center rounded-lg bg-white/10 ring-1 ring-white/20">
                            <Landmark className="size-5 text-[#FF7800]" />
                        </div>
                        <div className="leading-tight">
                            <div className="text-base font-bold tracking-tight">
                                SIGPRO-BCP
                            </div>
                            <div className="text-[11px] text-blue-100/90">
                                Evaluación Crediticia y Desembolso · MP-02
                            </div>
                        </div>
                    </div>

                    <nav className="flex items-center gap-2 sm:gap-3">
                        <Button
                            variant="ghost"
                            size="sm"
                            asChild
                            className="hidden text-blue-100 hover:bg-white/10 hover:text-white sm:inline-flex"
                        >
                            <Link href="/canal-digital">
                                <Smartphone className="mr-1.5 size-4 text-[#FF7800]" />
                                Canal Digital
                            </Link>
                        </Button>

                        {auth.user ? (
                            <Button
                                size="sm"
                                asChild
                                className="bg-[#FF7800] text-white hover:bg-[#e56c00]"
                            >
                                <Link href={dashboard()}>
                                    Ir al Panel
                                    <ArrowRight className="ml-1.5 size-4" />
                                </Link>
                            </Button>
                        ) : (
                            <>
                                <Button
                                    size="sm"
                                    asChild
                                    className="bg-[#FF7800] text-white hover:bg-[#e56c00]"
                                >
                                    <Link href={login()}>Iniciar sesión</Link>
                                </Button>
                                {canRegister && (
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        asChild
                                        className="hidden border-white/30 bg-transparent text-white hover:bg-white/10 hover:text-white md:inline-flex"
                                    >
                                        <Link href={register()}>
                                            Solicitar acceso
                                        </Link>
                                    </Button>
                                )}
                            </>
                        )}
                    </nav>
                </div>
            </header>

            <main className="flex-1">
                {/* Hero */}
                <section className="relative overflow-hidden border-b bg-gradient-to-br from-[#002A8D] via-[#0035B0] to-[#001D66] text-white">
                    <div className="mx-auto grid max-w-6xl gap-10 px-4 py-14 sm:px-6 lg:grid-cols-12 lg:items-center lg:py-20">
                        <div className="space-y-6 lg:col-span-7">
                            <div className="flex flex-wrap items-center gap-2">
                                <Badge className="border-white/20 bg-white/10 text-blue-50 hover:bg-white/15">
                                    Arquitectura Empresarial · TOGAF / ArchiMate
                                </Badge>
                                <Badge className="border-[#FF7800]/50 bg-[#FF7800]/20 text-orange-100 hover:bg-[#FF7800]/25">
                                    Macroproceso MP-02
                                </Badge>
                            </div>

                            <h1 className="text-3xl font-bold tracking-tight sm:text-4xl lg:text-5xl">
                                Modernización integral del proceso de{' '}
                                <span className="text-[#FF9E44]">
                                    Evaluación Crediticia y Desembolso
                                </span>
                            </h1>

                            <p className="max-w-2xl text-base leading-relaxed text-blue-100 sm:text-lg">
                                Plataforma web que unifica el ingreso omnicanal
                                (Agencia, Web y App Móvil), centraliza el
                                maestro único de clientes (MDM), automatiza
                                aprobaciones de bajo riesgo con un motor de
                                reglas configurable (BRMS) y demuestra la mejora{' '}
                                <strong className="text-white">
                                    Antes vs. Después
                                </strong>{' '}
                                con trazabilidad completa.
                            </p>

                            <div className="flex flex-wrap items-center gap-3 pt-1">
                                <Button
                                    size="lg"
                                    asChild
                                    className="bg-[#FF7800] text-white shadow-md hover:bg-[#e56c00]"
                                >
                                    <Link
                                        href={
                                            auth.user ? dashboard() : login()
                                        }
                                    >
                                        {auth.user
                                            ? 'Abrir Panel de Control'
                                            : 'Acceder al sistema'}
                                        <ArrowRight className="ml-2 size-4" />
                                    </Link>
                                </Button>

                                <Button
                                    size="lg"
                                    variant="outline"
                                    asChild
                                    className="border-white/30 bg-white/10 text-white hover:bg-white/20 hover:text-white"
                                >
                                    <Link href="/canal-digital">
                                        <Smartphone className="mr-2 size-4 text-[#FF9E44]" />
                                        Simulador Canal Digital
                                    </Link>
                                </Button>
                            </div>

                            <div className="flex flex-wrap gap-x-6 gap-y-2 pt-2 text-xs text-blue-100/90">
                                <span className="inline-flex items-center gap-1.5">
                                    <Zap className="size-3.5 text-[#FF9E44]" />
                                    Aprobación automática ≤ S/ 5,000
                                </span>
                                <span className="inline-flex items-center gap-1.5">
                                    <Lock className="size-3.5 text-[#FF9E44]" />
                                    Historial append-only inmutable
                                </span>
                                <span className="inline-flex items-center gap-1.5">
                                    <ShieldCheck className="size-3.5 text-[#FF9E44]" />
                                    Datos sensibles cifrados y reporte tipo SBS
                                </span>
                            </div>
                        </div>

                        {/* Tarjeta comparativa AS-IS vs TO-BE */}
                        <div className="lg:col-span-5">
                            <div className="rounded-2xl border border-white/15 bg-white/10 p-6 shadow-xl backdrop-blur-md">
                                <div className="mb-4 flex items-center justify-between gap-2">
                                    <div>
                                        <p className="text-xs font-semibold tracking-wider text-orange-200 uppercase">
                                            Impacto proyectado (TO-BE)
                                        </p>
                                        <h2 className="text-lg font-semibold text-white">
                                            Mejora sobre línea base AS-IS
                                        </h2>
                                    </div>
                                    <Badge
                                        variant="outline"
                                        className="border-amber-300/60 bg-amber-400/15 text-[11px] text-amber-100"
                                    >
                                        Supuesto académico
                                    </Badge>
                                </div>

                                <div className="grid grid-cols-2 gap-3">
                                    <div className="rounded-xl border border-white/10 bg-slate-950/25 p-3.5">
                                        <div className="text-xs text-blue-200">
                                            Tiempo promedio
                                        </div>
                                        <div className="mt-1 flex items-baseline gap-2">
                                            <span className="text-xs text-blue-200/70 line-through">
                                                72 h
                                            </span>
                                            <span className="text-2xl font-bold text-emerald-300">
                                                &lt; 12 h
                                            </span>
                                        </div>
                                        <div className="mt-1 text-[11px] text-blue-100/80">
                                            Reducción &gt; 80 % del ciclo
                                        </div>
                                    </div>

                                    <div className="rounded-xl border border-white/10 bg-slate-950/25 p-3.5">
                                        <div className="text-xs text-blue-200">
                                            Cumplimiento SLA
                                        </div>
                                        <div className="mt-1 flex items-baseline gap-2">
                                            <span className="text-xs text-blue-200/70 line-through">
                                                60 %
                                            </span>
                                            <span className="text-2xl font-bold text-emerald-300">
                                                &gt; 88 %
                                            </span>
                                        </div>
                                        <div className="mt-1 text-[11px] text-blue-100/80">
                                            Control activo por alertas
                                        </div>
                                    </div>

                                    <div className="rounded-xl border border-white/10 bg-slate-950/25 p-3.5">
                                        <div className="text-xs text-blue-200">
                                            Aprob. automática
                                        </div>
                                        <div className="mt-1 flex items-baseline gap-2">
                                            <span className="text-xs text-blue-200/70 line-through">
                                                0 %
                                            </span>
                                            <span className="text-2xl font-bold text-orange-300">
                                                ~33 %
                                            </span>
                                        </div>
                                        <div className="mt-1 text-[11px] text-blue-100/80">
                                            Motor de reglas BRMS (R04)
                                        </div>
                                    </div>

                                    <div className="rounded-xl border border-white/10 bg-slate-950/25 p-3.5">
                                        <div className="text-xs text-blue-200">
                                            Tasa de abandono
                                        </div>
                                        <div className="mt-1 flex items-baseline gap-2">
                                            <span className="text-xs text-blue-200/70 line-through">
                                                25 %
                                            </span>
                                            <span className="text-2xl font-bold text-emerald-300">
                                                &lt; 8 %
                                            </span>
                                        </div>
                                        <div className="mt-1 text-[11px] text-blue-100/80">
                                            Omnicanalidad sin reprocesos
                                        </div>
                                    </div>
                                </div>

                                <p className="mt-4 text-[11px] leading-relaxed text-blue-100/75">
                                    Las cifras AS-IS corresponden a supuestos
                                    académicos documentados en el módulo de
                                    Líneas Base y se contrastan dinámicamente
                                    con los datos simulados del sistema.
                                </p>
                            </div>
                        </div>
                    </div>
                </section>

                {/* Módulos implementados */}
                <section className="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:py-16">
                    <div className="mb-8 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <div className="inline-flex items-center gap-1.5 text-xs font-semibold tracking-wider text-[#002A8D] uppercase dark:text-blue-400">
                                <Sliders className="size-3.5 text-[#FF7800]" />
                                Arquitectura funcional completa
                            </div>
                            <h2 className="mt-1 text-2xl font-bold tracking-tight sm:text-3xl">
                                8 módulos integrados sobre flujo único
                            </h2>
                        </div>
                        <p className="max-w-md text-sm text-muted-foreground">
                            Construido en Laravel 12, React 19, Inertia y
                            Tailwind CSS con separación de servicios, políticas
                            y pruebas automatizadas.
                        </p>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        {MODULOS.map((modulo) => {
                            const Icon = modulo.icon;
                            return (
                                <Card
                                    key={modulo.numero}
                                    className="border-slate-200/80 transition hover:border-[#002A8D]/40 hover:shadow-md dark:border-border"
                                >
                                    <CardHeader className="pb-2">
                                        <div className="mb-2 flex items-center justify-between">
                                            <div className="flex size-9 items-center justify-center rounded-lg bg-[#002A8D]/10 text-[#002A8D] dark:bg-blue-500/15 dark:text-blue-300">
                                                <Icon className="size-4" />
                                            </div>
                                            <span className="font-mono text-xs font-semibold text-muted-foreground">
                                                M{modulo.numero}
                                            </span>
                                        </div>
                                        <CardTitle className="text-base">
                                            {modulo.titulo}
                                        </CardTitle>
                                    </CardHeader>
                                    <CardContent>
                                        <CardDescription className="text-xs leading-relaxed">
                                            {modulo.descripcion}
                                        </CardDescription>
                                    </CardContent>
                                </Card>
                            );
                        })}
                    </div>
                </section>

                {/* Referencia rápida de cuentas demo (solo si SIGPRO_MODO_DEMO=true) */}
                {demo?.activo && (
                    <section className="border-t bg-white py-10 dark:bg-card/40">
                        <div className="mx-auto max-w-6xl px-4 sm:px-6">
                            <Card className="border-amber-200/80 bg-amber-50/40 dark:border-amber-900/50 dark:bg-amber-950/20">
                                <CardHeader className="pb-3">
                                    <div className="flex flex-wrap items-center justify-between gap-3">
                                        <div>
                                            <CardTitle className="text-base">
                                                Accesos de demostración
                                                académica
                                            </CardTitle>
                                            <CardDescription className="text-xs">
                                                Contraseña común para todos los
                                                usuarios sembrados:{' '}
                                                <code className="rounded bg-muted px-1.5 py-0.5 font-mono font-semibold text-foreground">
                                                    password
                                                </code>
                                            </CardDescription>
                                        </div>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            onClick={() =>
                                                setMostrarCuentas((v) => !v)
                                            }
                                        >
                                            {mostrarCuentas
                                                ? 'Ocultar credenciales'
                                                : 'Ver roles y credenciales'}
                                            <ChevronDown
                                                className={`ml-1.5 size-4 transition-transform ${
                                                    mostrarCuentas
                                                        ? 'rotate-180'
                                                        : ''
                                                }`}
                                            />
                                        </Button>
                                    </div>
                                </CardHeader>

                                {mostrarCuentas && (
                                    <CardContent className="pt-0">
                                        <div className="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                                            {CUENTAS_DEMO.map((cuenta) => (
                                                <div
                                                    key={cuenta.correo}
                                                    className="rounded-lg border bg-background p-3 text-xs"
                                                >
                                                    <div className="font-semibold text-[#002A8D] dark:text-blue-300">
                                                        {cuenta.rol}
                                                    </div>
                                                    <div className="mt-0.5 font-mono text-[11px] text-foreground">
                                                        {cuenta.correo}
                                                    </div>
                                                    <div className="mt-1 text-[11px] text-muted-foreground">
                                                        {cuenta.enfoque}
                                                    </div>
                                                </div>
                                            ))}
                                        </div>
                                    </CardContent>
                                )}
                            </Card>
                        </div>
                    </section>
                )}
            </main>

            {/* Pie de página */}
            <footer className="border-t bg-white py-6 text-xs text-muted-foreground dark:bg-background">
                <div className="mx-auto flex max-w-6xl flex-col items-center justify-between gap-2 px-4 text-center sm:flex-row sm:px-6 sm:text-left">
                    <div>
                        <span className="font-semibold text-foreground">
                            SIGPRO-BCP
                        </span>{' '}
                        · Gerencia de Tecnologías de Información (UNJFSC — Grupo
                        03)
                    </div>
                    <div>
                        Proyecto académico independiente · Todos los datos e
                        indicadores son simulados.
                    </div>
                </div>
            </footer>
        </div>
    );
}
