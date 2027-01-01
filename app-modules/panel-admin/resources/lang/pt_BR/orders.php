<?php

declare(strict_types=1);

return [
    'paid_twice' => 'Este pedido foi pago mais de uma vez. O Admin precisa estornar um dos pagamentos.',
    'by_the_system' => 'Cliente ou sistema',
    'see_order' => 'Ver pedido',
    'advance' => [
        'preparing' => 'Começar a separar',
        'ready' => 'Marcar como pronto',
        'shipped' => 'Marcar como enviado',
        'delivered' => 'Marcar como entregue',
        'none' => 'Avançar',
        'done' => 'Pedido atualizado: :status',
    ],
    'take_stock' => [
        'done' => 'Estoque baixado. O pedido pode ser separado.',
        'waiting' => 'Pago depois que a reserva venceu: o estoque não foi baixado. O Admin decide entre entregar e estornar.',
        'paid_after_cancelled' => 'Pago depois que o pedido foi cancelado: nada será entregue. O Admin precisa estornar.',
    ],
    'refund' => [
        'label' => 'Estornar',
        'description' => 'O dinheiro volta para o cliente. O estoque não volta sozinho: se a mercadoria ficou na loja, ajuste pela contagem.',
        'succeeded' => 'Estorno feito',
        'pending' => 'Estorno pedido. O provedor ainda não confirmou.',
        'failed' => 'O provedor recusou o estorno. Nada foi devolvido.',
        'not_refundable' => 'O valor é maior do que resta para estornar, ou o pagamento mudou. Confira e tente de novo.',
    ],
    'refused' => [
        'title' => 'Não foi possível concluir',
        'changed' => 'O pedido mudou enquanto a tela estava aberta. Confira o status atual.',
    ],
    'pos' => [
        'walk_in' => 'Cliente do balcão',
        'done' => 'Venda :number registrada: :total',
        'already_recorded' => 'Esta venda já tinha sido registrada',
        'already_recorded_body' => 'As mudanças feitas depois não entraram. Confira o pedido antes de vender de novo.',
        'not_for_sale' => 'Não está mais à venda: :products. Tire da lista e tente de novo.',
        'refused_body' => 'Algum produto saiu de venda ou os dados não conferem. Confira os itens e tente de novo.',
    ],
    'alerts' => [
        'paid_twice' => [
            'title' => 'Pedido :number pago mais de uma vez',
            'body' => 'Duas cobranças do mesmo pedido foram pagas. Confira e estorne uma delas.',
        ],
        'paid_without_stock' => [
            'title' => 'Pedido :number pago sem reserva de estoque',
            'body' => 'O pagamento foi confirmado depois que a reserva venceu, e o estoque não foi baixado. Decida entre entregar e estornar.',
            'body_cancelled' => 'O pagamento foi confirmado depois que o pedido foi cancelado por falta de pagamento. Confira e estorne.',
        ],
    ],
];
