import { Button } from '@/components/ui/button';
import { Popover, PopoverContent, PopoverTitle, PopoverTrigger } from '@/components/ui/popover';
import { formatDateTime } from '@/lib/format';
import { router, usePage, usePoll } from '@inertiajs/react';
import { cn } from 'cn';
import { Bell } from 'lucide-react';
import { useState } from 'react';
import notifications from '@/wayfinder/routes/admin/notifications';

const REFRESH_MS = 30_000;

const DOTS: Record<App.Enums.Tone, string> = {
    neutral: 'bg-muted-foreground',
    info: 'bg-info',
    primary: 'bg-primary',
    success: 'bg-success',
    warning: 'bg-warning',
    danger: 'bg-destructive',
};

/** Each message links to where it is settled; opening it marks it as read. */
export function BellMenu() {
    const { bell } = usePage().props;
    const [isOpen, setIsOpen] = useState(false);

    usePoll(REFRESH_MS, { only: ['bell'] });

    if (!bell) {
        return null;
    }

    const label = bell.unread === 0 ? 'Avisos' : `Avisos, ${bell.unread} não lidos`;
    const write = (url: string, onSuccess?: () => void) =>
        router.patch(url, {}, { preserveScroll: true, preserveState: true, only: ['bell'], onSuccess });

    return (
        <Popover open={isOpen} onOpenChange={setIsOpen}>
            <PopoverTrigger render={<Button variant="ghost" size="icon" className="relative" aria-label={label} />}>
                <Bell />
                {bell.unread > 0 && (
                    <span className="absolute -top-0.5 -right-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-destructive px-1 text-[0.65rem] font-semibold text-background tabular-nums">
                        {bell.unread > 99 ? '99+' : bell.unread}
                    </span>
                )}
            </PopoverTrigger>
            <PopoverContent
                align="end"
                className="flex max-h-[min(32rem,calc(100dvh-5rem))] w-[min(24rem,calc(100vw-2rem))] flex-col gap-0 p-0"
            >
                <div className="flex h-12 shrink-0 items-center justify-between border-b px-4">
                    <PopoverTitle>Avisos</PopoverTitle>
                    {bell.unread > 0 && (
                        <Button variant="ghost" size="sm" onClick={() => write(notifications.readAll.url())}>
                            Marcar todos como lidos
                        </Button>
                    )}
                </div>
                {bell.latest.length === 0 && (
                    <p className="p-8 text-center text-sm text-muted-foreground">Nenhum aviso por enquanto.</p>
                )}
                <ul className="min-h-0 divide-y overflow-y-auto">
                    {bell.latest.map((notification) => (
                        <li
                            key={notification.id}
                            className={cn('flex gap-3 px-4 py-3', !notification.isRead && 'bg-accent/50')}
                        >
                            <span
                                className={cn(
                                    'mt-1.5 size-2 shrink-0 rounded-full',
                                    notification.isRead ? 'bg-border' : DOTS[notification.tone],
                                )}
                                aria-hidden
                            />
                            <div className="flex min-w-0 flex-1 flex-col items-start gap-1">
                                <p className="text-sm font-medium">{notification.title}</p>
                                <p className="text-sm text-muted-foreground">{notification.body}</p>
                                <div className="flex w-full flex-wrap items-center gap-x-3">
                                    <time
                                        className="text-xs text-muted-foreground"
                                        dateTime={notification.createdAt ?? undefined}
                                    >
                                        {formatDateTime(notification.createdAt)}
                                    </time>
                                    {notification.href && (
                                        <Button
                                            variant="link"
                                            size="sm"
                                            className="h-auto px-0"
                                            onClick={() => {
                                                const href = notification.href!;
                                                setIsOpen(false);

                                                if (notification.isRead) {
                                                    router.visit(href);
                                                } else {
                                                    write(notifications.read.url(notification.id), () =>
                                                        router.visit(href),
                                                    );
                                                }
                                            }}
                                        >
                                            {notification.linkLabel ?? 'Abrir'}
                                        </Button>
                                    )}
                                    {!notification.isRead && (
                                        <Button
                                            variant="link"
                                            size="sm"
                                            className="h-auto px-0 text-muted-foreground"
                                            onClick={() => write(notifications.read.url(notification.id))}
                                        >
                                            Marcar como lido
                                        </Button>
                                    )}
                                </div>
                            </div>
                        </li>
                    ))}
                </ul>
            </PopoverContent>
        </Popover>
    );
}
