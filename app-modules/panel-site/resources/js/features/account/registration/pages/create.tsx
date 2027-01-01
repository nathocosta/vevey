import { TextField } from '@/components/form-fields';
import { FieldGroup } from '@/components/ui/field';
import { StoreButton } from '@site/components/store-button';
import { PageTitle, StoreShell } from '@site/layouts/store-shell';
import { Head, Link, useForm } from '@inertiajs/react';
import login from '@/wayfinder/routes/site/login';
import passwordLink from '@/wayfinder/routes/site/password-link';
import registration from '@/wayfinder/routes/site/registration';

export default function Registration({ isBuying, passwordHint }: { isBuying: boolean; passwordHint: string }) {
    const form = useForm({ name: '', email: '', password: '' });

    return (
        <StoreShell
            color={null}
            opening={
                <div className="pt-6 pb-10">
                    <Head title="Criar conta" />
                    <PageTitle>Criar conta</PageTitle>
                    {isBuying && (
                        <p className="mt-4 text-lg">
                            Sua sacola está guardada. Com a conta criada você segue para o pagamento.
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
                    form.submit(registration.store(), { onError: () => form.reset('password') });
                }}
            >
                <p className="mb-6">Os pedidos feitos com a conta aparecem em Meus pedidos em qualquer aparelho.</p>
                <FieldGroup>
                    <TextField
                        label="Nome"
                        required
                        autoComplete="name"
                        maxLength={255}
                        value={form.data.name}
                        onValueChange={(name) => form.setData('name', name)}
                        error={form.errors.name}
                    />
                    <TextField
                        label="E-mail"
                        required
                        type="email"
                        autoComplete="username"
                        maxLength={255}
                        value={form.data.email}
                        onValueChange={(email) => form.setData('email', email)}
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
                        Criar conta
                    </StoreButton>
                </FieldGroup>
                <p className="mt-6">
                    Já tem conta?{' '}
                    <Link href={login.create()} className="font-semibold underline underline-offset-4">
                        Entrar
                    </Link>
                </p>
                <p className="mt-6">
                    Já foi cadastrado na loja e não tem senha?{' '}
                    <Link href={passwordLink.create()} className="font-semibold underline underline-offset-4">
                        Receber link por e-mail
                    </Link>
                </p>
            </form>
        </StoreShell>
    );
}
