import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarRail,
    useSidebar,
} from '@/components/ui/sidebar';
import { NAVIGATION_ICONS } from '@admin/lib/navigation-icons';
import { Link, router, usePage } from '@inertiajs/react';
import { ChevronsUpDown, LogOut, User } from 'lucide-react';
import login from '@/wayfinder/routes/admin/login';
import { home } from '@/wayfinder/routes/admin';

export function AdminSidebar() {
    const { navigation, user } = usePage().props;
    const { isMobile, setOpenMobile } = useSidebar();

    return (
        <Sidebar collapsible="icon">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            size="lg"
                            render={<Link href={home()} onClick={() => setOpenMobile(false)} />}
                        >
                            <span className="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary text-base font-semibold text-primary-foreground">
                                V
                            </span>
                            <span className="truncate text-base font-semibold">Vevey</span>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>
            <SidebarContent>
                {navigation.map((group) => (
                    <SidebarGroup key={group.label ?? 'top'}>
                        {group.label && <SidebarGroupLabel>{group.label}</SidebarGroupLabel>}
                        <SidebarMenu>
                            {group.items.map((item) => {
                                const Icon = NAVIGATION_ICONS[item.icon];

                                return (
                                    <SidebarMenuItem key={item.href}>
                                        <SidebarMenuButton
                                            isActive={item.isCurrent}
                                            tooltip={item.label}
                                            render={
                                                <Link
                                                    href={item.href}
                                                    prefetch
                                                    aria-current={item.isCurrent ? 'page' : undefined}
                                                    onClick={() => setOpenMobile(false)}
                                                />
                                            }
                                        >
                                            {Icon && <Icon />}
                                            <span>{item.label}</span>
                                        </SidebarMenuButton>
                                    </SidebarMenuItem>
                                );
                            })}
                        </SidebarMenu>
                    </SidebarGroup>
                ))}
            </SidebarContent>
            <SidebarFooter>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <DropdownMenu>
                            <DropdownMenuTrigger render={<SidebarMenuButton size="lg" />}>
                                <span className="flex size-8 shrink-0 items-center justify-center rounded-lg bg-sidebar-accent">
                                    <User className="size-4" />
                                </span>
                                <span className="grid min-w-0 flex-1 text-left leading-tight">
                                    <span className="truncate text-sm font-medium">{user?.name}</span>
                                    <span className="truncate text-xs text-muted-foreground">{user?.email}</span>
                                </span>
                                <ChevronsUpDown className="ml-auto" />
                            </DropdownMenuTrigger>
                            <DropdownMenuContent side={isMobile ? 'top' : 'right'} align="end" className="min-w-48">
                                <DropdownMenuItem
                                    onClick={() => router.visit(login.destroy.url(), { method: 'delete' })}
                                >
                                    <LogOut />
                                    Sair
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarFooter>
            <SidebarRail />
        </Sidebar>
    );
}
