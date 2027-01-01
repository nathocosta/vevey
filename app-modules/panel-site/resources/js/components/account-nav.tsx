import { Link } from '@inertiajs/react';
import orders from '@/wayfinder/routes/site/orders';
import profile from '@/wayfinder/routes/site/profile';

const PAGES = [
    { key: 'orders', label: 'Meus pedidos', href: orders.index() },
    { key: 'profile', label: 'Meus dados', href: profile.edit() },
] as const;

/** The two sides of an account, one click from each other. */
export function AccountNav({ current }: { current: (typeof PAGES)[number]['key'] }) {
    return (
        <nav aria-label="Minha conta" className="mt-7 flex flex-wrap gap-x-7 font-heading text-lg font-bold">
            {PAGES.map((page) => (
                <Link
                    key={page.key}
                    href={page.href}
                    aria-current={page.key === current ? 'page' : undefined}
                    className="border-b-4 border-transparent py-2 hover:underline hover:underline-offset-4 aria-[current=page]:border-current aria-[current=page]:no-underline"
                >
                    {page.label}
                </Link>
            ))}
        </nav>
    );
}
