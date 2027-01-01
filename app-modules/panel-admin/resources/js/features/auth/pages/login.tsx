import { SwitchField, TextField } from '@/components/form-fields';
import { SubmitButton } from '@/components/submit-button';
import { FieldGroup } from '@/components/ui/field';
import { AuthCard } from '@admin/features/auth/components/auth-card';
import { useForm } from '@inertiajs/react';
import login from '@/wayfinder/routes/admin/login';

export default function Login({ filled }: { filled: { email: string; password: string } }) {
    const form = useForm({ ...filled, remember: true });

    return (
        <AuthCard title="Entrar" description="Painel da equipe">
            <form
                noValidate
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
                        autoFocus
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
                    <SwitchField
                        label="Continuar conectado"
                        checked={form.data.remember}
                        onCheckedChange={(remember) => form.setData('remember', remember)}
                    />
                    <SubmitButton size="lg" className="w-full" processing={form.processing}>
                        Entrar
                    </SubmitButton>
                </FieldGroup>
            </form>
        </AuthCard>
    );
}
