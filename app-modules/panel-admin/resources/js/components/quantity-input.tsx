import { Input } from '@/components/ui/input';

type QuantityInputProps = {
    /** What the quantity is of, for who cannot see the row. */
    label: string;
    value: string;
    onValueChange: (value: string) => void;
    min?: number;
    max?: number;
    invalid?: boolean;
    autoFocus?: boolean;
};

/** Whole units. Kept as typed, so the field can be empty for a moment; the server reads it. */
export function QuantityInput({ label, value, onValueChange, min = 1, max, invalid, autoFocus }: QuantityInputProps) {
    return (
        <Input
            type="number"
            inputMode="numeric"
            className="w-24 text-right tabular-nums"
            aria-label={label}
            aria-invalid={invalid ? true : undefined}
            min={min}
            max={max}
            step={1}
            autoFocus={autoFocus}
            value={value}
            onFocus={(event) => event.target.select()}
            onChange={(event) => onValueChange(event.target.value.replace(/\D/g, ''))}
        />
    );
}
