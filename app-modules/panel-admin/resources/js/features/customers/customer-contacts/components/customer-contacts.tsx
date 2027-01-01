import { ConfirmDialog } from '@/components/confirm-dialog';
import { FormDialog } from '@/components/form-dialog';
import { OptionBadge, ToneBadge } from '@/components/tone-badge';
import { Button } from '@/components/ui/button';
import { Card, CardAction, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useDialogSubject } from '@/hooks/use-dialog-subject';
import { formatContact, formatDateTime } from '@/lib/format';
import type { Option } from '@/lib/page';
import { ContactForm } from '@admin/features/customers/customer-contacts/components/contact-form';
import { cn } from 'cn';
import { Archive, Ellipsis, Pencil, Plus, Star } from 'lucide-react';
import contacts from '@/wayfinder/routes/admin/customers/contacts';

type Customer = Vevey.PanelAdmin.Features.Customers.Customers.Data.CustomerDetailData;
type Contact = Customer['contacts'][number];

export function CustomerContacts({
    customer,
    types,
    sources,
}: {
    customer: Customer;
    types: Option[];
    sources: Option[];
}) {
    const form = useDialogSubject<Contact | undefined>();
    const retirement = useDialogSubject<Contact>();
    const primary = useDialogSubject<Contact>();

    return (
        <Card data-tour="customer-contacts">
            <CardHeader>
                <CardTitle>Contatos</CardTitle>
                {customer.canAddContact && (
                    <CardAction>
                        <Button variant="outline" size="sm" onClick={() => form.open(undefined)}>
                            <Plus />
                            Adicionar
                        </Button>
                    </CardAction>
                )}
            </CardHeader>
            <CardContent>
                {customer.contacts.length === 0 ? (
                    <p className="text-sm text-muted-foreground">Nenhum contato.</p>
                ) : (
                    <ul className="divide-y">
                        {customer.contacts.map((contact) => (
                            <li key={contact.id} className="flex items-center gap-3 py-3 first:pt-0 last:pb-0">
                                <div className="flex min-w-0 flex-1 flex-col gap-1">
                                    <span
                                        className={cn(
                                            'truncate text-sm font-medium tabular-nums',
                                            contact.retiredAt && 'text-muted-foreground line-through',
                                        )}
                                    >
                                        {formatContact(contact.type.value, contact.value)}
                                    </span>
                                    <span className="flex flex-wrap items-center gap-1.5 text-xs text-muted-foreground">
                                        <OptionBadge option={contact.type} />
                                        {contact.isPrimary && !contact.retiredAt && (
                                            <ToneBadge tone="success">Principal</ToneBadge>
                                        )}
                                        {contact.retiredAt
                                            ? `Aposentado em ${formatDateTime(contact.retiredAt)}`
                                            : contact.source.label}
                                    </span>
                                </div>
                                {customer.canChangeContacts && !contact.retiredAt && (
                                    <DropdownMenu>
                                        <DropdownMenuTrigger
                                            render={
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    aria-label={`Ações do contato ${contact.value}`}
                                                />
                                            }
                                        >
                                            <Ellipsis />
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent align="end" className="min-w-48">
                                            {!contact.isPrimary && (
                                                <DropdownMenuItem onClick={() => primary.open(contact)}>
                                                    <Star />
                                                    Tornar principal
                                                </DropdownMenuItem>
                                            )}
                                            <DropdownMenuItem onClick={() => form.open(contact)}>
                                                <Pencil />
                                                Trocar
                                            </DropdownMenuItem>
                                            <DropdownMenuItem
                                                variant="destructive"
                                                onClick={() => retirement.open(contact)}
                                            >
                                                <Archive />
                                                Aposentar
                                            </DropdownMenuItem>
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
                title={form.subject ? 'Trocar contato' : 'Novo contato'}
                description={form.subject ? 'O contato antigo fica guardado como aposentado.' : undefined}
            >
                <ContactForm
                    customerId={customer.id}
                    contact={form.subject ?? undefined}
                    types={types}
                    sources={sources}
                    onDone={form.close}
                />
            </FormDialog>
            <ConfirmDialog
                open={primary.isOpen}
                onOpenChange={primary.setIsOpen}
                title="Tornar principal"
                description={`${primary.subject?.value} passa a ser o contato usado primeiro deste tipo.`}
                confirmLabel="Tornar principal"
                action={primary.subject && contacts.primary({ customer: customer.id, identity: primary.subject.id })}
            />
            <ConfirmDialog
                open={retirement.isOpen}
                onOpenChange={retirement.setIsOpen}
                title="Aposentar contato"
                description={`${retirement.subject?.value} deixa de ser usado, mas continua no histórico do cliente.`}
                confirmLabel="Aposentar"
                destructive
                action={
                    retirement.subject && contacts.destroy({ customer: customer.id, identity: retirement.subject.id })
                }
            />
        </Card>
    );
}
