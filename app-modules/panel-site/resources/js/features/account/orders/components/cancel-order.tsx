import { ConfirmDialog } from '@/components/confirm-dialog';
import { StoreButton } from '@site/components/store-button';
import { SectionTitle } from '@site/layouts/store-shell';
import { useState } from 'react';
import orders from '@/wayfinder/routes/site/orders';

type Order = Vevey.PanelSite.Features.Account.Orders.Data.SiteOrderDetailData;

export function CancelOrder({ order }: { order: Order }) {
    const [isAsking, setIsAsking] = useState(false);

    return (
        <section className="flex flex-col items-start gap-4">
            <div>
                <SectionTitle>Mudou de ideia?</SectionTitle>
                <p className="mt-3">Você pode cancelar enquanto não pagar.</p>
            </div>
            <StoreButton type="button" look="quiet" onClick={() => setIsAsking(true)}>
                Cancelar pedido
            </StoreButton>
            <ConfirmDialog
                open={isAsking}
                onOpenChange={setIsAsking}
                title={`Cancelar o pedido ${order.number}?`}
                description="Os produtos voltam para a loja e o código Pix deixa de valer. Para comprar depois, faça um pedido novo."
                confirmLabel="Cancelar pedido"
                cancelLabel="Manter pedido"
                destructive
                action={orders.destroy(order.id)}
            />
        </section>
    );
}
