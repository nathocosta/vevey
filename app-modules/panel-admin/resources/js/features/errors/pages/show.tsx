import { Button } from '@/components/ui/button';
import { Head, Link } from '@inertiajs/react';
import { home } from '@/wayfinder/routes/admin';

export default function ErrorPage({ status, title, body }: { status: number; title: string; body: string }) {
    return (
        <div className="flex flex-1 flex-col items-center justify-center gap-4 py-16 text-center">
            <Head title={title} />
            <p className="text-sm font-medium text-muted-foreground tabular-nums">Erro {status}</p>
            <h1 className="text-2xl font-semibold tracking-tight">{title}</h1>
            <p className="max-w-md text-muted-foreground">{body}</p>
            <Button render={<Link href={home()} />} nativeButton={false}>
                Voltar ao início
            </Button>
        </div>
    );
}
