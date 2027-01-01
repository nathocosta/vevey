import type { TourStep } from '@/lib/tour';

export const tableSelectionStep: TourStep = {
    target: 'table-selection',
    title: 'Mais de um de uma vez',
    description:
        'Marque as linhas, ou a caixa do topo para marcar a página toda. Os botões para excluir ou restaurar os marcados aparecem acima da lista.',
};

export const tablePagesStep: TourStep = {
    target: 'table-pages',
    title: 'Páginas',
    description:
        'Veja quantos registros existem, escolha quantos aparecem por página e passe de uma página para outra.',
};
