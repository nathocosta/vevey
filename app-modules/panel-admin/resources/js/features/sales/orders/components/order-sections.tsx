import { OptionBadge } from '@/components/tone-badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { formatDateTime, formatMoney, formatNumber } from '@/lib/format';

type Order = Vevey.PanelAdmin.Features.Sales.Orders.Data.OrderDetailData;

export function OrderItems({ order }: { order: Order }) {
    const totals = [
        ['Subtotal', order.subtotalCents],
        ['Desconto', order.discountCents],
        ['Frete', order.shippingCents],
    ] as const;

    return (
        <Card data-tour="order-items">
            <CardHeader>
                <CardTitle>Itens</CardTitle>
            </CardHeader>
            <CardContent>
                <Table>
                    <TableHeader>
                        <TableRow className="hover:bg-transparent">
                            <TableHead>SKU</TableHead>
                            <TableHead>Produto</TableHead>
                            <TableHead className="text-right">Quantidade</TableHead>
                            <TableHead className="text-right">Preço</TableHead>
                            <TableHead className="text-right">Total</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {order.items.map((item) => (
                            <TableRow key={item.id}>
                                <TableCell className="text-muted-foreground">{item.sku}</TableCell>
                                <TableCell className="font-medium">{item.name}</TableCell>
                                <TableCell className="text-right tabular-nums">{formatNumber(item.quantity)}</TableCell>
                                <TableCell className="text-right tabular-nums">
                                    {formatMoney(item.unitPriceCents)}
                                </TableCell>
                                <TableCell className="text-right tabular-nums">
                                    {formatMoney(item.totalCents)}
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
                <dl className="mt-4 ml-auto flex max-w-64 flex-col gap-1.5 text-sm tabular-nums">
                    {totals.map(([label, cents]) => (
                        <div key={label} className="flex justify-between gap-4 text-muted-foreground">
                            <dt>{label}</dt>
                            <dd>{formatMoney(cents)}</dd>
                        </div>
                    ))}
                    <div className="flex justify-between gap-4 border-t pt-1.5 text-base font-semibold">
                        <dt>Total</dt>
                        <dd>{formatMoney(order.totalCents)}</dd>
                    </div>
                </dl>
            </CardContent>
        </Card>
    );
}

export function OrderPayments({ order }: { order: Order }) {
    return (
        <Card data-tour="order-payments">
            <CardHeader>
                <CardTitle>Pagamentos</CardTitle>
            </CardHeader>
            <CardContent>
                {order.payments.length === 0 ? (
                    <p className="text-sm text-muted-foreground">Nenhuma cobrança</p>
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow className="hover:bg-transparent">
                                <TableHead>Forma</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead>Pago em</TableHead>
                                <TableHead className="text-right">Valor</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {order.payments.map((payment) => (
                                <TableRow key={payment.id}>
                                    <TableCell className="font-medium">{payment.method.label}</TableCell>
                                    <TableCell>
                                        <OptionBadge option={payment.status} />
                                    </TableCell>
                                    <TableCell className="tabular-nums">{formatDateTime(payment.paidAt)}</TableCell>
                                    <TableCell className="text-right tabular-nums">
                                        {formatMoney(payment.amountCents)}
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}
            </CardContent>
        </Card>
    );
}

export function OrderHistory({ order }: { order: Order }) {
    return (
        <Card data-tour="order-history">
            <CardHeader>
                <CardTitle>Histórico</CardTitle>
            </CardHeader>
            <CardContent>
                <ol className="flex flex-col gap-4">
                    {order.history.map((entry) => (
                        <li key={entry.id} className="flex flex-col gap-1 text-sm">
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="text-muted-foreground">{entry.kind.label}</span>
                                <OptionBadge option={entry.status} />
                            </div>
                            <span className="text-xs text-muted-foreground tabular-nums">
                                {formatDateTime(entry.createdAt)} · {entry.by}
                            </span>
                        </li>
                    ))}
                </ol>
            </CardContent>
        </Card>
    );
}
