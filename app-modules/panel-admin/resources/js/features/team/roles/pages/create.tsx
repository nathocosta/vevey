import { PageHeader } from '@/components/page-header';
import { RoleForm } from '@admin/features/team/roles/components/role-form';
import roles from '@/wayfinder/routes/admin/roles';

export default function RoleCreate({
    groups,
}: {
    groups: Vevey.PanelAdmin.Features.Team.Roles.Data.PermissionGroupData[];
}) {
    return (
        <>
            <PageHeader title="Novo papel" back={{ href: roles.index.url(), label: 'Papéis e permissões' }} />
            <RoleForm groups={groups} route={roles.store()} />
        </>
    );
}
