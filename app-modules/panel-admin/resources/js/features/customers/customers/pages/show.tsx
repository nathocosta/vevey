import { ConfirmDialog } from '@/components/confirm-dialog';
import { DescriptionItem, DescriptionList } from '@/components/description-list';
import { FormDialog } from '@/components/form-dialog';
import { PageHeader } from '@/components/page-header';
import { useTour } from '@/components/tour';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { formatCpf, formatDateTime } from '@/lib/format';
import type { Option } from '@/lib/page';
import { CustomerAddresses } from '@admin/features/customers/customer-addresses/components/customer-addresses';
import { CustomerContacts } from '@admin/features/customers/customer-contacts/components/customer-contacts';
import { CustomerForm } from '@admin/features/customers/customers/components/customer-form';
import { customerTour } from '@admin/features/customers/customers/tour';
import { Archive, ArchiveRestore, Pencil, Trash2 } from 'lucide-react';
import { useState } from 'react';
import customers from '@/wayfinder/routes/admin/customers';

type Props = {
    customer: Vevey.PanelAdmin.Features.Customers.Customers.Data.CustomerDetailData;
    contactTypes: Option[];
    contactSources: Option[];
    states: Option[];
};

export default function CustomerShow({ customer, contactTypes, contactSources, states }: Props) {
    useTour(customerTour);
    const [isEditing, setIsEditing] = useState(false);
    const [isConfirming, setIsConfirming] = useState(false);
    const canTrash = customer.isDeleted ? customer.canRestore : customer.canDelete;

    return (
        <>
            <PageHeader
                title={customer.name}
                back={{ href: customers.index.url(), label: 'Clientes' }}
                actions={
                    <>
                        {canTrash && (
                            <Button
                                data-tour={customer.isDeleted ? 'restore' : 'delete'}
                                variant={customer.isDeleted ? 'outline' : 'destructive'}
                                onClick={() => setIsConfirming(true)}
                            >
                                {customer.isDeleted ? <ArchiveRestore /> : <Trash2 />}
                                {customer.isDeleted ? 'Restaurar' : 'Excluir'}
                            </Button>
                        )}
                        {customer.canUpdate && (
                            <Button data-tour="edit" onClick={() => setIsEditing(true)}>
                                <Pencil />
                                Editar
                            </Button>
                        )}
                    </>
                }
            />
            {customer.isDeleted && (
                <Alert>
                    <Archive />
                    <AlertDescription>Este cliente está na lixeira.</AlertDescription>
                </Alert>
            )}
            <Card data-tour="customer-data">
                <CardHeader>
                    <CardTitle>Dados do cliente</CardTitle>
                </CardHeader>
                <CardContent>
                    <DescriptionList>
                        <DescriptionItem label="CPF">{customer.cpf && formatCpf(customer.cpf)}</DescriptionItem>
                        <DescriptionItem label="E-mail">{customer.email}</DescriptionItem>
                        <DescriptionItem label="Conta no site">
                            {customer.hasAccount ? 'Tem' : 'Não tem'}
                        </DescriptionItem>
                        <DescriptionItem label="Cadastro">{formatDateTime(customer.createdAt)}</DescriptionItem>
                    </DescriptionList>
                </CardContent>
            </Card>
            <div className="grid items-start gap-6 lg:grid-cols-2">
                <CustomerContacts customer={customer} types={contactTypes} sources={contactSources} />
                <CustomerAddresses customer={customer} states={states} />
            </div>

            <FormDialog open={isEditing} onOpenChange={setIsEditing} title="Editar cliente">
                <CustomerForm customer={customer} onDone={() => setIsEditing(false)} />
            </FormDialog>
            <ConfirmDialog
                open={isConfirming}
                onOpenChange={setIsConfirming}
                title={`${customer.isDeleted ? 'Restaurar' : 'Excluir'} ${customer.name}`}
                description={
                    customer.isDeleted
                        ? 'O cadastro volta para a lista.'
                        : 'O cadastro vai para a lixeira. Os pedidos continuam iguais.'
                }
                confirmLabel={customer.isDeleted ? 'Restaurar' : 'Excluir'}
                destructive={!customer.isDeleted}
                action={customer.isDeleted ? customers.trash.destroy() : customers.trash.store()}
                data={{ ids: [customer.id] }}
            />
        </>
    );
}
