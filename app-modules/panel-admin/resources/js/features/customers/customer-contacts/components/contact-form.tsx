import { DialogForm } from '@/components/form-dialog';
import { SelectField, SwitchField, TextField } from '@/components/form-fields';
import { formatContact } from '@/lib/format';
import type { Option } from '@/lib/page';
import { contactTyping } from '@admin/features/customers/customers/components/contact-input';
import { useForm } from '@inertiajs/react';
import contacts from '@/wayfinder/routes/admin/customers/contacts';

type Contact = Vevey.PanelAdmin.Features.Customers.Customers.Data.CustomerContactData;
type Props = { customerId: string; contact?: Contact; types: Option[]; sources: Option[]; onDone: () => void };

/** A contact is never rewritten: changing it retires the old one and adds the new, so old orders keep what they had. */
export function ContactForm({ customerId, contact, types, sources, onDone }: Props) {
    const form = useForm({
        type: contact?.type.value ?? types[0]?.value ?? '',
        value: contact ? formatContact(contact.type.value, contact.value) : '',
        source: contact?.source.value ?? 'whatsapp',
        make_primary: false,
    });
    const typing = contactTyping(form.data.type);

    return (
        <DialogForm
            submitLabel={contact ? 'Trocar contato' : 'Adicionar contato'}
            processing={form.processing}
            onSubmit={() =>
                form.submit(
                    contact
                        ? contacts.update({ customer: customerId, identity: contact.id })
                        : contacts.store(customerId),
                    { preserveScroll: true, onSuccess: onDone },
                )
            }
        >
            {!contact && (
                <SelectField
                    label="Tipo"
                    required
                    value={form.data.type}
                    onValueChange={(type) => form.setData('type', type)}
                    options={types}
                    error={form.errors.type}
                />
            )}
            <TextField
                label={contact ? contact.type.label : 'Contato'}
                required
                maxLength={255}
                autoComplete="off"
                type={typing.type}
                placeholder={typing.placeholder}
                value={form.data.value}
                onValueChange={(value) => form.setData('value', value)}
                error={form.errors.value}
            />
            <SelectField
                label="De onde veio"
                required
                value={form.data.source}
                onValueChange={(source) => form.setData('source', source)}
                options={sources}
                error={form.errors.source}
            />
            {!contact && (
                <SwitchField
                    label="Usar como principal deste tipo"
                    checked={form.data.make_primary}
                    onCheckedChange={(isPrimary) => form.setData('make_primary', isPrimary)}
                />
            )}
        </DialogForm>
    );
}
