import { PageHeader } from '@/components/page-header';
import { RoleForm } from '@admin/features/team/roles/components/role-form';
import roles from '@/wayfinder/routes/admin/roles';

type Props = {
    role: Vevey.PanelAdmin.Features.Team.Roles.Data.RoleFormData;
    groups: Vevey.PanelAdmin.Features.Team.Roles.Data.PermissionGroupData[];
};

export default function RoleEdit({ role, groups }: Props) {
    return (
        <>
            <PageHeader title={role.label} back={{ href: roles.index.url(), label: 'Papéis e permissões' }} />
            <RoleForm key={role.id} role={role} groups={groups} route={roles.update(role.id)} />
        </>
    );
}
