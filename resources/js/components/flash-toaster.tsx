import { Toaster } from '@/components/ui/sonner';
import { router } from '@inertiajs/react';
import { useEffect } from 'react';
import type { ComponentProps } from 'react';
import { toast } from 'sonner';

const SHOW = {
    neutral: toast,
    info: toast.info,
    primary: toast.info,
    success: toast.success,
    warning: toast.warning,
    danger: toast.error,
} as const;

/** What the server says after a write. Something refused stays until the person closes it. */
export function FlashToaster({ theme }: Pick<ComponentProps<typeof Toaster>, 'theme'>) {
    useEffect(
        () =>
            router.on('flash', (event) => {
                const message = event.detail.flash.toast;

                if (!message) {
                    return;
                }

                const { href, linkLabel } = message;
                const needsAttention = message.tone === 'danger' || message.tone === 'warning';

                SHOW[message.tone](message.title, {
                    description: message.description ?? undefined,
                    duration: needsAttention ? Infinity : 5000,
                    action: href && linkLabel ? { label: linkLabel, onClick: () => router.visit(href) } : undefined,
                });
            }),
        [],
    );

    return (
        <Toaster
            {...(theme && { theme })}
            position="bottom-center"
            className="font-sans"
            closeButton
            containerAriaLabel="Avisos"
            toastOptions={{ closeButtonAriaLabel: 'Fechar aviso' }}
        />
    );
}
