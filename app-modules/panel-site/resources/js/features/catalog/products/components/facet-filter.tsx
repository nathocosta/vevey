import { Link } from '@inertiajs/react';
import { cn } from 'cn';
import { useState } from 'react';
import type { ComponentProps } from 'react';

type Facet = Vevey.PanelSite.Features.Catalog.Products.Data.FacetData;

const SHOWN = 8;

/** One attribute. A long one starts short, and what is chosen is never hidden. */
export function FacetFilter({
    facet,
    chosen,
    toggle,
}: {
    facet: Facet;
    chosen: string[];
    toggle: (value: string) => ComponentProps<typeof Link>['href'];
}) {
    const [isOpen, setIsOpen] = useState(false);
    const isLong = facet.options.length > SHOWN + 1;
    const options =
        isLong && !isOpen
            ? facet.options.filter((option, index) => index < SHOWN || chosen.includes(option.value))
            : facet.options;

    return (
        <section aria-labelledby={`facet-${facet.slug}`}>
            <h2 id={`facet-${facet.slug}`} className="mb-2 font-heading text-lg font-bold">
                {facet.name}
            </h2>
            <ul className="flex flex-wrap gap-2">
                {options.map((option) => {
                    const isChosen = chosen.includes(option.value);

                    return (
                        <li key={option.value}>
                            <Link
                                href={toggle(option.value)}
                                preserveScroll
                                preserveState
                                aria-current={isChosen ? 'true' : undefined}
                                className={cn(
                                    'inline-flex h-11 items-center rounded-lg border border-foreground px-3.5',
                                    isChosen && 'bg-foreground font-semibold text-background',
                                )}
                            >
                                {option.label}
                                {isChosen && <span className="sr-only"> (tirar este filtro)</span>}
                            </Link>
                        </li>
                    );
                })}
            </ul>
            {isLong && (
                <button
                    type="button"
                    aria-expanded={isOpen}
                    onClick={() => setIsOpen(!isOpen)}
                    className="mt-1 cursor-pointer py-2.5 font-semibold underline underline-offset-4"
                >
                    {isOpen ? 'Mostrar menos' : `Mostrar todos (${facet.options.length})`}
                </button>
            )}
        </section>
    );
}
