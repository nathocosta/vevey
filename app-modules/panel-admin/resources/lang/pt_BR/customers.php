<?php

declare(strict_types=1);

return [
    'customers' => [
        'created' => 'Cliente cadastrado',
        'saved' => 'Cliente salvo',
        'trashed' => '{1} Cliente excluído|[2,*] :count clientes excluídos',
        'restored' => '{1} Cliente restaurado|[2,*] :count clientes restaurados',
    ],
    'identities' => [
        'added' => 'Contato adicionado',
        'replaced' => 'Contato trocado',
        'retired' => 'Contato aposentado',
        'made_primary' => 'Contato principal alterado',
    ],
    'addresses' => [
        'saved' => 'Endereço salvo',
        'deleted' => 'Endereço excluído',
        'made_default' => 'Endereço padrão alterado',
    ],
    'errors' => [
        'invalid_contact' => 'Não é um :type válido.',
        'invalid_cpf' => 'CPF inválido.',
        'invalid_zip_code' => 'O CEP tem 8 números.',
        'invalid_state' => 'UF inválida.',
        'cpf_taken' => 'Este CPF já pertence a outro cliente.',
        'email_taken' => 'Este e-mail já pertence a outro cliente.',
        'already_registered_deleted' => 'Já pertence a um cliente excluído. Restaure esse cliente em vez de cadastrar outro.',
        'contact_in_use' => 'O contato :value já está ativo para outro cliente (:name). Aposente-o lá antes.',
        'contact_own' => 'O contato :value já é um contato ativo deste cliente.',
        'contact_in_use_deleted' => 'O contato :value pertence a um cliente excluído (:name). Restaure esse cliente para aposentar o contato lá.',
        'customer_deleted' => 'Este cliente está excluído. Restaure-o antes de alterar.',
        'contact_retired' => 'Este contato está aposentado.',
    ],
];
