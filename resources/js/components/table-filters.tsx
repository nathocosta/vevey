import { Button } from '@/components/ui/button';
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select';
import type { TableController } from '@/hooks/use-table-query';
import { Check, ListFilter } from 'lucide-react';

type FilterSelectProps = {
    table: TableController;
    name: string;
    label: string;
    options: { value: string; label: string }[];
    /** What nothing chosen means, when it is not "all". */
    emptyLabel?: string;
};

/** With nothing chosen it shows what it filters by. */
export function FilterSelect({ table, name, label, options, emptyLabel }: FilterSelectProps) {
    const value = table.query.filters[name] ?? '';

    return (
        <NativeSelect
            aria-label={label}
            value={value}
            data-active={value !== ''}
            className="data-[active=true]:bg-accent"
            onChange={(event) => table.setFilter(name, event.target.value)}
        >
            <NativeSelectOption value="">{emptyLabel ?? `${label}: qualquer`}</NativeSelectOption>
            {options.map((option) => (
                <NativeSelectOption key={option.value} value={option.value}>
                    {option.label}
                </NativeSelectOption>
            ))}
        </NativeSelect>
    );
}

export function FilterToggle({ table, name, label }: { table: TableController; name: string; label: string }) {
    const isOn = table.query.filters[name] === '1';

    return (
        <Button
            variant={isOn ? 'secondary' : 'outline'}
            aria-pressed={isOn}
            onClick={() => table.setFilter(name, isOn ? '' : '1')}
        >
            {isOn ? <Check /> : <ListFilter />}
            {label}
        </Button>
    );
}
