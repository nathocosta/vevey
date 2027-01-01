import { DialogForm } from '@/components/form-dialog';
import { Button } from '@/components/ui/button';
import { FieldError, FieldLegend, FieldSet } from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { slugify } from '@/lib/slug';
import { uuid7 } from '@/lib/uuid';
import { SlugFields } from '@admin/features/catalog/components/slug-fields';
import { useForm } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import routes from '@/wayfinder/routes/admin/attributes';

type Attribute = Vevey.PanelAdmin.Features.Catalog.Attributes.Data.AttributeRowData;

/** `rowId` is only for React: a value that is not saved yet has no id. */
type Value = { rowId: string; id: string | null; value: string; slug: string };

export function AttributeForm({ attribute, onDone }: { attribute?: Attribute; onDone: () => void }) {
    const form = useForm<{ name: string; slug: string; values: Value[] }>({
        name: attribute?.name ?? '',
        slug: attribute?.slug ?? '',
        values: attribute?.values.map((value) => ({ rowId: value.id, ...value })) ?? [],
    });
    const errors = form.errors as Record<string, string | undefined>;
    const setValues = (change: (values: Value[]) => Value[]) =>
        form.setData((data) => ({ ...data, values: change(data.values) }));

    const save = () => {
        form.transform((data) => ({
            ...data,
            values: data.values.map(({ id, value, slug }) =>
                attribute ? { id, value, slug } : { value, slug },
            ) as Value[],
        }));
        form.submit(attribute ? routes.update(attribute.id) : routes.store(), {
            preserveScroll: true,
            onSuccess: onDone,
        });
    };

    return (
        <DialogForm submitLabel={attribute ? 'Salvar' : 'Criar atributo'} processing={form.processing} onSubmit={save}>
            <div className="grid gap-5 sm:grid-cols-2">
                <SlugFields
                    name={form.data.name}
                    slug={form.data.slug}
                    follow={!attribute}
                    errors={form.errors}
                    onChange={(values) => form.setData((current) => ({ ...current, ...values }))}
                />
            </div>
            <FieldSet>
                <FieldLegend>Valores</FieldLegend>
                {errors.values && <FieldError>{errors.values}</FieldError>}
                {form.data.values.map((item, index) => (
                    <div key={item.rowId} className="flex flex-wrap items-start gap-2">
                        {(['value', 'slug'] as const).map((field) => {
                            const error = errors[`values.${index}.${field}`];

                            return (
                                <div key={field} className="flex min-w-0 flex-1 basis-32 flex-col gap-1">
                                    <Input
                                        aria-label={`${field === 'value' ? 'Nome' : 'Slug'} do valor ${index + 1}`}
                                        placeholder={field === 'value' ? 'Azul' : 'azul'}
                                        autoComplete="off"
                                        maxLength={255}
                                        value={item[field]}
                                        aria-invalid={error ? true : undefined}
                                        autoFocus={
                                            field === 'value' &&
                                            item.value === '' &&
                                            index === form.data.values.length - 1
                                        }
                                        onChange={(event) => {
                                            const text = event.target.value;
                                            setValues((values) =>
                                                values.map((other) => {
                                                    if (other.rowId !== item.rowId) {
                                                        return other;
                                                    }

                                                    const follows =
                                                        field === 'value' &&
                                                        other.id === null &&
                                                        (other.slug === '' || other.slug === slugify(other.value));

                                                    return {
                                                        ...other,
                                                        [field]: text,
                                                        ...(follows ? { slug: slugify(text) } : {}),
                                                    };
                                                }),
                                            );
                                        }}
                                    />
                                    {error && <FieldError>{error}</FieldError>}
                                </div>
                            );
                        })}
                        <Button
                            variant="ghost"
                            size="icon"
                            aria-label={`Tirar ${item.value || 'valor'}`}
                            onClick={() => setValues((values) => values.filter((other) => other.rowId !== item.rowId))}
                        >
                            <Trash2 />
                        </Button>
                    </div>
                ))}
                <Button
                    variant="outline"
                    className="w-fit"
                    onClick={() =>
                        setValues((values) => [...values, { rowId: uuid7(), id: null, value: '', slug: '' }])
                    }
                >
                    <Plus />
                    Adicionar valor
                </Button>
            </FieldSet>
        </DialogForm>
    );
}
