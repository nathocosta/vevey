import { PageHeader } from '@/components/page-header';
import { useTour } from '@/components/tour';
import { RoleForm } from '@admin/features/team/roles/components/role-form';
import { editRoleTour } from '@admin/features/team/roles/tour';
import roles from '@/wayfinder/routes/admin/roles';

type Props = {
    role: Vevey.PanelAdmin.Features.Team.Roles.Data.RoleFormData;
    groups: Vevey.PanelAdmin.Features.Team.Roles.Data.PermissionGroupData[];
};

export default function RoleEdit({ role, groups }: Props) {
    useTour(editRoleTour);
    return (
        <>
            <PageHeader title={role.label} back={{ href: roles.index.url(), label: 'Papéis e permissões' }} />
            <RoleForm key={role.id} role={role} groups={groups} route={roles.update(role.id)} />
        </>
    );
}
