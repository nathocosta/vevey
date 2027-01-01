import { TextField } from '@/components/form-fields';
import { FieldGroup } from '@/components/ui/field';
import { StoreButton } from '@site/components/store-button';
import { PageTitle, StoreShell } from '@site/layouts/store-shell';
import { Head, Link, useForm } from '@inertiajs/react';
import login from '@/wayfinder/routes/site/login';
import passwordLink from '@/wayfinder/routes/site/password-link';

export default function PasswordLink({ isSent }: { isSent: boolean }) {
    const form = useForm({ email: '' });

    return (
        <StoreShell
            color={null}
            opening={
                <div className="pt-4 pb-10">
                    <Head title="Criar ou recuperar a senha" />
                    <Link href={login.create()} className="inline-block py-2.5 underline underline-offset-4">
                        Voltar para entrar
                    </Link>
                    <PageTitle>{isSent ? 'Veja seu e-mail' : 'Criar ou recuperar a senha'}</PageTitle>
                </div>
            }
        >
            {isSent ? (
                <div role="status" className="max-w-[60ch] space-y-4">
                    <p>
                        Se este e-mail tem cadastro na loja, o link para escolher a senha chega em alguns minutos. Ele
                        funciona uma vez só.
                    </p>
                    <p>
                        Não chegou? Olhe a caixa de spam ou{' '}
                        <Link href={passwordLink.create()} className="font-semibold underline underline-offset-4">
                            peça outro link
                        </Link>
                        .
                    </p>
                </div>
            ) : (
                <form
                    noValidate
                    className="max-w-[440px]"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.submit(passwordLink.store());
                    }}
                >
                    <p className="mb-6">
                        Digite o e-mail do seu cadastro, mesmo que ele tenha sido feito na loja. Você recebe um link
                        para escolher a senha.
                    </p>
                    <FieldGroup>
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
                        <StoreButton type="submit" disabled={form.processing}>
                            Enviar link
                        </StoreButton>
                    </FieldGroup>
                </form>
            )}
        </StoreShell>
    );
}
