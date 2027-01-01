import { formatMoney } from '@/lib/format';
import { StoreButton } from '@site/components/store-button';
import { SectionTitle } from '@site/layouts/store-shell';
import { useEffect, useId, useState } from 'react';
import { toast } from 'sonner';

type Pix = Vevey.PanelSite.Features.Account.Orders.Data.PixData;

function useSecondsLeft(until: string | null): number | null {
    const [now, setNow] = useState(() => Date.now());

    useEffect(() => {
        const timer = setInterval(() => setNow(Date.now()), 1000);

        return () => clearInterval(timer);
    }, []);

    return until ? Math.max(0, Math.ceil((Date.parse(until) - now) / 1000)) : null;
}

/** The page asks the server how the order stands on its own, so paying is all there is to do here. */
export function PixPayment({ pix, totalCents }: { pix: Pix; totalCents: number }) {
    const id = useId();
    const secondsLeft = useSecondsLeft(pix.expiresAt);

    if (!pix.code) {
        return (
            <section role="status">
                <SectionTitle>Gerando o Pix</SectionTitle>
                <p className="mt-3 max-w-[52ch]">
                    O pedido já está feito e os produtos estão guardados. O código aparece aqui assim que o banco
                    responder.
                </p>
            </section>
        );
    }

    const copy = async (code: string) => {
        try {
            await navigator.clipboard.writeText(code);
            toast.success('Código Pix copiado');
        } catch {
            toast.error('O navegador não deixou copiar. Selecione o código e copie.');
        }
    };

    return (
        <section aria-labelledby={`${id}-title`} className="rounded-xl bg-[#fef3c7] p-5 md:p-7">
            <h2 id={`${id}-title`} className="font-heading text-[28px] leading-tight font-extrabold tracking-[-0.03em]">
                Pague {formatMoney(totalCents)} com Pix
            </h2>
            <p className="mt-3 max-w-[56ch]">
                Copie o código, abra o aplicativo do seu banco e escolha Pix copia e cola. Esta página avisa quando o
                pagamento cair.
            </p>
            <label htmlFor={id} className="mt-5 block font-semibold">
                Código Pix
            </label>
            <textarea
                id={id}
                readOnly
                rows={3}
                value={pix.code}
                onFocus={(event) => event.target.select()}
                className="mt-1.5 w-full resize-none rounded-lg border border-foreground bg-background p-3 break-all"
            />
            <div className="mt-3 flex flex-wrap items-center gap-x-5 gap-y-3">
                <StoreButton type="button" onClick={() => void copy(pix.code!)}>
                    Copiar código Pix
                </StoreButton>
                {secondsLeft !== null && (
                    <p role="timer" className="tabular-nums">
                        Vale por mais{' '}
                        <strong>
                            {Math.floor(secondsLeft / 60)}:{String(secondsLeft % 60).padStart(2, '0')}
                        </strong>
                    </p>
                )}
            </div>
        </section>
    );
}
