import { Link, usePage } from '@inertiajs/react';
import {
    BarChart3,
    CheckSquare,
    ContactRound,
    CreditCard,
    FileSpreadsheet,
    FileStack,
    GitBranch,
    LayoutGrid,
    Scale,
    Sliders,
    Smartphone,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { usePermissions } from '@/hooks/use-permissions';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

export function AppSidebar() {
    const { can, canAny, roles } = usePermissions();
    const { contadores } = usePage().props;
    const vencidas = contadores?.actividades_vencidas ?? 0;
    const pendientesAprob = contadores?.aprobaciones_pendientes ?? 0;

    const mainNavItems: NavItem[] = [
        {
            title: 'Panel de control',
            href: dashboard(),
            icon: LayoutGrid,
        },
        ...(can('aprobaciones.decidir')
            ? [
                  {
                      title:
                          pendientesAprob > 0
                              ? `Aprobaciones (${pendientesAprob})`
                              : 'Aprobaciones',
                      href: '/aprobaciones',
                      icon: Scale,
                  },
              ]
            : []),
        ...(canAny([
            'solicitudes.ver_todas',
            'solicitudes.ver_agencia',
            'solicitudes.ver_asignadas',
        ])
            ? [
                  {
                      title: 'Solicitudes',
                      href: '/solicitudes',
                      icon: FileStack,
                  },
              ]
            : []),
        ...(canAny([
            'actividades.gestionar_propias',
            'actividades.gestionar_todas',
            'solicitudes.ver_todas',
        ])
            ? [
                  {
                      title:
                          vencidas > 0
                              ? `Actividades (${vencidas} venc.)`
                              : 'Actividades',
                      href: '/actividades',
                      icon: CheckSquare,
                  },
              ]
            : []),
        ...(can('procesos.ver')
            ? [
                  {
                      title: 'Procesos',
                      href: '/procesos',
                      icon: GitBranch,
                  },
              ]
            : []),
        ...(can('indicadores.ver')
            ? [
                  {
                      title: 'Indicadores',
                      href: '/indicadores',
                      icon: BarChart3,
                  },
              ]
            : []),
        ...(can('reportes.generar')
            ? [
                  {
                      title: 'Reportes',
                      href: '/reportes',
                      icon: FileSpreadsheet,
                  },
              ]
            : []),
        ...(canAny([
            'solicitudes.crear',
            'solicitudes.ver_agencia',
            'solicitudes.ver_asignadas',
            'solicitudes.ver_todas',
        ])
            ? [
                  {
                      title: 'Clientes (MDM)',
                      href: '/clientes',
                      icon: ContactRound,
                  },
              ]
            : []),
        ...(can('reglas.gestionar')
            ? [
                  {
                      title: 'Motor de reglas',
                      href: '/reglas',
                      icon: Sliders,
                  },
              ]
            : []),
        ...(can('productos.gestionar')
            ? [
                  {
                      title: 'Productos',
                      href: '/productos',
                      icon: CreditCard,
                  },
              ]
            : []),
        ...(can('usuarios.gestionar')
            ? [
                  {
                      title: 'Usuarios',
                      href: '/usuarios',
                      icon: Users,
                  },
              ]
            : []),
    ];

    const footerNavItems: NavItem[] = [
        {
            title: 'Simulador canal digital',
            href: '/canal-digital',
            icon: Smartphone,
        },
    ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                {roles.length > 0 && (
                    <div className="px-2 pb-1 text-xs text-muted-foreground group-data-[collapsible=icon]:hidden">
                        Rol:{' '}
                        <span className="font-medium text-foreground">
                            {roles[0]}
                        </span>
                    </div>
                )}
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
