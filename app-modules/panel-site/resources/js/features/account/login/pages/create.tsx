import { TextField } from '@/components/form-fields';
import { FieldGroup } from '@/components/ui/field';
import { StoreButton } from '@site/components/store-button';
import { PageTitle, StoreShell } from '@site/layouts/store-shell';
import { Head, Link, useForm } from '@inertiajs/react';
import login from '@/wayfinder/routes/site/login';
import passwordLink from '@/wayfinder/routes/site/password-link';
import registration from '@/wayfinder/routes/site/registration';

export default function Login({ isBuying }: { isBuying: boolean }) {
    const form = useForm({ email: '', password: '' });

    return (
        <StoreShell
            color={null}
            opening={
                <div className="pt-6 pb-10">
                    <Head title="Entrar" />
                    <PageTitle>{isBuying ? 'Entre para comprar' : 'Entrar na conta'}</PageTitle>
                    {isBuying && (
                        <p className="mt-4 text-lg">
                            Sua sacola está guardada. Depois de entrar você segue para o pagamento.
                        </p>
                    )}
                </div>
            }
        >
            <form
                noValidate
                className="max-w-[440px]"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.submit(login.store(), { onError: () => form.reset('password') });
                }}
            >
                <FieldGroup>
                    <TextField
                        label="E-mail"
                        required
                        type="email"
                        autoComplete="username"
                        value={form.data.email}
                        onValueChange={(email) => form.setData('email', email)}
                        error={form.errors.email}
                    />
                    <TextField
                        label="Senha"
                        required
                        type="password"
                        autoComplete="current-password"
                        value={form.data.password}
                        onValueChange={(password) => form.setData('password', password)}
                        error={form.errors.password}
                    />
                    <StoreButton type="submit" disabled={form.processing}>
                        Entrar
                    </StoreButton>
                </FieldGroup>
                <p className="mt-6">
                    Ainda não tem conta?{' '}
                    <Link href={registration.create()} className="font-semibold underline underline-offset-4">
                        Criar conta
                    </Link>
                </p>
                <p className="mt-6">
                    Esqueceu a senha ou foi cadastrado na loja?{' '}
                    <Link href={passwordLink.create()} className="font-semibold underline underline-offset-4">
                        Receber link por e-mail
                    </Link>
                </p>
            </form>
        </StoreShell>
    );
}
