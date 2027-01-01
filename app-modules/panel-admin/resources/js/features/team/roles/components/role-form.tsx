import { DescriptionItem } from '@/components/description-list';
import { TextField } from '@/components/form-fields';
import { SubmitButton } from '@/components/submit-button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { FieldError } from '@/components/ui/field';
import { useForm } from '@inertiajs/react';

type Group = Vevey.PanelAdmin.Features.Team.Roles.Data.PermissionGroupData;
type Role = Vevey.PanelAdmin.Features.Team.Roles.Data.RoleFormData;
type Props = { role?: Role; groups: Group[]; route: { url: string; method: 'post' | 'put' } };

export function RoleForm({ role, groups, route }: Props) {
    const form = useForm({ name: role?.name ?? '', permission_ids: role?.permissionIds ?? [] });
    const chosen = new Set(form.data.permission_ids);
    const errors = form.errors as Record<string, string | undefined>;
    const permissionsError =
        errors.permission_ids ?? Object.entries(errors).find(([key]) => key.startsWith('permission_ids.'))?.[1];

    const set = (ids: string[], isOn: boolean) => {
        const next = new Set(chosen);
        ids.forEach((id) => (isOn ? next.add(id) : next.delete(id)));
        form.setData('permission_ids', [...next]);
    };

    return (
        <form
            noValidate
            className="flex flex-col gap-6"
            onSubmit={(event) => {
                event.preventDefault();
                form.submit(route, { preserveScroll: role ? true : 'errors', onSuccess: () => form.setDefaults() });
            }}
        >
            <Card data-tour="role-name">
                <CardContent>
                    {role?.isBuiltIn ? (
                        <DescriptionItem label="Nome">
                            {role.label}
                            <span className="block font-normal text-muted-foreground">
                                Este papel vem com o sistema: o nome não muda, só as permissões.
                            </span>
                        </DescriptionItem>
                    ) : (
                        <TextField
                            label="Nome"
                            required
                            maxLength={255}
                            autoComplete="off"
                            className="max-w-md"
                            value={form.data.name}
                            onValueChange={(name) => form.setData('name', name)}
                            error={errors.name}
                        />
                    )}
                    {role?.isBuiltIn && errors.name && <FieldError>{errors.name}</FieldError>}
                </CardContent>
            </Card>
            {permissionsError && <FieldError>{permissionsError}</FieldError>}
            {groups.map((group, index) => (
                <Card key={group.label} data-tour={index === 0 ? 'role-permissions' : undefined}>
                    <CardHeader>
                        <CardTitle>{group.label}</CardTitle>
                    </CardHeader>
                    <CardContent className="divide-y">
                        {group.resources.map((resource) => {
                            const ids = resource.permissions.map((permission) => permission.value);
                            const count = ids.filter((id) => chosen.has(id)).length;

                            return (
                                <fieldset
                                    key={resource.label}
                                    className="grid gap-3 py-4 first:pt-0 last:pb-0 md:grid-cols-[14rem_minmax(0,1fr)]"
                                >
                                    <legend className="sr-only">{resource.label}</legend>
                                    <label className="flex h-fit items-center gap-2 text-sm font-medium">
                                        <Checkbox
                                            checked={count === ids.length}
                                            indeterminate={count > 0 && count < ids.length}
                                            onCheckedChange={(isOn) => set(ids, isOn)}
                                        />
                                        {resource.label}
                                    </label>
                                    <div className="grid grid-cols-1 gap-x-4 gap-y-2.5 sm:grid-cols-2 xl:grid-cols-3">
                                        {resource.permissions.map((permission) => (
                                            <label key={permission.value} className="flex items-center gap-2 text-sm">
                                                <Checkbox
                                                    checked={chosen.has(permission.value)}
                                                    onCheckedChange={(isOn) => set([permission.value], isOn)}
                                                />
                                                {permission.label}
                                            </label>
                                        ))}
                                    </div>
                                </fieldset>
                            );
                        })}
                    </CardContent>
                </Card>
            ))}
            <div
                data-tour="save"
                className="sticky bottom-0 -mx-4 flex items-center justify-between gap-4 border-t bg-background px-4 py-3 md:-mx-6 md:px-6"
            >
                <span className="text-sm text-muted-foreground tabular-nums">
                    {chosen.size === 1 ? '1 permissão' : `${chosen.size} permissões`}
                </span>
                <SubmitButton processing={form.processing}>{role ? 'Salvar' : 'Criar papel'}</SubmitButton>
            </div>
        </form>
    );
}
