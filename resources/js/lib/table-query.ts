export type TableQuery = {
    filters: Record<string, string>;
    sort: string;
    page: number;
    perPage: number;
};

export const PER_PAGE = [10, 25, 50, 100];
const DEFAULT_PER_PAGE = 25;

/** The state of a table is its URL: `filter[...]`, `sort`, `page` and `per_page`. */
export function parseTableQuery(url: string, defaultSort: string): TableQuery {
    const params = new URL(url, 'http://localhost').searchParams;
    const filters: Record<string, string> = {};

    for (const [key, value] of params) {
        const name = /^filter\[(\w+)\]$/.exec(key)?.[1];

        if (name && value !== '') {
            filters[name] = value;
        }
    }

    const perPage = Number(params.get('per_page'));

    return {
        filters,
        sort: params.get('sort') ?? defaultSort,
        page: Math.max(1, Number(params.get('page')) || 1),
        perPage: PER_PAGE.includes(perPage) ? perPage : DEFAULT_PER_PAGE,
    };
}

/** Only what differs from the default goes to the URL. */
export function serializeTableQuery(query: TableQuery, defaultSort: string): Record<string, string | number> {
    const params: Record<string, string | number> = {};

    for (const [name, value] of Object.entries(query.filters)) {
        if (value !== '') {
            params[`filter[${name}]`] = value;
        }
    }

    if (query.sort !== defaultSort) {
        params.sort = query.sort;
    }

    if (query.page > 1) {
        params.page = query.page;
    }

    if (query.perPage !== DEFAULT_PER_PAGE) {
        params.per_page = query.perPage;
    }

    return params;
}
