import { ConfirmDialog } from '@/components/confirm-dialog';
import { FormDialog } from '@/components/form-dialog';
import { ToneBadge } from '@/components/tone-badge';
import { Button } from '@/components/ui/button';
import { Card, CardAction, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useDialogSubject } from '@/hooks/use-dialog-subject';
import { formatZipCode } from '@/lib/format';
import type { Option } from '@/lib/page';
import { AddressForm } from '@admin/features/customers/customer-addresses/components/address-form';
import { router } from '@inertiajs/react';
import { Ellipsis, Pencil, Plus, Star, Trash2 } from 'lucide-react';
import addresses from '@/wayfinder/routes/admin/customers/addresses';

type Customer = Vevey.PanelAdmin.Features.Customers.Customers.Data.CustomerDetailData;
type Address = Customer['addresses'][number];

export function CustomerAddresses({ customer, states }: { customer: Customer; states: Option[] }) {
    const form = useDialogSubject<Address | undefined>();
    const deletion = useDialogSubject<Address>();

    return (
        <Card data-tour="customer-addresses">
            <CardHeader>
                <CardTitle>Endereços</CardTitle>
                {customer.canAddAddress && (
                    <CardAction>
                        <Button variant="outline" size="sm" onClick={() => form.open(undefined)}>
                            <Plus />
                            Adicionar
                        </Button>
                    </CardAction>
                )}
            </CardHeader>
            <CardContent>
                {customer.addresses.length === 0 ? (
                    <p className="text-sm text-muted-foreground">Nenhum endereço.</p>
                ) : (
                    <ul className="divide-y">
                        {customer.addresses.map((address) => (
                            <li key={address.id} className="flex items-start gap-3 py-3 first:pt-0 last:pb-0">
                                <div className="flex min-w-0 flex-1 flex-col gap-1 text-sm">
                                    <span className="flex flex-wrap items-center gap-1.5 font-medium">
                                        {address.label ?? 'Endereço'}
                                        {address.isDefault && <ToneBadge tone="success">Padrão</ToneBadge>}
                                    </span>
                                    <span className="text-muted-foreground">
                                        {address.street}, {address.number}
                                        {address.complement && ` — ${address.complement}`}
                                        <br />
                                        {address.district}, {address.city}/{address.state} ·{' '}
                                        {formatZipCode(address.zipCode)}
                                    </span>
                                </div>
                                {(customer.canChangeAddresses || customer.canDeleteAddresses) && (
                                    <DropdownMenu>
                                        <DropdownMenuTrigger
                                            render={
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    aria-label={`Ações do endereço ${address.street}, ${address.number}`}
                                                />
                                            }
                                        >
                                            <Ellipsis />
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent align="end" className="min-w-48">
                                            {customer.canChangeAddresses && !address.isDefault && (
                                                <DropdownMenuItem
                                                    onClick={() =>
                                                        router.put(
                                                            addresses.default.url({
                                                                customer: customer.id,
                                                                address: address.id,
                                                            }),
                                                            {},
                                                            { preserveScroll: true, preserveState: true },
                                                        )
                                                    }
                                                >
                                                    <Star />
                                                    Tornar padrão
                                                </DropdownMenuItem>
                                            )}
                                            {customer.canChangeAddresses && (
                                                <DropdownMenuItem onClick={() => form.open(address)}>
                                                    <Pencil />
                                                    Editar
                                                </DropdownMenuItem>
                                            )}
                                            {customer.canDeleteAddresses && (
                                                <DropdownMenuItem
                                                    variant="destructive"
                                                    onClick={() => deletion.open(address)}
                                                >
                                                    <Trash2 />
                                                    Excluir
                                                </DropdownMenuItem>
                                            )}
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
            <FormDialog
                open={form.isOpen}
                onOpenChange={form.setIsOpen}
                wide
                title={form.subject ? 'Editar endereço' : 'Novo endereço'}
            >
                <AddressForm
                    customerId={customer.id}
                    address={form.subject ?? undefined}
                    states={states}
                    onDone={form.close}
                />
            </FormDialog>
            <ConfirmDialog
                open={deletion.isOpen}
                onOpenChange={deletion.setIsOpen}
                title="Excluir endereço"
                description="Os pedidos já feitos guardam uma cópia e continuam iguais."
                confirmLabel="Excluir"
                destructive
                action={deletion.subject && addresses.destroy({ customer: customer.id, address: deletion.subject.id })}
            />
        </Card>
    );
}
