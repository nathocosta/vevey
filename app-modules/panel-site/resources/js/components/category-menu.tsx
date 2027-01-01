import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { Link } from '@inertiajs/react';
import { ChevronDown } from 'lucide-react';
import { useState } from 'react';
import products from '@/wayfinder/routes/site/products';

type Category = Vevey.PanelSite.Shared.Data.StoreCategoryData;

const LINK = 'block rounded-lg px-3 py-2.5 leading-snug underline-offset-4 hover:underline';

/** The categories under the one above them, in the order the shop gave. Those at the top come together, without a title. */
function groupsOf(categories: Category[]): [string | null, Category[]][] {
    const groups = new Map<string | null, Category[]>();

    for (const category of categories) {
        groups.set(category.groupSlug, [...(groups.get(category.groupSlug) ?? []), category]);
    }

    return [...groups];
}

/** One button whatever the number of categories, so the header keeps its size as the shop grows. */
export function CategoryMenu({ categories }: { categories: Category[] }) {
    const [isOpen, setIsOpen] = useState(false);
    const close = () => setIsOpen(false);

    return (
        <Popover open={isOpen} onOpenChange={setIsOpen}>
            <PopoverTrigger className="order-2 flex cursor-pointer items-center gap-1.5 py-2.5 font-heading text-[15px] font-semibold underline-offset-4 hover:underline md:order-none md:text-base">
                Categorias
                <ChevronDown aria-hidden="true" className="size-4" />
            </PopoverTrigger>
            <PopoverContent
                align="start"
                sideOffset={8}
                className="max-h-[min(70vh,var(--available-height))] w-[min(640px,calc(100vw-32px))] overflow-y-auto rounded-xl p-4 text-base ring-foreground"
            >
                <nav aria-label="Categorias">
                    <div className="columns-2 gap-x-4 md:columns-3">
                        {groupsOf(categories).map(([group, inGroup]) => (
                            <section key={group ?? ''} className="mb-4">
                                {group !== null && (
                                    <h2 className="break-after-avoid px-3 pt-1 font-heading text-lg font-extrabold">
                                        <Link
                                            href={products.index({ query: { 'filter[category]': group } })}
                                            onClick={close}
                                            className="underline-offset-4 hover:underline"
                                        >
                                            {inGroup[0]?.group}
                                        </Link>
                                    </h2>
                                )}
                                <ul>
                                    {inGroup.map((category) => (
                                        <li key={category.slug} className="break-inside-avoid">
                                            <Link
                                                href={products.index({ query: { 'filter[category]': category.slug } })}
                                                onClick={close}
                                                className={LINK}
                                            >
                                                {category.name}
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            </section>
                        ))}
                    </div>
                    <Link href={products.index()} onClick={close} className={`${LINK} border-t font-bold`}>
                        Ver todos os produtos
                    </Link>
                </nav>
            </PopoverContent>
        </Popover>
    );
}
