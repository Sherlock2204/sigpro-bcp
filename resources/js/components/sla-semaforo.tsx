import { AlertCircle, CheckCircle2, Clock } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';

type Props = {
    estado: string;
    fechaLimiteIso?: string | null;
    fechaLimiteTexto?: string | null;
    vencida?: boolean;
    enPlazo?: boolean | null;
};

export function SlaSemaforo({
    estado,
    fechaLimiteIso,
    fechaLimiteTexto,
    vencida,
    enPlazo,
}: Props) {
    const [ahoraMs] = useState(() => Date.now());

    if (['aprobada', 'rechazada', 'desembolsada'].includes(estado)) {
        if (enPlazo === true) {
            return (
                <Badge
                    variant="outline"
                    className="gap-1 border-emerald-400 bg-emerald-50 text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300"
                >
                    <CheckCircle2 className="size-3" />
                    Resuelta en plazo
                </Badge>
            );
        }
        if (enPlazo === false) {
            return (
                <Badge
                    variant="outline"
                    className="gap-1 border-red-400 bg-red-50 text-red-800 dark:bg-red-950/40 dark:text-red-300"
                >
                    <AlertCircle className="size-3" />
                    Fuera de plazo
                </Badge>
            );
        }
        return <span className="text-xs text-muted-foreground">—</span>;
    }

    if (vencida) {
        return (
            <Badge variant="destructive" className="gap-1">
                <AlertCircle className="size-3" />
                Vencida ({fechaLimiteTexto ?? 'SLA excedido'})
            </Badge>
        );
    }

    let porVencer = false;
    if (fechaLimiteIso) {
        const diffHoras =
            (new Date(fechaLimiteIso).getTime() - ahoraMs) / 36e5;
        porVencer = diffHoras <= 12;
    }

    if (porVencer) {
        return (
            <Badge
                variant="outline"
                className="gap-1 border-amber-400 bg-amber-50 text-amber-900 dark:bg-amber-950/40 dark:text-amber-200"
            >
                <Clock className="size-3" />
                Por vencer ({fechaLimiteTexto})
            </Badge>
        );
    }

    return (
        <Badge
            variant="outline"
            className="gap-1 border-emerald-400 bg-emerald-50 text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300"
        >
            <Clock className="size-3" />
            En plazo ({fechaLimiteTexto})
        </Badge>
    );
}
