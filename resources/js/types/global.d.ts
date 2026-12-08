import type { Auth } from '@/types/auth';

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            demo: {
                activo: boolean;
            };
            flash?: {
                success?: string | null;
                error?: string | null;
            };
            contadores?: {
                actividades_vencidas: number;
                aprobaciones_pendientes?: number;
            };
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
