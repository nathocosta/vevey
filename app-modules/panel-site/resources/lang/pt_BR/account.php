<?php

declare(strict_types=1);

return [
    'invalid_phone' => 'Digite o telefone com DDD, como (11) 91234-5678.',
    'invalid_email' => 'Digite um e-mail válido, como nome@exemplo.com.',
    'email_taken' => 'Este e-mail já tem cadastro na loja. Entre com ele ou receba um link para criar a senha.',
    'phone_taken' => 'Este telefone já está em outro cadastro da loja. Use outro número.',
    'saved' => 'Dados salvos',
    'wrong_password' => 'Esta não é a sua senha atual.',
    'password_changed' => 'Senha trocada',
    'password_hint' => 'Pelo menos :min caracteres.',
    'password_too_long' => 'Use uma senha mais curta: até :max letras e números. Letra com acento conta como duas.',
    'password_set' => 'Senha salva',
    'password_link' => [
        'greeting' => 'Olá!',
        'expires' => 'O link vale por :hours horas e funciona uma vez só.',
        'first' => [
            'subject' => 'Crie sua senha na :shop',
            'body' => 'Você tem um cadastro na :shop. Confirme que este e-mail é seu e escolha uma senha para comprar no site.',
            'action' => 'Criar senha',
            'ignore' => 'Se você não fez um cadastro na loja, ignore este e-mail.',
        ],
        'forgotten' => [
            'subject' => 'Escolha outra senha na :shop',
            'body' => 'Recebemos um pedido para trocar a senha da sua conta na :shop.',
            'action' => 'Escolher outra senha',
            'ignore' => 'Se não foi você, ignore este e-mail. Sua senha continua a mesma.',
        ],
    ],
    'order_cancelled' => 'Pedido cancelado',
    'order_paid' => 'Este pedido já foi pago',
    'order_paid_body' => 'Ele não foi cancelado. Para desistir, fale com a loja.',
];
