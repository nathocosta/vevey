import {
    Combobox,
    ComboboxChip,
    ComboboxChips,
    ComboboxChipsInput,
    ComboboxContent,
    ComboboxEmpty,
    ComboboxItem,
    ComboboxList,
    useComboboxAnchor,
} from '@/components/ui/combobox';
import { Field, FieldContent, FieldDescription, FieldError, FieldLabel } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { InputGroup, InputGroupAddon, InputGroupInput, InputGroupText } from '@/components/ui/input-group';
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import type { Option } from '@/lib/page';
import { useId, useState } from 'react';
import type { ComponentProps, ReactNode } from 'react';

type BaseProps = {
    label: string;
    error?: string;
    description?: ReactNode;
    className?: string;
    required?: boolean;
};

function FieldFrame({
    id,
    label,
    error,
    description,
    className,
    required,
    children,
}: BaseProps & { id: string; children: ReactNode }) {
    return (
        <Field data-invalid={error ? true : undefined} className={className}>
            <FieldLabel htmlFor={id}>
                {label}
                {!required && <span className="font-normal text-muted-foreground">(opcional)</span>}
            </FieldLabel>
            {children}
            {description && <FieldDescription id={`${id}-description`}>{description}</FieldDescription>}
            {error && <FieldError id={`${id}-error`}>{error}</FieldError>}
        </Field>
    );
}

function describedBy(id: string, { error, description }: BaseProps): string | undefined {
    return [description && `${id}-description`, error && `${id}-error`].filter(Boolean).join(' ') || undefined;
}

type TextFieldProps = BaseProps &
    Omit<ComponentProps<typeof Input>, 'value' | 'onChange' | 'className'> & {
        value: string;
        onValueChange: (value: string) => void;
    };

export function TextField({
    label,
    error,
    description,
    className,
    required,
    value,
    onValueChange,
    ...props
}: TextFieldProps) {
    const id = useId();

    return (
        <FieldFrame {...{ id, label, error, description, className, required }}>
            <Input
                id={id}
                value={value}
                onChange={(event) => onValueChange(event.target.value)}
                aria-invalid={error ? true : undefined}
                aria-describedby={describedBy(id, { label, error, description })}
                aria-required={required}
                {...props}
            />
        </FieldFrame>
    );
}

export function TextareaField({
    label,
    error,
    description,
    className,
    required,
    value,
    onValueChange,
    rows = 4,
}: BaseProps & { value: string; onValueChange: (value: string) => void; rows?: number }) {
    const id = useId();

    return (
        <FieldFrame {...{ id, label, error, description, className, required }}>
            <Textarea
                id={id}
                rows={rows}
                value={value}
                onChange={(event) => onValueChange(event.target.value)}
                aria-invalid={error ? true : undefined}
                aria-describedby={describedBy(id, { label, error, description })}
            />
        </FieldFrame>
    );
}

type SelectFieldProps = BaseProps & {
    value: string;
    onValueChange: (value: string) => void;
    options: { value: string; label: string }[];
    /** The text of the empty choice. Without it, something is always chosen. */
    placeholder?: string;
    disabled?: boolean;
};

export function SelectField({
    label,
    error,
    description,
    className,
    required,
    value,
    onValueChange,
    options,
    placeholder,
    disabled,
}: SelectFieldProps) {
    const id = useId();

    return (
        <FieldFrame {...{ id, label, error, description, className, required }}>
            <div className="*:data-[slot=native-select-wrapper]:w-full">
                <NativeSelect
                    id={id}
                    value={value}
                    disabled={disabled}
                    onChange={(event) => onValueChange(event.target.value)}
                    aria-invalid={error ? true : undefined}
                    aria-describedby={describedBy(id, { label, error, description })}
                >
                    {placeholder !== undefined && <NativeSelectOption value="">{placeholder}</NativeSelectOption>}
                    {options.map((option) => (
                        <NativeSelectOption key={option.value} value={option.value}>
                            {option.label}
                        </NativeSelectOption>
                    ))}
                </NativeSelect>
            </div>
        </FieldFrame>
    );
}

export function SwitchField({
    label,
    description,
    checked,
    onCheckedChange,
    className,
}: {
    label: string;
    description?: ReactNode;
    checked: boolean;
    onCheckedChange: (checked: boolean) => void;
    className?: string;
}) {
    const id = useId();

    return (
        <Field orientation="horizontal" className={className}>
            <Switch id={id} checked={checked} onCheckedChange={onCheckedChange} />
            <FieldContent>
                <FieldLabel htmlFor={id}>{label}</FieldLabel>
                {description && <FieldDescription>{description}</FieldDescription>}
            </FieldContent>
        </Field>
    );
}

const amount = new Intl.NumberFormat('pt-BR', { minimumFractionDigits: 2 });

/** "1.234,5", "1234.5" and "1234" are all read; null is a blank field. */
function readCents(text: string): number | null {
    const clean = text.replace(/[^\d.,]/g, '');
    const normal = clean.includes(',') ? clean.replace(/\./g, '').replace(',', '.') : clean;
    const value = Number.parseFloat(normal);

    return Number.isNaN(value) ? null : Math.round(value * 100);
}

/** Money is typed in reais and kept in cents. */
export function MoneyField({
    label,
    error,
    description,
    className,
    required,
    cents,
    onCentsChange,
}: BaseProps & { cents: number | null; onCentsChange: (cents: number | null) => void }) {
    const id = useId();
    const [typed, setTyped] = useState<string | null>(null);

    return (
        <FieldFrame {...{ id, label, error, description, className, required }}>
            <InputGroup>
                <InputGroupAddon>
                    <InputGroupText>R$</InputGroupText>
                </InputGroupAddon>
                <InputGroupInput
                    id={id}
                    inputMode="decimal"
                    className="tabular-nums"
                    value={typed ?? (cents === null ? '' : amount.format(cents / 100))}
                    onFocus={(event) => event.target.select()}
                    onChange={(event) => {
                        setTyped(event.target.value);
                        onCentsChange(readCents(event.target.value));
                    }}
                    onBlur={() => setTyped(null)}
                    aria-invalid={error ? true : undefined}
                    aria-describedby={describedBy(id, { label, error, description })}
                />
            </InputGroup>
        </FieldFrame>
    );
}

/** Many options chosen from a list that can be searched. */
export function MultiSelectField({
    label,
    error,
    description,
    className,
    options,
    values,
    onValuesChange,
    placeholder,
}: BaseProps & {
    options: Option[];
    values: string[];
    onValuesChange: (values: string[]) => void;
    placeholder: string;
}) {
    const id = useId();
    const anchor = useComboboxAnchor();
    const chosen = options.filter((option) => values.includes(option.value));

    return (
        <FieldFrame {...{ id, label, error, description, className }}>
            <Combobox
                multiple
                items={options}
                value={chosen}
                onValueChange={(next: Option[]) => onValuesChange(next.map((option) => option.value))}
            >
                <ComboboxChips ref={anchor}>
                    {chosen.map((option) => (
                        <ComboboxChip key={option.value}>{option.label}</ComboboxChip>
                    ))}
                    <ComboboxChipsInput id={id} placeholder={chosen.length === 0 ? placeholder : undefined} />
                </ComboboxChips>
                <ComboboxContent anchor={anchor}>
                    <ComboboxEmpty>Nada encontrado</ComboboxEmpty>
                    <ComboboxList>
                        {(option: Option) => (
                            <ComboboxItem key={option.value} value={option}>
                                {option.label}
                            </ComboboxItem>
                        )}
                    </ComboboxList>
                </ComboboxContent>
            </Combobox>
        </FieldFrame>
    );
}
