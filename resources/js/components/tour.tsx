import { Button } from '@/components/ui/button';
import type { TourStep } from '@/lib/tour';
import { usePage } from '@inertiajs/react';
import { CircleQuestionMark } from 'lucide-react';
import { createContext, useContext, useEffect, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { toast } from 'sonner';

type TourRegistry = { steps: TourStep[] | null; setSteps: (steps: TourStep[] | null) => void };

const TourContext = createContext<TourRegistry | null>(null);

function useTourRegistry(): TourRegistry {
    const registry = useContext(TourContext);

    if (!registry) {
        throw new Error('The tour needs a TourProvider in the layout.');
    }

    return registry;
}

/** Goes in the layout, around the page that has the steps and the button that shows them. */
export function TourProvider({ children }: { children: ReactNode }) {
    const [steps, setSteps] = useState<TourStep[] | null>(null);

    return <TourContext value={{ steps, setSteps }}>{children}</TourContext>;
}

/** Gives the page a tour while it is open. The steps are a constant outside the component. */
export function useTour(steps: TourStep[]): void {
    const { setSteps } = useTourRegistry();

    useEffect(() => {
        setSteps(steps);

        return () => setSteps(null);
    }, [steps, setSteps]);
}

/** Only in pages with a tour. Leaving the page closes the tour. */
export function TourButton() {
    const { steps } = useTourRegistry();

    return steps && <StartTourButton steps={steps} />;
}

function StartTourButton({ steps }: { steps: TourStep[] }) {
    const { url } = usePage();
    const button = useRef<HTMLButtonElement>(null);
    const close = useRef<(() => void) | null>(null);
    const current = useRef<TourStep[] | null>(null);
    const [isOpening, setIsOpening] = useState(false);

    // The button stays from one page with a tour to another, and the steps too when only the URL changes (another order, a
    // filter undone), so either one closes the tour. The address and not each visit: the bell reloads itself.
    useEffect(() => {
        current.current = steps;

        return () => {
            current.current = null;
            close.current?.();
        };
    }, [steps, url]);

    const open = async () => {
        setIsOpening(true);

        try {
            const { startTour } = await import('@/lib/tour');

            if (current.current === steps) {
                close.current = startTour(steps, () => {
                    close.current = null;
                    button.current?.focus();
                });
            }
        } catch {
            toast.error('Não foi possível abrir o tour. Tente de novo.');
        } finally {
            setIsOpening(false);
        }
    };

    return (
        <Button
            ref={button}
            variant="ghost"
            size="icon"
            aria-label="Como usar esta tela"
            aria-disabled={isOpening}
            onClick={() => !isOpening && void open()}
        >
            <CircleQuestionMark />
        </Button>
    );
}
