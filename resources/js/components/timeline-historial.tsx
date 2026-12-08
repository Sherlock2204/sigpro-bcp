import { ArrowRight, Bot, ShieldCheck, User as UserIcon } from 'lucide-react';
import { EstadoSolicitudBadge } from '@/components/estado-badge';

export type HistorialItem = {
    id: string;
    actor: string;
    actor_tipo: string;
    estado_anterior: string | null;
    estado_nuevo: string;
    comentario: string;
    created_at: string;
};

export function TimelineHistorial({ items }: { items: HistorialItem[] }) {
    if (items.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                Sin movimientos registrados.
            </p>
        );
    }

    return (
        <ol className="relative space-y-4 border-l-2 border-border pl-5">
            {items.map((item) => (
                <li key={item.id} className="relative">
                    <span className="absolute top-1 -left-[27px] flex size-5 items-center justify-center rounded-full border bg-background">
                        {item.actor_tipo === 'sistema' ? (
                            <Bot className="size-3 text-[#002A8D]" />
                        ) : (
                            <UserIcon className="size-3 text-muted-foreground" />
                        )}
                    </span>
                    <div className="rounded-lg border bg-card p-3 shadow-xs">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div className="flex flex-wrap items-center gap-1.5">
                                {item.estado_anterior && (
                                    <>
                                        <EstadoSolicitudBadge
                                            estado={item.estado_anterior}
                                        />
                                        <ArrowRight className="size-3.5 text-muted-foreground" />
                                    </>
                                )}
                                <EstadoSolicitudBadge
                                    estado={item.estado_nuevo}
                                />
                            </div>
                            <span className="text-xs text-muted-foreground">
                                {item.created_at}
                            </span>
                        </div>
                        <p className="mt-2 text-sm">{item.comentario}</p>
                        <div className="mt-2 flex flex-wrap items-center justify-between gap-2 text-[11px] text-muted-foreground">
                            <span>
                                Actor:{' '}
                                <strong className="text-foreground">
                                    {item.actor}
                                </strong>
                            </span>
                            <span className="inline-flex items-center gap-1 font-mono">
                                <ShieldCheck className="size-3 text-emerald-600" />
                                {item.id.slice(0, 8)}…
                            </span>
                        </div>
                    </div>
                </li>
            ))}
        </ol>
    );
}
