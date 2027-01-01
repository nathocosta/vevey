import { PageHeader } from '@/components/page-header';
import { useTour } from '@/components/tour';
import { formatNumber } from '@/lib/format';
import { homeTour } from '@admin/features/home/tour';
import { Link, usePage } from '@inertiajs/react';
import { cn } from 'cn';

type Card = Vevey.PanelAdmin.Features.Home.Data.HomeCardData;

const NUMBERS: Record<App.Enums.Tone, string> = {
    neutral: 'text-muted-foreground',
    info: 'text-info',
    primary: 'text-primary',
    success: 'text-success',
    warning: 'text-warning',
    danger: 'text-destructive',
};

export default function Home({ cards }: { cards: Card[] }) {
    useTour(homeTour);
    const { user } = usePage().props;

    return (
        <>
            <PageHeader title="Início" description={`Olá, ${user?.name}. Isto é o que espera por alguém agora.`} />
            <ul data-tour="home-cards" className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {cards.map((card) => (
                    <li key={card.label}>
                        <Link
                            href={card.href}
                            prefetch
                            className="flex h-full flex-col gap-1 rounded-xl border bg-card p-4 transition-colors outline-none hover:bg-accent/50 focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50"
                        >
                            <span className="text-sm font-medium">{card.label}</span>
                            <span className={cn('text-3xl font-semibold tabular-nums', NUMBERS[card.tone])}>
                                {formatNumber(card.count)}
                            </span>
                            <span className="text-sm text-muted-foreground">{card.hint}</span>
                        </Link>
                    </li>
                ))}
            </ul>
        </>
    );
}
