import { SubmitButton } from '@/components/submit-button';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { FieldGroup } from '@/components/ui/field';
import { cn } from 'cn';
import type { ReactNode } from 'react';

type FormDialogProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    description?: ReactNode;
    wide?: boolean;
    /** The form, with a DialogForm inside. It is made again each time the dialog opens, so it always starts clean. */
    children: ReactNode;
};

export function FormDialog({ open, onOpenChange, title, description, wide, children }: FormDialogProps) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent
                className={cn(
                    'grid-rows-[auto_minmax(0,1fr)] gap-0 overflow-hidden p-0',
                    wide ? 'sm:max-w-3xl' : 'sm:max-w-lg',
                )}
            >
                <DialogHeader className="border-b p-4 pr-12">
                    <DialogTitle>{title}</DialogTitle>
                    {description && <DialogDescription>{description}</DialogDescription>}
                </DialogHeader>
                {children}
            </DialogContent>
        </Dialog>
    );
}

type DialogFormProps = {
    onSubmit: () => void;
    processing: boolean;
    submitLabel: string;
    destructive?: boolean;
    children: ReactNode;
};

/** The fields scroll; the buttons stay in sight. */
export function DialogForm({ onSubmit, processing, submitLabel, destructive, children }: DialogFormProps) {
    return (
        <form
            className="flex min-h-0 flex-col"
            noValidate
            onSubmit={(event) => {
                event.preventDefault();
                event.stopPropagation();
                onSubmit();
            }}
        >
            <div className="min-h-0 flex-1 overflow-y-auto p-4">
                <FieldGroup>{children}</FieldGroup>
            </div>
            <div className="flex justify-end gap-2 border-t bg-muted/40 p-4">
                <DialogClose render={<Button variant="outline" disabled={processing} />}>Cancelar</DialogClose>
                <SubmitButton processing={processing} variant={destructive ? 'destructive' : 'default'}>
                    {submitLabel}
                </SubmitButton>
            </div>
        </form>
    );
}
