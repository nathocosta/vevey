import type { TourStep } from '@/lib/tour';

export const pointOfSaleTour: TourStep[] = [
    {
        title: 'Venda no balcão',
        description:
            'Aqui você registra a venda de quem paga e leva na hora. Este tour só explica a tela: nada é alterado, e o que você já preencheu continua aqui.',
    },
    {
        target: 'product-search',
        title: 'Busque o produto',
        description:
            'Digite o nome ou o SKU e escolha na lista, ou passe o leitor de código de barras. Escolher o mesmo produto de novo soma 1 na quantidade.',
    },
    {
        target: 'sale-items',
        title: 'Confira os itens',
        description:
            'Os produtos escolhidos aparecem aqui, com o preço de cada um. Mude a quantidade no campo ou tire o produto pela lixeira.',
    },
    {
        target: 'payment-method',
        title: 'Forma de pagamento',
        description:
            'Marque como o cliente pagou. A tela só registra: a cobrança é feita por você, na maquininha, no Pix ou em dinheiro.',
    },
    {
        target: 'customer',
        title: 'Dados do cliente',
        description:
            'O nome já vem preenchido para quem não quer se identificar. Troque se quiser e anote o telefone, que é opcional. Os dois ficam no pedido, sem criar cadastro de cliente.',
    },
    {
        target: 'finish-sale',
        title: 'Conclua a venda',
        description:
            'Confira o total e conclua depois de receber. O pedido é registrado como pago e entregue, e os produtos saem do estoque na hora. Sem itens, o botão fica desativado.',
    },
];
