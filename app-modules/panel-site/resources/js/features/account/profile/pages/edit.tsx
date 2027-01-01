import { TextField } from '@/components/form-fields';
import { FieldGroup } from '@/components/ui/field';
import { formatContact } from '@/lib/format';
import { AccountNav } from '@site/components/account-nav';
import { StoreButton, StoreLinkButton } from '@site/components/store-button';
import { PageTitle, SectionTitle, StoreShell } from '@site/layouts/store-shell';
import { Head, Link, useForm } from '@inertiajs/react';
import login from '@/wayfinder/routes/site/login';
import password from '@/wayfinder/routes/site/password';
import profileRoutes from '@/wayfinder/routes/site/profile';

type Profile = Vevey.PanelSite.Features.Account.Profile.Data.ProfileData;

export default function EditProfile({ profile }: { profile: Profile }) {
    const form = useForm({ name: profile.name, phone: formatContact('phone', profile.phone) });

    return (
        <StoreShell
            color={null}
            opening={
                <div className="pt-6 pb-10">
                    <Head title="Meus dados" />
                    <PageTitle>Meus dados</PageTitle>
                    <AccountNav current="profile" />
                </div>
            }
        >
            <div className="flex flex-wrap items-start gap-x-16 gap-y-12">
                <form
                    noValidate
                    className="max-w-[440px] flex-[1_1_320px]"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.submit(profileRoutes.update(), { preserveScroll: true });
                    }}
                >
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
                            label="Telefone"
                            type="tel"
                            autoComplete="tel"
                            maxLength={30}
                            description="Com DDD. A loja usa para falar sobre os seus pedidos."
                            value={form.data.phone}
                            onValueChange={(phone) => form.setData('phone', phone)}
                            error={form.errors.phone}
                        />
                        <StoreButton type="submit" disabled={form.processing}>
                            Salvar dados
                        </StoreButton>
                    </FieldGroup>
                </form>
                <div className="flex min-w-0 flex-[1_1_280px] flex-col gap-10">
                    <section>
                        <SectionTitle>Acesso</SectionTitle>
                        <p className="mt-3 break-words">
                            Você entra com o e-mail <strong>{profile.email}</strong>.
                        </p>
                        <StoreLinkButton href={password.edit()} look="quiet" className="mt-4">
                            Trocar senha
                        </StoreLinkButton>
                    </section>
                    <Link
                        href={login.destroy()}
                        as="button"
                        className="cursor-pointer self-start py-2.5 font-semibold underline underline-offset-4"
                    >
                        Sair da conta
                    </Link>
                </div>
            </div>
        </StoreShell>
    );
}
