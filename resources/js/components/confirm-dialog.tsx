import { SubmitButton } from '@/components/submit-button';
import {
    AlertDialog,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { router } from '@inertiajs/react';
import { useState } from 'react';
import type { ReactNode } from 'react';

type ConfirmDialogProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    description?: ReactNode;
    confirmLabel: string;
    cancelLabel?: string;
    destructive?: boolean;
    /** The write to send; the dialog closes when it ends. */
    action: { url: string; method: 'get' | 'post' | 'put' | 'patch' | 'delete' | 'head' | 'options' } | null;
    data?: Record<string, string | string[]>;
    onDone?: () => void;
    children?: ReactNode;
};

export function ConfirmDialog({
    open,
    onOpenChange,
    title,
    description,
    confirmLabel,
    cancelLabel = 'Cancelar',
    destructive,
    action,
    data,
    onDone,
    children,
}: ConfirmDialogProps) {
    const [processing, setProcessing] = useState(false);

    const confirm = () => {
        if (!action) {
            return;
        }

        router.visit(action.url, {
            method: action.method as 'post',
            data,
            preserveScroll: true,
            preserveState: true,
            onStart: () => setProcessing(true),
            onFinish: () => {
                setProcessing(false);
                onOpenChange(false);
            },
            onSuccess: () => onDone?.(),
        });
    };

    return (
        <AlertDialog open={open} onOpenChange={(next) => !processing && onOpenChange(next)}>
            <AlertDialogContent>
                <AlertDialogHeader>
                    <AlertDialogTitle>{title}</AlertDialogTitle>
                    {description && <AlertDialogDescription>{description}</AlertDialogDescription>}
                </AlertDialogHeader>
                {children}
                <AlertDialogFooter>
                    <AlertDialogCancel disabled={processing}>{cancelLabel}</AlertDialogCancel>
                    <SubmitButton
                        type="button"
                        variant={destructive ? 'destructive' : 'default'}
                        processing={processing}
                        onClick={confirm}
                    >
                        {confirmLabel}
                    </SubmitButton>
                </AlertDialogFooter>
            </AlertDialogContent>
        </AlertDialog>
    );
}
