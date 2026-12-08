import { usePage } from '@inertiajs/react';
import { AlertTriangle } from 'lucide-react';

export function DemoBanner() {
    const { demo } = usePage().props;

    if (!demo?.activo) {
        return null;
    }

    return (
        <div
            role="status"
            className="flex w-full items-center justify-center gap-2 border-b border-amber-300 bg-amber-50 px-4 py-1.5 text-center text-xs font-medium text-amber-900 dark:border-amber-800/60 dark:bg-amber-950/60 dark:text-amber-200"
        >
            <AlertTriangle className="size-3.5 shrink-0" aria-hidden="true" />
            <span>Entorno académico — todos los datos son simulados.</span>
        </div>
    );
}
