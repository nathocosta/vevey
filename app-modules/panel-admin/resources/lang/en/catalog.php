<?php

declare(strict_types=1);

return [
    'products' => [
        'created' => 'Product created',
        'created_body' => 'You can send the images now.',
        'saved' => 'Product saved',
        'duplicated' => 'Copy created. Check its data and color.',
        'trashed' => '{1} Product deleted|[2,*] :count products deleted',
        'restored' => '{1} Product restored|[2,*] :count products restored',
        'images_added' => 'Images sent',
        'image_deleted' => 'Image deleted',
    ],
    'categories' => [
        'created' => 'Category created',
        'saved' => 'Category saved',
        'deleted' => 'Category deleted',
        'parent_help' => 'Only top-level categories can be a parent.',
    ],
    'attributes' => [
        'created' => 'Attribute created',
        'saved' => 'Attribute saved',
        'deleted' => 'Attribute deleted',
    ],
    'errors' => [
        'taken' => 'Already in use by “:name”.',
        'taken_by_deleted' => 'Already in use by “:name”, which is in the trash. Restore that product or use another one.',
        'price_not_positive' => 'The price must be greater than zero.',
        'promo_not_lower' => 'The promotional price must be lower than the price.',
        'slug' => 'Use only unaccented letters, numbers and hyphens.',
        'value_repeated' => 'Two values have the same slug: :slug.',
        'too_many_images' => 'A product has at most :max images.',
    ],
    'in_use' => [
        'category' => '«:name» is still in use: :usage. Move them to another category before deleting.',
        'category_products' => ':count product(s): :names',
        'category_children' => ':count subcategory(ies): :names',
        'and_more' => ':names and :count more',
        'attribute' => 'Values of «:name» are in use: :values. Remove these values from the products before deleting the attribute.',
        'attribute_values' => 'Values in use cannot be removed: :values. Remove these values from the products first.',
        'value_usage' => ':value (:count product(s))',
    ],
];
