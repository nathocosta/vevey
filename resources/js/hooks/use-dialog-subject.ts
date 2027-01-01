import { useState } from 'react';

/**
 * A dialog about one row. The row stays there while the dialog closes, so its text does not vanish in the animation.
 */
export function useDialogSubject<T>() {
    const [subject, setSubject] = useState<T | null>(null);
    const [isOpen, setIsOpen] = useState(false);

    return {
        subject,
        isOpen,
        setIsOpen,
        open: (next: T) => {
            setSubject(next);
            setIsOpen(true);
        },
        close: () => setIsOpen(false),
    };
}
