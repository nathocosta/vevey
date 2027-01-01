import type { TourStep } from '@/lib/tour';

const rolePermissionsStep: TourStep = {
    target: 'role-permissions',
    title: 'Permissões',
    description:
        'As permissões ficam em grupos. Marque uma por uma, ou a caixa ao lado do nome para marcar todas daquela linha.',
};

export const rolesTour: TourStep[] = [
    {
        title: 'Papéis e permissões',
        description:
            'Um papel reúne o que uma pessoa da equipe pode ver e fazer no painel. Este tour só explica a tela: nada é alterado.',
    },
    {
        target: 'table',
        title: 'Lista de papéis',
        description:
            'Clique no nome para mudar as permissões. Os papéis marcados como "Do sistema" não podem ser excluídos. Ao excluir um papel, quem tem esse papel perde as permissões dele na hora.',
    },
    {
        target: 'page-actions',
        title: 'Novo papel',
        description: 'Crie um papel e escolha o que ele permite.',
    },
];

export const newRoleTour: TourStep[] = [
    {
        title: 'Novo papel',
        description:
            'Aqui você cria um papel para a equipe. Este tour só explica a tela: nada é alterado, e o que você já marcou continua aqui.',
    },
    {
        target: 'role-name',
        title: 'Nome',
        description: 'Dê um nome que diga o que a pessoa faz na loja.',
    },
    rolePermissionsStep,
    {
        target: 'save',
        title: 'Criar papel',
        description: 'Veja quantas permissões estão marcadas e crie o papel. Nada é gravado antes deste botão.',
    },
];

export const editRoleTour: TourStep[] = [
    {
        title: 'Permissões do papel',
        description:
            'Aqui você muda o que um papel permite. Este tour só explica a tela: nada é alterado, e o que você já marcou continua aqui.',
    },
    {
        target: 'role-name',
        title: 'Nome',
        description: 'O nome do papel. Nos papéis do sistema ele não muda, só as permissões.',
    },
    rolePermissionsStep,
    {
        target: 'save',
        title: 'Salvar',
        description: 'Veja quantas permissões estão marcadas e salve. A mudança vale para todos que têm este papel.',
    },
];
