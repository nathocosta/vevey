import type { TourStep } from '@/lib/tour';
import { tablePagesStep } from '@admin/lib/table-tour';

export const ordersTour: TourStep[] = [
    {
        title: 'Pedidos',
        description:
            'Aqui ficam os pedidos do site, do WhatsApp e do balcão. Este tour só explica a tela: nada é alterado.',
    },
    {
        target: 'table-filters',
        title: 'Busca e filtros',
        description:
            'Procure por número, cliente, e-mail ou telefone, e filtre por pagamento, separação, canal ou recebimento. "Pago sem baixa no estoque" mostra os pedidos que esperam uma decisão: entregar ou estornar.',
    },
    {
        target: 'table',
        title: 'Lista de pedidos',
        description:
            'Clique no número para abrir o pedido. O pagamento e a separação têm situações separadas: um pedido pode estar pago e ainda não separado.',
    },
    tablePagesStep,
    {
        target: 'page-actions',
        title: 'Balcão',
        description: 'Abre a tela de venda no balcão, para quem paga e leva na hora.',
    },
];

export const orderTour: TourStep[] = [
    {
        title: 'Detalhes do pedido',
        description:
            'Aqui está tudo sobre um pedido. No topo ficam as situações do pagamento e da separação. Este tour só explica a tela: nada é alterado.',
    },
    {
        target: 'order-notice',
        title: 'Aviso',
        description: 'Este pedido precisa de atenção. O aviso diz o que aconteceu e o que fazer.',
    },
    {
        target: 'order-summary',
        title: 'Resumo',
        description:
            'Quem comprou, por onde e como vai receber. Nas entregas, aparecem também o endereço e o código de rastreio.',
    },
    {
        target: 'order-items',
        title: 'Itens',
        description:
            'O que foi comprado e o total. Os preços são os do momento da compra: mudar o produto depois não muda o pedido.',
    },
    {
        target: 'order-payments',
        title: 'Pagamentos',
        description: 'As cobranças deste pedido, com a situação e o valor de cada uma.',
    },
    {
        target: 'order-history',
        title: 'Histórico',
        description: 'Cada mudança do pagamento e da separação, com a data e quem fez.',
    },
    {
        target: 'next-step',
        title: 'Próxima etapa',
        description:
            'Leva o pedido para a etapa seguinte, uma de cada vez: separar, pronto, enviado e entregue. Na retirada, não há envio. Ao marcar como enviado, você pode informar o código de rastreio.',
    },
    {
        target: 'take-stock',
        title: 'Entregar mesmo assim',
        description:
            'O pagamento chegou depois que a reserva venceu, e o estoque não foi baixado. Confira a prateleira: este botão baixa o estoque, mesmo que o saldo fique negativo, e o pedido segue para a separação.',
    },
    {
        target: 'refund',
        title: 'Estornar',
        description:
            'Devolve ao cliente todo o pagamento ou parte dele. O estoque não volta sozinho: se a mercadoria ficou na loja, ajuste pela contagem.',
    },
];
