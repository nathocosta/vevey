import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import type { ComponentProps } from 'react';

/** Cannot be pressed twice while the form is on its way. */
export function SubmitButton({
    processing,
    disabled,
    children,
    ...props
}: ComponentProps<typeof Button> & { processing: boolean }) {
    return (
        <Button type="submit" disabled={processing || disabled} {...props}>
            {processing && <Spinner />}
            {children}
        </Button>
    );
}
