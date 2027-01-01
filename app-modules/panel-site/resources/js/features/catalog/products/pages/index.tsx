import type { Page } from '@/lib/page';
import { parseTableQuery } from '@/lib/table-query';
import { ProductTile } from '@site/components/product-tile';
import { FacetFilter } from '@site/features/catalog/products/components/facet-filter';
import { StoreButton, StoreLinkButton } from '@site/components/store-button';
import { PageTitle, StoreShell } from '@site/layouts/store-shell';
import { Pager } from '@site/components/pager';
import { Head, Link, usePage } from '@inertiajs/react';
import { cn } from 'cn';
import { useState } from 'react';
import products from '@/wayfinder/routes/site/products';

type Product = Vevey.PanelSite.Shared.Data.ProductCardData;
type Facet = Vevey.PanelSite.Features.Catalog.Products.Data.FacetData;
type Category = Vevey.PanelSite.Shared.Data.StoreCategoryData;

const SORTS = [
    { value: 'name', label: 'Nome' },
    { value: 'price', label: 'Menor preço' },
    { value: '-price', label: 'Maior preço' },
];

/** The list is its address: every filter is a link, and only what differs from the plain list goes into it. */
function useListAddress() {
    const query = parseTableQuery(usePage().url, 'name');
    const chosen = (query.filters.attributes ?? '').split(',').filter(Boolean);

    const address = (change: { filters?: Record<string, string>; sort?: string; page?: number }) => {
        const params: Record<string, string> = {};

        for (const [name, value] of Object.entries({ ...query.filters, ...change.filters })) {
            if (value !== '') {
                params[`filter[${name}]`] = value;
            }
        }

        const sort = change.sort ?? query.sort;

        if (sort !== 'name') {
            params.sort = sort;
        }

        if (change.page && change.page > 1) {
            params.page = String(change.page);
        }

        return products.index({ query: params });
    };

    return {
        query,
        chosen,
        address,
        toggle: (value: string) =>
            address({
                filters: {
                    attributes: (chosen.includes(value)
                        ? chosen.filter((other) => other !== value)
                        : [...chosen, value]
                    ).join(','),
                },
            }),
    };
}

export default function ProductList({
    page,
    category,
    facets,
}: {
    page: Page<Product>;
    category: Category | null;
    facets: Facet[];
}) {
    const { query, chosen, address, toggle } = useListAddress();
    const [isFiltering, setIsFiltering] = useState(false);
    const colors = chosen.filter((value) => value.startsWith('cor:')).map((value) => value.slice('cor:'.length));
    const search = query.filters.search;
    const title = search ? `Busca: ${search}` : (category?.name ?? 'Todos os produtos');

    return (
        <StoreShell
            color={colors.length === 1 ? colors[0] : null}
            opening={
                <div className="pt-6 pb-10">
                    <PageTitle>{title}</PageTitle>
                    <p className="mt-4 text-lg" role="status">
                        {page.total === 1 ? '1 produto' : `${page.total} produtos`}
                    </p>
                </div>
            }
        >
            <Head title={title} />
            <div className="flex flex-col gap-8 lg:flex-row lg:gap-14">
                <StoreButton
                    type="button"
                    look="quiet"
                    aria-expanded={isFiltering}
                    aria-controls="filters"
                    onClick={() => setIsFiltering(!isFiltering)}
                    className="self-start lg:hidden"
                >
                    {isFiltering ? 'Esconder filtros' : 'Filtrar e ordenar'}
                    {chosen.length > 0 && ` (${chosen.length})`}
                </StoreButton>
                <aside
                    id="filters"
                    aria-label="Filtros"
                    className={cn(
                        'flex-wrap gap-x-10 gap-y-6 lg:flex lg:w-52 lg:shrink-0 lg:flex-col lg:flex-nowrap',
                        isFiltering ? 'flex' : 'hidden',
                    )}
                >
                    {facets.map((facet) => (
                        <FacetFilter key={facet.slug} facet={facet} chosen={chosen} toggle={toggle} />
                    ))}
                    {page.total > 1 && (
                        <section aria-labelledby="sort">
                            <h2 id="sort" className="mb-2 font-heading text-lg font-bold">
                                Ordem
                            </h2>
                            <ul className="flex flex-wrap gap-x-5 lg:flex-col">
                                {SORTS.map((sort) => (
                                    <li key={sort.value}>
                                        <Link
                                            href={address({ sort: sort.value })}
                                            preserveScroll
                                            preserveState
                                            aria-current={query.sort === sort.value ? 'true' : undefined}
                                            className="inline-block py-2 underline-offset-4 hover:underline aria-[current]:font-bold aria-[current]:underline"
                                        >
                                            {sort.label}
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </section>
                    )}
                </aside>

                <div className="min-w-0 flex-1">
                    {page.rows.length > 0 ? (
                        <>
                            <div className="grid grid-cols-2 gap-x-5 gap-y-9 md:grid-cols-3 xl:grid-cols-4">
                                {page.rows.map((product) => (
                                    <ProductTile key={product.id} product={product} />
                                ))}
                            </div>
                            <Pager page={page} to={(number) => address({ page: number })} />
                        </>
                    ) : (
                        <div className="flex flex-col items-start gap-5">
                            <p className="max-w-[48ch] text-lg">
                                {search
                                    ? 'Nada com essas palavras. Tente só o nome do produto, como “balão” ou “brigadeiro”.'
                                    : 'Nenhum produto com todos esses filtros. Tire um deles para ver mais.'}
                            </p>
                            <StoreLinkButton look="quiet" href={products.index()}>
                                Ver todos os produtos
                            </StoreLinkButton>
                        </div>
                    )}
                </div>
            </div>
        </StoreShell>
    );
}
