import { Button } from '@/components/ui/button';
import { AuthCard } from '@admin/features/auth/components/auth-card';
import { login } from '@/wayfinder/routes/admin';

export default function AuthError({ title, body }: { title: string; body: string }) {
    return (
        <AuthCard title={title} description={body}>
            <Button render={<a href={login.url()} />} nativeButton={false}>
                Ir para o login
            </Button>
        </AuthCard>
    );
}
