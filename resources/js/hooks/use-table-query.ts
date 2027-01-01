import { parseTableQuery, serializeTableQuery } from '@/lib/table-query';
import type { TableQuery } from '@/lib/table-query';
import { router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

const SEARCH_DELAY_MS = 300;

export type TableController = {
    query: TableQuery;
    isLoading: boolean;
    setFilter: (name: string, value: string) => void;
    clearFilters: () => void;
    setSort: (sort: string) => void;
    setPage: (page: number) => void;
    setPerPage: (perPage: number) => void;
};

/**
 * Reads the table from the URL and writes it back there, so a filtered list can be reloaded, shared and gone back to. Only
 * the named props are loaded again. While a visit is on its way the screen already shows what the person chose.
 */
export function useTableQuery(defaultSort: string, only: string[] = ['page']): TableController {
    const { url } = usePage();
    const [draft, setDraft] = useState<TableQuery | null>(null);
    const [isLoading, setIsLoading] = useState(false);
    const latest = useRef<TableQuery | null>(null);
    const timer = useRef<number | undefined>(undefined);
    const query = draft ?? parseTableQuery(url, defaultSort);

    useEffect(() => () => window.clearTimeout(timer.current), []);

    const visit = (next: TableQuery) => {
        router.get(window.location.pathname, serializeTableQuery(next, defaultSort), {
            only,
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => setIsLoading(true),
            onFinish: () => {
                if (latest.current === next) {
                    latest.current = null;
                    setDraft(null);
                    setIsLoading(false);
                }
            },
        });
    };

    const change = (changes: Partial<TableQuery>, delay = 0) => {
        const next = { ...(latest.current ?? query), page: 1, ...changes };

        latest.current = next;
        setDraft(next);
        window.clearTimeout(timer.current);

        if (delay === 0) {
            visit(next);
        } else {
            timer.current = window.setTimeout(() => visit(next), delay);
        }
    };

    return {
        query,
        isLoading,
        setFilter: (name, value) =>
            change(
                { filters: { ...(latest.current ?? query).filters, [name]: value } },
                name === 'search' ? SEARCH_DELAY_MS : 0,
            ),
        clearFilters: () => change({ filters: {} }),
        setSort: (sort) => change({ sort }),
        setPage: (page) => change({ page }),
        setPerPage: (perPage) => change({ perPage }),
    };
}
