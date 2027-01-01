<?php

declare(strict_types=1);

return [
    'origin' => [
        'order' => 'Pedido :number',
        'count' => 'Contagem',
        'receipt' => 'Entrada sem documento',
    ],
    'receive' => [
        'done' => 'Entrada registrada',
    ],
    'count' => [
        'done' => 'Contagem registrada',
    ],
    'reorder_point_saved' => 'Ponto de reposição salvo',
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
