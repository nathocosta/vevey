<?php

declare(strict_types=1);

return [
    'customers' => [
        'created' => 'Customer created',
        'saved' => 'Customer saved',
        'trashed' => '{1} Customer deleted|[2,*] :count customers deleted',
        'restored' => '{1} Customer restored|[2,*] :count customers restored',
    ],
    'identities' => [
        'added' => 'Contact added',
        'replaced' => 'Contact replaced',
        'retired' => 'Contact retired',
        'made_primary' => 'Main contact changed',
    ],
    'addresses' => [
        'saved' => 'Address saved',
        'deleted' => 'Address deleted',
        'made_default' => 'Default address changed',
    ],
    'errors' => [
        'invalid_contact' => 'Not a valid :type.',
        'invalid_cpf' => 'Invalid CPF.',
        'invalid_zip_code' => 'The ZIP code has 8 digits.',
        'invalid_state' => 'Invalid state.',
        'cpf_taken' => 'This CPF already belongs to another customer.',
        'email_taken' => 'This email already belongs to another customer.',
        'already_registered_deleted' => 'It belongs to a deleted customer. Restore that customer instead of registering another.',
        'contact_in_use' => 'The contact :value is already active for another customer (:name). Retire it there first.',
        'contact_own' => 'The contact :value is already an active contact of this customer.',
        'contact_in_use_deleted' => 'The contact :value belongs to a deleted customer (:name). Restore that customer to retire the contact there.',
        'customer_deleted' => 'This customer is deleted. Restore it before changing it.',
        'contact_retired' => 'This contact is retired.',
    ],
];
