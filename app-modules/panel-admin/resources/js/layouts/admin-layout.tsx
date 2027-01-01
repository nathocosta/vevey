import { TourButton, TourProvider } from '@/components/tour';
import { SidebarInset, SidebarProvider, SidebarTrigger } from '@/components/ui/sidebar';
import { BellMenu } from '@admin/features/bell/components/bell-menu';
import { AdminSidebar } from '@admin/layouts/admin-sidebar';
import { ThemeMenu } from '@admin/layouts/theme-menu';
import type { ReactNode } from 'react';

export default function AdminLayout({ children }: { children: ReactNode }) {
    return (
        <TourProvider>
            <SidebarProvider>
                <AdminSidebar />
                <SidebarInset className="min-w-0">
                    <div
                        data-tour-bar
                        className="sticky top-0 z-20 flex h-14 items-center gap-2 border-b bg-background px-4 md:px-6"
                    >
                        <SidebarTrigger data-tour="menu" className="-ml-1.5" />
                        <div className="ml-auto flex items-center gap-1">
                            <TourButton />
                            <div data-tour="theme">
                                <ThemeMenu />
                            </div>
                            <div data-tour="bell">
                                <BellMenu />
                            </div>
                        </div>
                    </div>
                    <div className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-6 p-4 md:p-6">{children}</div>
                </SidebarInset>
            </SidebarProvider>
        </TourProvider>
    );
}
