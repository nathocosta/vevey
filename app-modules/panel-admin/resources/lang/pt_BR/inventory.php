<?php

declare(strict_types=1);

return [
    'navigation_group' => 'Estoque',
    'levels' => [
        'label' => 'Saldo',
        'plural_label' => 'Saldos',
    ],
    'movements' => [
        'label' => 'Movimentação',
        'plural_label' => 'Movimentações',
    ],
    'fields' => [
        'sku' => 'SKU',
        'product' => 'Produto',
        'on_hand' => 'Em estoque',
        'reserved' => 'Reservado',
        'available' => 'Disponível',
        'reorder_point' => 'Ponto de reposição',
        'updated_at' => 'Atualizado',
        'created_at' => 'Data',
        'document' => 'Documento',
        'note' => 'Observação',
        'items' => 'Itens',
        'quantity' => 'Quantidade',
        'counted_quantity' => 'Contado',
        'reason' => 'Motivo',
        'reason_type' => 'Tipo',
        'direction' => 'Sentido',
        'balance_after' => 'Saldo após',
        'origin' => 'Origem',
        'user' => 'Usuário',
    ],
    'filters' => [
        'below_reorder_point' => 'Abaixo do ponto de reposição',
        'negative' => 'Saldo negativo',
    ],
    'origin' => [
        'order' => 'Pedido :number',
        'count' => 'Contagem',
        'receipt' => 'Entrada sem documento',
    ],
    'add_item' => 'Adicionar produto',
    'receive' => [
        'label' => 'Entrada',
        'heading' => 'Entrada de mercadoria',
        'done' => 'Entrada registrada',
    ],
    'count' => [
        'label' => 'Contagem',
        'heading' => 'Contagem de estoque',
        'description' => 'Digite o que foi contado na prateleira. O sistema calcula a diferença e grava o ajuste.',
        'note_placeholder' => 'Contagem semanal',
        'reason_placeholder' => 'quebra, vencido…',
        'done' => 'Contagem registrada',
    ],
    'reorder_point_help' => 'Deixe vazio para não avisar.',
    'reorder_point_saved' => 'Ponto de reposição salvo',
    'refused' => 'Não foi possível registrar',
    'refused_body' => 'Nada foi gravado. Abra o formulário de novo e confira os itens.',
    'alerts' => [
        'see_movements' => 'Ver movimentações',
        'below_reorder_point' => [
            'title' => ':product abaixo do ponto de reposição',
            'body' => 'Saldo :on_hand, ponto de reposição :reorder_point. Hora de repor.',
        ],
        'negative' => [
            'title' => ':product com saldo negativo',
            'body' => 'O saldo ficou em :on_hand. Confira a prateleira e lance uma entrada ou uma contagem.',
        ],
        'diverged' => [
            'title' => 'Saldo de :product diferente das movimentações',
            'body' => 'O saldo diz :cached, mas as movimentações somam :ledger. Confira e corrija com stock:rebuild.',
        ],
    ],
];
