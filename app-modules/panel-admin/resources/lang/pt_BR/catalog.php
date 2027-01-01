<?php

declare(strict_types=1);

return [
    'products' => [
        'created' => 'Produto criado',
        'created_body' => 'Agora você já pode enviar as imagens.',
        'saved' => 'Produto salvo',
        'duplicated' => 'Cópia criada. Confira os dados e a cor.',
        'trashed' => '{1} Produto excluído|[2,*] :count produtos excluídos',
        'restored' => '{1} Produto restaurado|[2,*] :count produtos restaurados',
        'images_added' => 'Imagens enviadas',
        'image_deleted' => 'Imagem excluída',
    ],
    'categories' => [
        'created' => 'Categoria criada',
        'saved' => 'Categoria salva',
        'deleted' => 'Categoria excluída',
        'parent_help' => 'Só categorias de primeiro nível podem ser pai.',
    ],
    'attributes' => [
        'created' => 'Atributo criado',
        'saved' => 'Atributo salvo',
        'deleted' => 'Atributo excluído',
    ],
    'errors' => [
        'taken' => 'Já está em uso por «:name».',
        'taken_by_deleted' => 'Já está em uso por «:name», que está na lixeira. Restaure esse produto ou use outro.',
        'price_not_positive' => 'O preço precisa ser maior que zero.',
        'promo_not_lower' => 'O preço promocional precisa ser menor que o preço.',
        'slug' => 'Use só letras sem acento, números e hífen.',
        'value_repeated' => 'Dois valores têm o mesmo slug: :slug.',
        'too_many_images' => 'Um produto tem no máximo :max imagens.',
    ],
    'in_use' => [
        'category' => '«:name» ainda está em uso: :usage. Mova-os para outra categoria antes de excluir.',
        'category_products' => ':count produto(s): :names',
        'category_children' => ':count subcategoria(s): :names',
        'and_more' => ':names e mais :count',
        'attribute' => 'Os valores de «:name» estão em uso: :values. Tire esses valores dos produtos antes de excluir o atributo.',
        'attribute_values' => 'Não dá para remover valores em uso: :values. Tire esses valores dos produtos antes de remover.',
        'value_usage' => ':value (:count produto(s))',
    ],
];
