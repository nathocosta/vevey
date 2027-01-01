import { useDialogSubject } from '@/hooks/use-dialog-subject';
import { ConfirmDialog } from '@/components/confirm-dialog';
import { CopyButton } from '@/components/copy-button';
import { DescriptionItem, DescriptionList } from '@/components/description-list';
import { FormDialog } from '@/components/form-dialog';
import { PageHeader } from '@/components/page-header';
import { OptionBadge } from '@/components/tone-badge';
import { useTour } from '@/components/tour';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { formatDateTime } from '@/lib/format';
import type { Option } from '@/lib/page';
import { AdvanceOrderForm } from '@admin/features/sales/orders/components/advance-order-form';
import { OrderHistory, OrderItems, OrderPayments } from '@admin/features/sales/orders/components/order-sections';
import { RefundOrderForm } from '@admin/features/sales/orders/components/refund-order-form';
import { orderTour } from '@admin/features/sales/orders/tour';
import { Link } from '@inertiajs/react';
import { ArrowRight, PackageMinus, TriangleAlert, Undo2 } from 'lucide-react';
import { useState } from 'react';
import customers from '@/wayfinder/routes/admin/customers';
import orders from '@/wayfinder/routes/admin/orders';

type Order = Vevey.PanelAdmin.Features.Sales.Orders.Data.OrderDetailData;

export default function OrderShow({ order }: { order: Order }) {
    useTour(orderTour);
    const advance = useDialogSubject<{ step: Option; takesTrackingCode: boolean }>();
    const [isRefunding, setIsRefunding] = useState(false);
    const [isTakingStock, setIsTakingStock] = useState(false);
    const { nextStep } = order;

    return (
        <>
            <PageHeader
                title={`Pedido ${order.number}`}
                back={{ href: orders.index.url(), label: 'Pedidos' }}
                description={
                    <span className="flex flex-wrap items-center gap-2">
                        <OptionBadge option={order.paymentStatus} />
                        <OptionBadge option={order.fulfillmentStatus} />
                        <span className="tabular-nums">{formatDateTime(order.createdAt)}</span>
                    </span>
                }
                actions={
                    <>
                        {order.canRefund && (
                            <Button data-tour="refund" variant="destructive" onClick={() => setIsRefunding(true)}>
                                <Undo2 />
                                Estornar
                            </Button>
                        )}
                        {order.canTakeStock && (
                            <Button data-tour="take-stock" variant="outline" onClick={() => setIsTakingStock(true)}>
                                <PackageMinus />
                                Entregar mesmo assim
                            </Button>
                        )}
                        {nextStep && (
                            <Button
                                data-tour="next-step"
                                onClick={() =>
                                    advance.open({ step: nextStep, takesTrackingCode: order.nextStepTakesTrackingCode })
                                }
                            >
                                <ArrowRight />
                                {nextStep.label}
                            </Button>
                        )}
                    </>
                }
            />

            {order.notices.map((notice) => (
                <Alert key={notice} data-tour="order-notice" variant="destructive">
                    <TriangleAlert />
                    <AlertDescription>{notice}</AlertDescription>
                </Alert>
            ))}

            <div className="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
                <div className="flex min-w-0 flex-col gap-6">
                    <Card data-tour="order-summary">
                        <CardHeader>
                            <CardTitle>Resumo</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <DescriptionList>
                                <DescriptionItem label="Cliente">
                                    {order.customerId ? (
                                        <Link
                                            href={customers.show(order.customerId)}
                                            prefetch
                                            className="underline underline-offset-4"
                                        >
                                            {order.customerName}
                                        </Link>
                                    ) : (
                                        order.customerName
                                    )}
                                </DescriptionItem>
                                <DescriptionItem label="Telefone">{order.customerPhone}</DescriptionItem>
                                <DescriptionItem label="E-mail">{order.customerEmail}</DescriptionItem>
                                <DescriptionItem label="Canal">
                                    <OptionBadge option={order.channel} />
                                </DescriptionItem>
                                <DescriptionItem label="Recebimento">
                                    <OptionBadge option={order.deliveryMethod} />
                                </DescriptionItem>
                                <DescriptionItem label="Vendedor">{order.sellerName}</DescriptionItem>
                                {order.isDelivery && (
                                    <>
                                        <DescriptionItem label="Forma de envio">{order.shippingMethod}</DescriptionItem>
                                        <DescriptionItem label="Código de rastreio">
                                            {order.trackingCode && (
                                                <span className="flex items-center gap-1">
                                                    {order.trackingCode}
                                                    <CopyButton
                                                        text={order.trackingCode}
                                                        label="Copiar código de rastreio"
                                                    />
                                                </span>
                                            )}
                                        </DescriptionItem>
                                        <DescriptionItem label="Endereço" className="sm:col-span-2 lg:col-span-4">
                                            {order.address}
                                        </DescriptionItem>
                                    </>
                                )}
                            </DescriptionList>
                        </CardContent>
                    </Card>
                    <OrderItems order={order} />
                    <OrderPayments order={order} />
                </div>
                <OrderHistory order={order} />
            </div>

            <FormDialog
                open={advance.isOpen}
                onOpenChange={advance.setIsOpen}
                title={advance.subject?.step.label ?? ''}
            >
                {advance.subject && <AdvanceOrderForm order={order} {...advance.subject} onDone={advance.close} />}
            </FormDialog>
            <FormDialog
                open={isRefunding}
                onOpenChange={setIsRefunding}
                title="Estornar"
                description="O dinheiro volta para o cliente. O estoque não volta sozinho: se a mercadoria ficou na loja, ajuste pela contagem."
            >
                <RefundOrderForm order={order} onDone={() => setIsRefunding(false)} />
            </FormDialog>
            <ConfirmDialog
                open={isTakingStock}
                onOpenChange={setIsTakingStock}
                title="Entregar mesmo assim"
                description="Confira a prateleira antes. Os itens saem do estoque agora, mesmo que o saldo fique negativo, e o pedido segue para a separação."
                confirmLabel="Baixar o estoque"
                action={orders.stock.store(order.id)}
            />
        </>
    );
}
