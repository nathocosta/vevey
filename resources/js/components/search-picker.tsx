import {
    Combobox,
    ComboboxContent,
    ComboboxEmpty,
    ComboboxInput,
    ComboboxItem,
    ComboboxList,
} from '@/components/ui/combobox';
import { InputGroupAddon } from '@/components/ui/input-group';
import { cn } from 'cn';
import { Search } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { KeyboardEvent, ReactNode } from 'react';

type SearchPickerProps<T> = {
    /** Answers `?search=` with a JSON list. */
    url: string;
    placeholder: string;
    getKey: (item: T) => string;
    getLabel: (item: T) => string;
    /** The whole code a scanner types, which wins over any other match. */
    getCode?: (item: T) => string | null;
    renderItem?: (item: T) => ReactNode;
    onPick: (item: T) => void;
    autoFocus?: boolean;
    className?: string;
    invalid?: boolean;
};

const SEARCH_DELAY_MS = 150;

/**
 * Finds something by typing and hands it over, then is ready for the next. Made for the counter too: a barcode scanner
 * types the code and presses Enter before the list arrives, so Enter asks the server itself.
 */
export function SearchPicker<T>({
    url,
    placeholder,
    getKey,
    getLabel,
    getCode,
    renderItem,
    onPick,
    autoFocus,
    className,
    invalid,
}: SearchPickerProps<T>) {
    const [term, setTerm] = useState('');
    const [found, setFound] = useState<{ term: string; items: T[] }>({ term: '', items: [] });
    const [isOpen, setIsOpen] = useState(false);
    const [failed, setFailed] = useState(false);
    const highlighted = useRef<T | undefined>(undefined);
    const request = useRef<AbortController | null>(null);
    const timer = useRef<number | undefined>(undefined);

    useEffect(
        () => () => {
            window.clearTimeout(timer.current);
            request.current?.abort();
        },
        [],
    );

    const search = async (text: string): Promise<T[] | null> => {
        request.current?.abort();
        const controller = new AbortController();
        request.current = controller;

        try {
            const response = await fetch(`${url}?${new URLSearchParams({ search: text })}`, {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });

            if (!response.ok) {
                throw new Error(String(response.status));
            }

            const items = (await response.json()) as T[];
            setFound({ term: text, items });
            setFailed(false);

            return items;
        } catch (error) {
            if (!controller.signal.aborted) {
                setFailed(true);
            }

            return null;
        }
    };

    const type = (text: string) => {
        setTerm(text);
        highlighted.current = undefined;
        window.clearTimeout(timer.current);

        if (text.trim() === '') {
            request.current?.abort();
            setFound({ term: '', items: [] });
            setIsOpen(false);

            return;
        }

        setIsOpen(true);
        timer.current = window.setTimeout(() => void search(text), SEARCH_DELAY_MS);
    };

    const pick = (item: T) => {
        type('');
        onPick(item);
    };

    const pickTyped = async () => {
        const text = term.trim();
        window.clearTimeout(timer.current);
        const items = found.term.trim() === text ? found.items : await search(text);
        const exact = items?.find((item) => getCode?.(item) === text) ?? (items?.length === 1 ? items[0] : undefined);

        if (exact) {
            pick(exact);
        }
    };

    return (
        <Combobox
            items={found.items}
            filter={null}
            value={null}
            inputValue={term}
            open={isOpen}
            onOpenChange={(next) => setIsOpen(next && term.trim() !== '')}
            onInputValueChange={(text, details) => {
                if (details.reason === 'input-change' || details.reason === 'input-clear') {
                    type(text);
                }
            }}
            onItemHighlighted={(item: T | undefined) => {
                highlighted.current = item;
            }}
            onValueChange={(item: T | null) => item && pick(item)}
            itemToStringLabel={getLabel}
        >
            <ComboboxInput
                className={cn('w-full', className)}
                placeholder={placeholder}
                aria-label={placeholder}
                aria-invalid={invalid ? true : undefined}
                autoFocus={autoFocus}
                showTrigger={false}
                onKeyDown={(event: KeyboardEvent) => {
                    if (event.key !== 'Enter') {
                        return;
                    }

                    event.preventDefault();

                    if (highlighted.current === undefined && term.trim() !== '') {
                        void pickTyped();
                    }
                }}
            >
                <InputGroupAddon>
                    <Search />
                </InputGroupAddon>
            </ComboboxInput>
            <ComboboxContent>
                <ComboboxEmpty>
                    {failed
                        ? 'Não foi possível buscar. Tente de novo.'
                        : found.term === term
                          ? 'Nenhum produto encontrado'
                          : 'Buscando…'}
                </ComboboxEmpty>
                <ComboboxList>
                    {(item: T) => (
                        <ComboboxItem key={getKey(item)} value={item}>
                            {renderItem ? renderItem(item) : getLabel(item)}
                        </ComboboxItem>
                    )}
                </ComboboxList>
            </ComboboxContent>
        </Combobox>
    );
}
