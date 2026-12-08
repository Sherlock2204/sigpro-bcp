import { Link } from '@inertiajs/react';
import {
    ContactRound,
    CreditCard,
    GitBranch,
    LayoutGrid,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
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

    const mainNavItems: NavItem[] = [
        {
            title: 'Panel de control',
            href: dashboard(),
            icon: LayoutGrid,
        },
        ...(can('procesos.ver')
            ? [
                  {
                      title: 'Procesos',
                      href: '/procesos',
                      icon: GitBranch,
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
