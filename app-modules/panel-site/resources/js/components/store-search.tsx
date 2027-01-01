import { formatMoney } from '@/lib/format';
import { ProductPicture } from '@site/components/product-picture';
import { Autocomplete } from '@base-ui/react/autocomplete';
import { router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import products from '@/wayfinder/routes/site/products';

type Product = Vevey.PanelSite.Shared.Data.ProductCardData;

const DELAY_MS = 200;
const MIN_LENGTH = 2;

/** The products for what is typed, once the person pauses. A failed request only leaves the list empty: Enter still searches. */
function useSuggestions(term: string): Product[] {
    const [found, setFound] = useState<Product[]>([]);
    const text = term.trim();

    useEffect(() => {
        if (text.length < MIN_LENGTH) {
            setFound([]);

            return;
        }

        const request = new AbortController();
        const timer = setTimeout(() => {
            fetch(products.suggest.url({ query: { search: text } }), {
                headers: { Accept: 'application/json' },
                signal: request.signal,
            })
                .then((response) => (response.ok ? (response.json() as Promise<Product[]>) : []))
                .then(setFound)
                .catch(() => {
                    if (!request.signal.aborted) {
                        setFound([]);
                    }
                });
        }, DELAY_MS);

        return () => {
            clearTimeout(timer);
            request.abort();
        };
    }, [text]);

    return found;
}

/** Enter shows everything found; an item of the list goes straight to the product. */
export function StoreSearch() {
    const { url } = usePage();
    const searched = new URL(url, 'http://localhost').searchParams.get('filter[search]') ?? '';
    const [term, setTerm] = useState(searched);
    const [isOpen, setIsOpen] = useState(false);
    const isTouched = useRef(false);
    const found = useSuggestions(isTouched.current ? term : '');

    // Going back or to another search keeps this component on the screen.
    useEffect(() => {
        isTouched.current = false;
        setTerm(searched);
        setIsOpen(false);
    }, [searched, url]);

    return (
        <form
            role="search"
            className="order-2 min-w-0 flex-1 basis-[180px] md:order-none md:basis-[220px]"
            onSubmit={(event) => {
                event.preventDefault();
                const search = term.trim();

                setIsOpen(false);
                router.visit(products.index({ query: search ? { 'filter[search]': search } : {} }));
            }}
        >
            <Autocomplete.Root
                items={found}
                mode="none"
                value={term}
                open={isOpen && found.length > 0}
                onOpenChange={setIsOpen}
                itemToStringValue={(product: Product) => product.name}
                onValueChange={(text, details) => {
                    if (details.reason === 'item-press') {
                        return;
                    }

                    isTouched.current = true;
                    setTerm(text);
                    setIsOpen(true);
                }}
            >
                <Autocomplete.Input
                    type="search"
                    enterKeyHint="search"
                    aria-label="Buscar produto"
                    placeholder="Buscar balão, prato, bolo"
                    maxLength={100}
                    className="h-[46px] w-full min-w-0 rounded-lg border border-foreground bg-background px-3.5 text-foreground placeholder:text-muted-foreground"
                />
                <Autocomplete.Portal>
                    <Autocomplete.Positioner sideOffset={6} className="z-50 outline-none">
                        <Autocomplete.Popup className="max-h-(--available-height) w-(--anchor-width) min-w-72 overflow-y-auto rounded-xl border border-foreground bg-background p-1.5 text-foreground">
                            <Autocomplete.List>
                                {(product: Product) => (
                                    <Autocomplete.Item
                                        key={product.id}
                                        value={product}
                                        onClick={() => router.visit(products.show(product.slug))}
                                        className="flex cursor-pointer items-center gap-3 rounded-lg px-2.5 py-2 outline-none data-highlighted:bg-muted"
                                    >
                                        <ProductPicture product={product} className="w-11 shrink-0" />
                                        <span className="min-w-0 flex-1 leading-snug">{product.name}</span>
                                        <span className="font-heading font-bold whitespace-nowrap">
                                            {product.isAvailable ? formatMoney(product.priceCents) : 'Acabou'}
                                        </span>
                                    </Autocomplete.Item>
                                )}
                            </Autocomplete.List>
                        </Autocomplete.Popup>
                    </Autocomplete.Positioner>
                </Autocomplete.Portal>
            </Autocomplete.Root>
        </form>
    );
}
