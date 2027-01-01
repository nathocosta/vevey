import type { TourStep } from '@/lib/tour';
import { tablePagesStep } from '@admin/lib/table-tour';

export const stockLevelsTour: TourStep[] = [
    {
        title: 'Estoque',
        description: 'Aqui você vê quanto há de cada produto. Este tour só explica a tela: nada é alterado.',
    },
    {
        target: 'table-filters',
        title: 'Busca e filtros',
        description:
            'Procure por nome, SKU ou código de barras. "Para repor" mostra o que está abaixo do ponto de reposição, e "Negativos", o que saiu a mais do que havia.',
    },
    {
        target: 'table',
        title: 'Saldos',
        description:
            '"Em mãos" é o que há na loja, "Reservado" é o que está guardado para pedidos que esperam o pagamento e "Disponível" é o que sobra para vender. Conforme a sua permissão, os botões no fim da linha definem o ponto de reposição e abrem as movimentações do produto.',
    },
    tablePagesStep,
    {
        target: 'page-actions',
        title: 'Entrada e contagem',
        description:
            '"Dar entrada" soma ao estoque a mercadoria que chegou. Em "Contar", você informa quanto há na prateleira, e a diferença vira um ajuste.',
    },
];
