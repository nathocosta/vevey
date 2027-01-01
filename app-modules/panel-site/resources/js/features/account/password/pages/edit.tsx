import { TextField } from '@/components/form-fields';
import { FieldGroup } from '@/components/ui/field';
import { StoreButton } from '@site/components/store-button';
import { PageTitle, StoreShell } from '@site/layouts/store-shell';
import { Head, Link, useForm } from '@inertiajs/react';
import passwordRoutes from '@/wayfinder/routes/site/password';
import profile from '@/wayfinder/routes/site/profile';

export default function EditPassword({ passwordHint }: { passwordHint: string }) {
    const form = useForm({ current_password: '', password: '' });

    return (
        <StoreShell
            color={null}
            opening={
                <div className="pt-4 pb-10">
                    <Head title="Trocar senha" />
                    <Link href={profile.edit()} className="inline-block py-2.5 underline underline-offset-4">
                        Voltar para meus dados
                    </Link>
                    <PageTitle>Trocar senha</PageTitle>
                </div>
            }
        >
            <form
                noValidate
                className="max-w-[440px]"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.submit(passwordRoutes.update(), { onError: () => form.reset() });
                }}
            >
                <FieldGroup>
                    <TextField
                        label="Senha atual"
                        required
                        type="password"
                        autoComplete="current-password"
                        value={form.data.current_password}
                        onValueChange={(value) => form.setData('current_password', value)}
                        error={form.errors.current_password}
                    />
                    <TextField
                        label="Senha nova"
                        required
                        type="password"
                        autoComplete="new-password"
                        description={passwordHint}
                        value={form.data.password}
                        onValueChange={(value) => form.setData('password', value)}
                        error={form.errors.password}
                    />
                    <StoreButton type="submit" disabled={form.processing}>
                        Trocar senha
                    </StoreButton>
                </FieldGroup>
            </form>
        </StoreShell>
    );
}
