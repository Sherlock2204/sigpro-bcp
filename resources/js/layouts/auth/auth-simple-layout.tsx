import { Link } from '@inertiajs/react';
import { Landmark } from 'lucide-react';
import { DemoBanner } from '@/components/demo-banner';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        <div className="flex min-h-svh flex-col bg-background">
            <DemoBanner />
            <div className="flex flex-1 flex-col items-center justify-center gap-6 p-6 md:p-10">
                <div className="w-full max-w-sm">
                    <div className="flex flex-col gap-8">
                        <div className="flex flex-col items-center gap-4">
                            <Link
                                href={home()}
                                className="flex flex-col items-center gap-2 font-medium"
                            >
                                <div className="mb-1 flex size-11 items-center justify-center rounded-xl bg-[#002A8D] text-white shadow-sm">
                                    <Landmark className="size-6 text-[#FF7800]" />
                                </div>
                                <span className="text-xs font-bold tracking-wide text-[#002A8D] dark:text-blue-300">
                                    SIGPRO-BCP
                                </span>
                                <span className="sr-only">{title}</span>
                            </Link>

                            <div className="space-y-2 text-center">
                                <h1 className="text-xl font-medium">{title}</h1>
                                <p className="text-center text-sm text-muted-foreground">
                                    {description}
                                </p>
                            </div>
                        </div>
                        {children}
                    </div>
                </div>
            </div>
        </div>
    );
}
