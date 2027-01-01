import { TextField } from '@/components/form-fields';
import { FieldGroup } from '@/components/ui/field';
import { StoreButton } from '@site/components/store-button';
import { PageTitle, StoreShell } from '@site/layouts/store-shell';
import { Head, Link, useForm } from '@inertiajs/react';
import newPassword from '@/wayfinder/routes/site/new-password';
import passwordLink from '@/wayfinder/routes/site/password-link';

type Props = { token: string; email: string; isValid: boolean; passwordHint: string };

export default function NewPassword({ token, email, isValid, passwordHint }: Props) {
    const form = useForm({ email, password: '' });

    return (
        <StoreShell
            color={null}
            opening={
                <div className="pt-6 pb-10">
                    <Head title="Escolher a senha" />
                    <PageTitle>{isValid ? 'Escolha sua senha' : 'Este link não vale mais'}</PageTitle>
                </div>
            }
        >
            {isValid ? (
                <form
                    noValidate
                    className="max-w-[440px]"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.submit(newPassword.store(token), { onError: () => form.reset('password') });
                    }}
                >
                    <FieldGroup>
                        <TextField
                            label="E-mail"
                            required
                            type="email"
                            autoComplete="username"
                            readOnly
                            value={form.data.email}
                            onValueChange={() => undefined}
                            error={form.errors.email}
                        />
                        <TextField
                            label="Senha"
                            required
                            type="password"
                            autoComplete="new-password"
                            description={passwordHint}
                            value={form.data.password}
                            onValueChange={(password) => form.setData('password', password)}
                            error={form.errors.password}
                        />
                        <StoreButton type="submit" disabled={form.processing}>
                            Salvar senha e entrar
                        </StoreButton>
                    </FieldGroup>
                </form>
            ) : (
                <p className="max-w-[60ch]">
                    Ele já foi usado, passou do prazo ou foi trocado por um mais novo.{' '}
                    <Link href={passwordLink.create()} className="font-semibold underline underline-offset-4">
                        Receber outro link
                    </Link>
                </p>
            )}
        </StoreShell>
    );
}
