import { SelectField, TextField } from '@/components/form-fields';
import { PageHeader } from '@/components/page-header';
import { SubmitButton } from '@/components/submit-button';
import { useTour } from '@/components/tour';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { FieldError, FieldGroup } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select';
import type { Option } from '@/lib/page';
import { uuid7 } from '@/lib/uuid';
import { contactTyping } from '@admin/features/customers/customers/components/contact-input';
import { newCustomerTour } from '@admin/features/customers/customers/tour';
import { useForm } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import customers from '@/wayfinder/routes/admin/customers';

type Contact = { rowId: string; type: string; value: string };
type Props = { contactTypes: Option[]; contactSources: Option[] };

export default function CustomerCreate({ contactTypes, contactSources }: Props) {
    useTour(newCustomerTour);
    const newContact = (): Contact => ({ rowId: uuid7(), type: contactTypes[0]?.value ?? '', value: '' });
    const form = useForm<{ name: string; cpf: string; email: string; source: string; contacts: Contact[] }>(() => ({
        name: '',
        cpf: '',
        email: '',
        source: 'whatsapp',
        contacts: [newContact()],
    }));
    const { data, setData } = form;
    const errors = form.errors as Record<string, string | undefined>;
    const setContacts = (change: (contacts: Contact[]) => Contact[]) =>
        setData((current) => ({ ...current, contacts: change(current.contacts) }));
    const changeContact = (rowId: string, changes: Partial<Contact>) =>
        setContacts((contacts) =>
            contacts.map((contact) => (contact.rowId === rowId ? { ...contact, ...changes } : contact)),
        );

    return (
        <>
            <PageHeader
                title="Novo cliente"
                back={{ href: customers.index.url(), label: 'Clientes' }}
                description="Os endereços são cadastrados depois de criar."
            />
            <form
                noValidate
                className="flex flex-col gap-6"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.transform((values) => ({
                        ...values,
                        contacts: values.contacts.map(({ type, value }) => ({ type, value })) as Contact[],
                    }));
                    form.submit(customers.store());
                }}
            >
                <Card data-tour="customer-data">
                    <CardHeader>
                        <CardTitle>Dados do cliente</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <FieldGroup className="grid gap-5 sm:grid-cols-2">
                            <TextField
                                label="Nome"
                                required
                                autoFocus
                                maxLength={255}
                                autoComplete="off"
                                value={data.name}
                                onValueChange={(name) => setData('name', name)}
                                error={errors.name}
                            />
                            <TextField
                                label="CPF"
                                inputMode="numeric"
                                maxLength={20}
                                autoComplete="off"
                                value={data.cpf}
                                onValueChange={(cpf) => setData('cpf', cpf)}
                                error={errors.cpf}
                            />
                            <TextField
                                label="E-mail"
                                description="Confira com o cliente: ele recebe um link para criar a senha do site."
                                type="email"
                                maxLength={255}
                                autoComplete="off"
                                value={data.email}
                                onValueChange={(email) => setData('email', email)}
                                error={errors.email}
                            />
                            <SelectField
                                label="De onde veio"
                                required
                                value={data.source}
                                onValueChange={(source) => setData('source', source)}
                                options={contactSources}
                                error={errors.source}
                            />
                        </FieldGroup>
                    </CardContent>
                </Card>
                <Card data-tour="customer-contacts">
                    <CardHeader>
                        <CardTitle>Contatos</CardTitle>
                        <CardDescription>O primeiro de cada tipo vira o principal.</CardDescription>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-4">
                        {errors.contacts && <FieldError>{errors.contacts}</FieldError>}
                        {data.contacts.map((contact, index) => {
                            const error = errors[`contacts.${index}.value`] ?? errors[`contacts.${index}.type`];
                            const typing = contactTyping(contact.type);

                            return (
                                <div key={contact.rowId} className="flex flex-col gap-1">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <NativeSelect
                                            aria-label={`Tipo do contato ${index + 1}`}
                                            value={contact.type}
                                            onChange={(event) =>
                                                changeContact(contact.rowId, { type: event.target.value })
                                            }
                                        >
                                            {contactTypes.map((type) => (
                                                <NativeSelectOption key={type.value} value={type.value}>
                                                    {type.label}
                                                </NativeSelectOption>
                                            ))}
                                        </NativeSelect>
                                        <Input
                                            className="min-w-0 flex-1 basis-40"
                                            aria-label={`Contato ${index + 1}`}
                                            aria-invalid={error ? true : undefined}
                                            autoComplete="off"
                                            maxLength={255}
                                            type={typing.type}
                                            placeholder={typing.placeholder}
                                            value={contact.value}
                                            onChange={(event) =>
                                                changeContact(contact.rowId, { value: event.target.value })
                                            }
                                        />
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            aria-label={`Tirar o contato ${index + 1}`}
                                            onClick={() =>
                                                setContacts((contacts) =>
                                                    contacts.filter((other) => other.rowId !== contact.rowId),
                                                )
                                            }
                                        >
                                            <Trash2 />
                                        </Button>
                                    </div>
                                    {error && <FieldError>{error}</FieldError>}
                                </div>
                            );
                        })}
                        <Button
                            variant="outline"
                            className="w-fit"
                            disabled={data.contacts.length >= 20}
                            onClick={() => setContacts((contacts) => [...contacts, newContact()])}
                        >
                            <Plus />
                            Adicionar contato
                        </Button>
                    </CardContent>
                </Card>
                <div className="flex justify-end">
                    <SubmitButton data-tour="save" size="lg" processing={form.processing}>
                        Criar cliente
                    </SubmitButton>
                </div>
            </form>
        </>
    );
}
