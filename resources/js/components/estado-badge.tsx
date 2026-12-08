import { Badge } from '@/components/ui/badge';

const solicitudStyles: Record<string, string> = {
    registrada:
        'bg-slate-100 text-slate-800 border-slate-300 dark:bg-slate-800 dark:text-slate-200',
    en_evaluacion:
        'bg-blue-100 text-blue-900 border-blue-300 dark:bg-blue-950/70 dark:text-blue-200',
    observada:
        'bg-amber-100 text-amber-900 border-amber-300 dark:bg-amber-950/70 dark:text-amber-200',
    subsanada:
        'bg-indigo-100 text-indigo-900 border-indigo-300 dark:bg-indigo-950/70 dark:text-indigo-200',
    aprobada:
        'bg-emerald-100 text-emerald-900 border-emerald-300 dark:bg-emerald-950/70 dark:text-emerald-200',
    rechazada:
        'bg-red-100 text-red-900 border-red-300 dark:bg-red-950/70 dark:text-red-200',
    desembolsada:
        'bg-[#002A8D] text-white border-[#002A8D] hover:bg-[#002A8D]',
};

const solicitudLabels: Record<string, string> = {
    registrada: 'Registrada',
    en_evaluacion: 'En evaluación',
    observada: 'Observada',
    subsanada: 'Subsanada',
    aprobada: 'Aprobada',
    rechazada: 'Rechazada',
    desembolsada: 'Desembolsada',
};

const actividadStyles: Record<string, string> = {
    pendiente:
        'bg-amber-100 text-amber-900 border-amber-300 dark:bg-amber-950/70 dark:text-amber-200',
    en_progreso:
        'bg-blue-100 text-blue-900 border-blue-300 dark:bg-blue-950/70 dark:text-blue-200',
    completada:
        'bg-emerald-100 text-emerald-900 border-emerald-300 dark:bg-emerald-950/70 dark:text-emerald-200',
    cancelada:
        'bg-neutral-100 text-neutral-700 border-neutral-300 dark:bg-neutral-800 dark:text-neutral-300',
};

export function EstadoSolicitudBadge({
    estado,
    label,
}: {
    estado: string;
    label?: string;
}) {
    return (
        <Badge
            variant="outline"
            className={solicitudStyles[estado] ?? 'bg-muted text-foreground'}
        >
            {label ?? solicitudLabels[estado] ?? estado}
        </Badge>
    );
}

export function EstadoActividadBadge({
    estado,
    label,
}: {
    estado: string;
    label?: string;
}) {
    return (
        <Badge
            variant="outline"
            className={actividadStyles[estado] ?? 'bg-muted text-foreground'}
        >
            {label ?? estado}
        </Badge>
    );
}
