import { Button, buttonVariants } from '@/components/ui/button';
import { Link } from '@inertiajs/react';
import { cn } from 'cn';
import type { ComponentProps } from 'react';

const SIZE = 'h-12 px-5 font-heading text-base font-bold';

const LOOK = {
    main: 'hover:bg-[#be123c]',
    quiet: 'border-foreground bg-background',
    dark: 'bg-foreground text-background hover:bg-foreground/85 hover:text-background',
};

type Look = keyof typeof LOOK;

/** The button of the kit at the size of a thumb. */
export function StoreButton({
    look = 'main',
    className,
    ...props
}: Omit<ComponentProps<typeof Button>, 'variant' | 'size'> & { look?: Look }) {
    return (
        <Button
            variant={look === 'quiet' ? 'outline' : 'default'}
            className={cn(SIZE, LOOK[look], className)}
            {...props}
        />
    );
}

/** A link that looks like one of them. The button of the kit would announce it as a button. */
export function StoreLinkButton({ look = 'main', className, ...props }: ComponentProps<typeof Link> & { look?: Look }) {
    return (
        <Link
            className={cn(
                buttonVariants({ variant: look === 'quiet' ? 'outline' : 'default' }),
                SIZE,
                LOOK[look],
                className,
            )}
            {...props}
        />
    );
}
