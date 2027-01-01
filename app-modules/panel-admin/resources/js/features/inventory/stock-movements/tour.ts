import type { TourStep } from '@/lib/tour';
import { tablePagesStep } from '@admin/lib/table-tour';

export const stockMovementsTour: TourStep[] = [
    {
        title: 'Movimentações',
        description:
            'Este é o histórico de tudo o que entrou e saiu do estoque. Nada aqui é apagado, e este tour só explica a tela.',
    },
    {
        target: 'table-filters',
        title: 'Filtros',
        description: 'Veja só um produto, só entradas ou saídas, ou só um motivo.',
    },
    {
        target: 'table',
        title: 'Lista de movimentações',
        description:
            'Cada linha mostra a quantidade que entrou ou saiu, o saldo que ficou, de onde veio e quem fez. Quando veio de um pedido, a origem abre o pedido.',
    },
    tablePagesStep,
];
