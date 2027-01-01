import { ConfirmDialog } from '@/components/confirm-dialog';
import { PageHeader } from '@/components/page-header';
import { ToneBadge } from '@/components/tone-badge';
import { useTour } from '@/components/tour';
import { Button } from '@/components/ui/button';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useDialogSubject } from '@/hooks/use-dialog-subject';
import { formatDateTime, formatNumber } from '@/lib/format';
import { rolesTour } from '@admin/features/team/roles/tour';
import { Link } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import routes from '@/wayfinder/routes/admin/roles';

type Role = Vevey.PanelAdmin.Features.Team.Roles.Data.RoleRowData;

/** Only who manages roles gets here, so every action shows. */
export default function RolesIndex({ roles }: { roles: Role[] }) {
    useTour(rolesTour);
    const deletion = useDialogSubject<Role>();

    return (
        <>
            <PageHeader
                title="Papéis e permissões"
                description="O que cada pessoa da equipe pode ver e fazer."
                actions={
                    <Button render={<Link href={routes.create()} prefetch />} nativeButton={false}>
                        <Plus />
                        Novo papel
                    </Button>
                }
            />
            <div data-tour="table" className="overflow-hidden rounded-xl border bg-card">
                <Table>
                    <TableHeader>
                        <TableRow className="hover:bg-transparent">
                            <TableHead>Nome</TableHead>
                            <TableHead className="text-right">Permissões</TableHead>
                            <TableHead>Atualizado</TableHead>
                            <TableHead>
                                <span className="sr-only">Ações</span>
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        {roles.map((role) => (
                            <TableRow key={role.id}>
                                <TableCell>
                                    <span className="flex items-center gap-2">
                                        <Link
                                            href={routes.edit(role.id)}
                                            prefetch
                                            className="font-medium underline-offset-4 hover:underline"
                                        >
                                            {role.label}
                                        </Link>
                                        {role.isBuiltIn && <ToneBadge tone="neutral">Do sistema</ToneBadge>}
                                    </span>
                                </TableCell>
                                <TableCell className="text-right tabular-nums">
                                    {formatNumber(role.permissionsCount)}
                                </TableCell>
                                <TableCell className="text-muted-foreground tabular-nums">
                                    {formatDateTime(role.updatedAt)}
                                </TableCell>
                                <TableCell className="text-right">
                                    {!role.isBuiltIn && (
                                        <Button
                                            variant="ghost"
                                            size="icon"
                                            aria-label={`Excluir ${role.label}`}
                                            onClick={() => deletion.open(role)}
                                        >
                                            <Trash2 />
                                        </Button>
                                    )}
                                </TableCell>
                            </TableRow>
                        ))}
                    </TableBody>
                </Table>
            </div>
            <ConfirmDialog
                open={deletion.isOpen}
                onOpenChange={deletion.setIsOpen}
                title={`Excluir ${deletion.subject?.label}`}
                description="Quem tem este papel perde as permissões dele na hora."
                confirmLabel="Excluir"
                destructive
                action={deletion.subject && routes.destroy(deletion.subject.id)}
            />
        </>
    );
}
