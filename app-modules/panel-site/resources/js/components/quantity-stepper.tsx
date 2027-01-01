import { cn } from 'cn';
import { Minus, Plus } from 'lucide-react';
import { useState } from 'react';

const STEP = 'grid size-12 shrink-0 cursor-pointer place-items-center disabled:cursor-default disabled:opacity-40';

/** From one to what there is in stock, by the buttons or typed. */
export function QuantityStepper({
    name,
    value,
    max,
    onValueChange,
    className,
}: {
    name: string;
    value: number;
    max: number;
    onValueChange: (value: number) => void;
    className?: string;
}) {
    const [typed, setTyped] = useState<string | null>(null);

    return (
        <div
            role="group"
            aria-label={`Quantidade: ${name}`}
            className={cn(
                'inline-flex items-center rounded-lg border border-foreground bg-background text-foreground',
                className,
            )}
        >
            <button
                type="button"
                className={STEP}
                aria-label="Menos um"
                disabled={value <= 1}
                onClick={() => onValueChange(value - 1)}
            >
                <Minus className="size-5" aria-hidden="true" />
            </button>
            <input
                inputMode="numeric"
                aria-label="Quantidade"
                className="h-12 w-10 md:w-14 bg-transparent text-center font-heading text-lg font-bold tabular-nums"
                value={typed ?? value}
                onFocus={(event) => event.target.select()}
                onChange={(event) => {
                    const text = event.target.value.replace(/\D/g, '').slice(0, 6);

                    setTyped(text);

                    if (Number(text) > 0) {
                        onValueChange(Math.min(Number(text), Math.max(max, 1)));
                    }
                }}
                onBlur={() => setTyped(null)}
            />
            <button
                type="button"
                className={STEP}
                aria-label="Mais um"
                disabled={value >= max}
                onClick={() => onValueChange(value + 1)}
            >
                <Plus className="size-5" aria-hidden="true" />
            </button>
        </div>
    );
}
