import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Empty, EmptyDescription, EmptyHeader, EmptyMedia, EmptyTitle } from '@/components/ui/empty';
import { InputGroup, InputGroupAddon, InputGroupInput } from '@/components/ui/input-group';
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import type { TableController } from '@/hooks/use-table-query';
import { formatNumber } from '@/lib/format';
import type { Page } from '@/lib/page';
import { PER_PAGE } from '@/lib/table-query';
import { cn } from 'cn';
import { ArrowDown, ArrowUp, ArrowUpDown, ChevronLeft, ChevronRight, Inbox, Search, SearchX, X } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import {
    createColumnHelper,
    FlexRender,
    functionalUpdate,
    metaHelper,
    rowPaginationFeature,
    rowSortingFeature,
    tableFeatures,
    useTable,
    type ColumnDef,
} from '@tanstack/react-table';

const features = tableFeatures({
    rowSortingFeature,
    rowPaginationFeature,
    columnMeta: metaHelper<{ className?: string }>(),
});

export type DataTableColumn<T extends object> = ColumnDef<typeof features, T, any>;

/** A column sorts when it has an accessor and `enableSorting: true`; its `id` is the name the server sorts by. */
export function columnsFor<T extends object>() {
    return createColumnHelper<typeof features, T>();
}

type DataTableProps<T extends object> = {
    columns: DataTableColumn<T>[];
    page: Page<T>;
    table: TableController;
    getRowId: (row: T) => string;
    searchPlaceholder?: string;
    filters?: ReactNode;
    emptyTitle: string;
    emptyDescription?: string;
    /** With it, rows can be ticked, and this shows what to do with the ticked ones. */
    bulkActions?: (ids: string[], clear: () => void) => ReactNode;
};

export function DataTable<T extends object>({
    columns,
    page,
    table: controller,
    getRowId,
    searchPlaceholder,
    filters,
    emptyTitle,
    emptyDescription,
    bulkActions,
}: DataTableProps<T>) {
    const { query, isLoading } = controller;
    const sorting = [{ id: query.sort.replace(/^-/, ''), desc: query.sort.startsWith('-') }];
    const pagination = { pageIndex: page.currentPage - 1, pageSize: page.perPage };
    const [ticked, setTicked] = useState<string[]>([]);
    const ids = page.rows.map(getRowId);
    const tickedHere = ids.filter((id) => ticked.includes(id));
    const isFiltered = Object.values(query.filters).some((value) => value !== '');

    const table = useTable({
        features,
        columns,
        data: page.rows,
        getRowId,
        defaultColumn: { enableSorting: false },
        manualSorting: true,
        manualPagination: true,
        enableMultiSort: false,
        enableSortingRemoval: false,
        sortDescFirst: false,
        pageCount: page.lastPage,
        state: { sorting, pagination },
        onSortingChange: (updater) => {
            const next = functionalUpdate(updater, sorting)[0];

            if (next) {
                controller.setSort(next.desc ? `-${next.id}` : next.id);
            }
        },
    });

    const tick = (id: string, isTicked: boolean) =>
        setTicked(isTicked ? [...tickedHere, id] : tickedHere.filter((other) => other !== id));
    const columnCount = table.getAllLeafColumns().length + (bulkActions ? 1 : 0);

    return (
        <div className="flex min-w-0 flex-col gap-3">
            {(searchPlaceholder || filters) && (
                <div data-tour="table-filters" className="flex flex-wrap items-center gap-2">
                    {searchPlaceholder && (
                        <InputGroup className="w-full sm:w-80">
                            <InputGroupInput
                                type="search"
                                aria-label={searchPlaceholder}
                                placeholder={searchPlaceholder}
                                value={query.filters.search ?? ''}
                                onChange={(event) => controller.setFilter('search', event.target.value)}
                            />
                            <InputGroupAddon>
                                <Search />
                            </InputGroupAddon>
                        </InputGroup>
                    )}
                    {filters}
                    {isFiltered && (
                        <Button variant="ghost" onClick={controller.clearFilters}>
                            <X />
                            Limpar filtros
                        </Button>
                    )}
                </div>
            )}

            <div data-tour="table" className="overflow-hidden rounded-xl border bg-card" aria-busy={isLoading}>
                {bulkActions && tickedHere.length > 0 && (
                    <div
                        className="flex flex-wrap items-center gap-2 border-b bg-accent px-3 py-2 text-sm"
                        role="status"
                    >
                        <span className="tabular-nums">
                            {tickedHere.length === 1 ? '1 selecionado' : `${tickedHere.length} selecionados`}
                        </span>
                        {bulkActions(tickedHere, () => setTicked([]))}
                    </div>
                )}
                <Table className={cn('transition-opacity', isLoading && 'opacity-60')}>
                    <TableHeader>
                        {table.getHeaderGroups().map((group) => (
                            <TableRow key={group.id} className="hover:bg-transparent">
                                {bulkActions && (
                                    <TableHead data-tour="table-selection" className="w-10 pl-3">
                                        <Checkbox
                                            aria-label="Selecionar todos desta página"
                                            checked={tickedHere.length > 0 && tickedHere.length === ids.length}
                                            indeterminate={tickedHere.length > 0 && tickedHere.length < ids.length}
                                            onCheckedChange={(checked) => setTicked(checked ? ids : [])}
                                        />
                                    </TableHead>
                                )}
                                {group.headers.map((header) => {
                                    const direction = header.column.getIsSorted();
                                    const SortIcon =
                                        direction === 'asc' ? ArrowUp : direction === 'desc' ? ArrowDown : ArrowUpDown;

                                    return (
                                        <TableHead
                                            key={header.id}
                                            className={header.column.columnDef.meta?.className}
                                            aria-sort={
                                                direction === 'asc'
                                                    ? 'ascending'
                                                    : direction === 'desc'
                                                      ? 'descending'
                                                      : undefined
                                            }
                                        >
                                            {header.column.getCanSort() ? (
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    className="-mx-2.5"
                                                    onClick={header.column.getToggleSortingHandler()}
                                                >
                                                    <FlexRender header={header} />
                                                    <SortIcon className={cn(!direction && 'opacity-40')} />
                                                </Button>
                                            ) : (
                                                <FlexRender header={header} />
                                            )}
                                        </TableHead>
                                    );
                                })}
                            </TableRow>
                        ))}
                    </TableHeader>
                    <TableBody>
                        {table.getRowModel().rows.map((row) => (
                            <TableRow key={row.id} data-state={tickedHere.includes(row.id) ? 'selected' : undefined}>
                                {bulkActions && (
                                    <TableCell className="pl-3">
                                        <Checkbox
                                            aria-label="Selecionar linha"
                                            checked={tickedHere.includes(row.id)}
                                            onCheckedChange={(checked) => tick(row.id, checked)}
                                        />
                                    </TableCell>
                                )}
                                {row.getAllCells().map((cell) => (
                                    <TableCell key={cell.id} className={cell.column.columnDef.meta?.className}>
                                        <FlexRender cell={cell} />
                                    </TableCell>
                                ))}
                            </TableRow>
                        ))}
                        {page.rows.length === 0 && (
                            <TableRow className="hover:bg-transparent">
                                <TableCell colSpan={columnCount} className="whitespace-normal">
                                    <Empty className="py-10">
                                        <EmptyHeader>
                                            <EmptyMedia variant="icon">
                                                {isFiltered ? <SearchX /> : <Inbox />}
                                            </EmptyMedia>
                                            <EmptyTitle>
                                                {isFiltered ? 'Nada encontrado com estes filtros' : emptyTitle}
                                            </EmptyTitle>
                                            {!isFiltered && emptyDescription && (
                                                <EmptyDescription>{emptyDescription}</EmptyDescription>
                                            )}
                                        </EmptyHeader>
                                    </Empty>
                                </TableCell>
                            </TableRow>
                        )}
                    </TableBody>
                </Table>
            </div>

            {page.total > 0 && (
                <div
                    data-tour="table-pages"
                    className="flex flex-wrap items-center justify-between gap-3 text-sm text-muted-foreground tabular-nums"
                >
                    <span>
                        {formatNumber(page.from)}–{formatNumber(page.to)} de {formatNumber(page.total)}
                    </span>
                    <div className="flex items-center gap-2">
                        <label className="flex items-center gap-2">
                            <span className="max-sm:sr-only">Por página</span>
                            <NativeSelect
                                size="sm"
                                value={query.perPage}
                                onChange={(event) => controller.setPerPage(Number(event.target.value))}
                            >
                                {PER_PAGE.map((option) => (
                                    <NativeSelectOption key={option} value={option}>
                                        {option}
                                    </NativeSelectOption>
                                ))}
                            </NativeSelect>
                        </label>
                        <Button
                            variant="outline"
                            size="icon"
                            aria-label="Página anterior"
                            disabled={page.currentPage <= 1}
                            onClick={() => controller.setPage(page.currentPage - 1)}
                        >
                            <ChevronLeft />
                        </Button>
                        <span>
                            {page.currentPage} / {page.lastPage}
                        </span>
                        <Button
                            variant="outline"
                            size="icon"
                            aria-label="Próxima página"
                            disabled={page.currentPage >= page.lastPage}
                            onClick={() => controller.setPage(page.currentPage + 1)}
                        >
                            <ChevronRight />
                        </Button>
                    </div>
                </div>
            )}
        </div>
    );
}
