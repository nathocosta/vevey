import type { Page } from '@/lib/page';
import { StoreLinkButton } from '@site/components/store-button';
import type { ComponentProps } from 'react';

/** The pages of a list. Nothing, when there is only one. */
export function Pager({
    page,
    to,
}: {
    page: Page<unknown>;
    to: (page: number) => ComponentProps<typeof StoreLinkButton>['href'];
}) {
    if (page.lastPage < 2) {
        return null;
    }

    return (
        <nav aria-label="Páginas" className="mt-12 flex flex-wrap items-center gap-4">
            {page.currentPage > 1 && (
                <StoreLinkButton look="quiet" href={to(page.currentPage - 1)}>
                    Anterior
                </StoreLinkButton>
            )}
            <span>
                Página {page.currentPage} de {page.lastPage}
            </span>
            {page.currentPage < page.lastPage && (
                <StoreLinkButton look="quiet" href={to(page.currentPage + 1)}>
                    Próxima
                </StoreLinkButton>
            )}
        </nav>
    );
}
