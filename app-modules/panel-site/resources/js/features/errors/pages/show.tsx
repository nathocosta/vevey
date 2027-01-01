import { StoreLinkButton } from '@site/components/store-button';
import { PageTitle, StoreShell } from '@site/layouts/store-shell';
import { Head } from '@inertiajs/react';
import { home } from '@/wayfinder/routes/site';

export default function ShowError({ title, body }: { title: string; body: string }) {
    return (
        <StoreShell
            color={null}
            opening={
                <div className="pt-6 pb-14">
                    <Head title={title} />
                    <PageTitle>{title}</PageTitle>
                    <p className="mt-5 mb-7 max-w-[52ch] text-lg">{body}</p>
                    <StoreLinkButton look="dark" href={home()}>
                        Ir para o início
                    </StoreLinkButton>
                </div>
            }
        />
    );
}
