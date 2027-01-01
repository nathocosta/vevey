<?php

declare(strict_types=1);

return [
    'created' => 'Papel criado',
    'saved' => 'Papel salvo',
    'deleted' => 'Papel excluído',
    'errors' => [
        'name_taken' => 'Já existe um papel com este nome.',
        'built_in' => 'Este papel é usado pelo sistema: dá para mudar as permissões, mas não o nome, nem excluir.',
    ],
    'groups' => [
        'App' => 'Geral',
        'Catalog' => 'Catálogo',
        'Customers' => 'Clientes',
        'Inventory' => 'Estoque',
        'Orders' => 'Pedidos',
        'Payments' => 'Pagamentos',
        'Permissions' => 'Papéis e permissões',
        'Shared' => 'Sistema',
    ],
    'resources' => [
        'User' => 'Equipe',
        'Media' => 'Arquivos',
        'Product' => 'Produtos',
        'Category' => 'Categorias',
        'Attribute' => 'Atributos',
        'AttributeValue' => 'Valores de atributo',
        'Customer' => 'Clientes',
        'CustomerIdentity' => 'Contatos de cliente',
        'CustomerAddress' => 'Endereços de cliente',
        'StockLevel' => 'Saldos',
        'StockMovement' => 'Movimentações',
        'StockOperation' => 'Entradas e contagens',
        'StockReservation' => 'Reservas',
        'Order' => 'Pedidos',
        'OrderItem' => 'Itens de pedido',
        'OrderStatusHistory' => 'Histórico de pedido',
        'Payment' => 'Pagamentos',
        'PaymentEvent' => 'Avisos do provedor',
        'PaymentRefund' => 'Estornos',
        'Role' => 'Papéis',
        'Permission' => 'Permissões',
        'OutboxMessage' => 'Avisos internos',
    ],
];
