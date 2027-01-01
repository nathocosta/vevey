import { PageHeader } from '@/components/page-header';
import { useTour } from '@/components/tour';
import { RoleForm } from '@admin/features/team/roles/components/role-form';
import { newRoleTour } from '@admin/features/team/roles/tour';
import roles from '@/wayfinder/routes/admin/roles';

export default function RoleCreate({
    groups,
}: {
    groups: Vevey.PanelAdmin.Features.Team.Roles.Data.PermissionGroupData[];
}) {
    useTour(newRoleTour);
    return (
        <>
            <PageHeader title="Novo papel" back={{ href: roles.index.url(), label: 'Papéis e permissões' }} />
            <RoleForm groups={groups} route={roles.store()} />
        </>
    );
}
