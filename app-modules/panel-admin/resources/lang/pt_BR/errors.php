<?php

declare(strict_types=1);

return [
    403 => [
        'title' => 'Sem permissão',
        'body' => 'Seu papel não permite fazer isso. Fale com o Admin se precisar de acesso.',
    ],
    404 => [
        'title' => 'Não encontrado',
        'body' => 'O que você procura não existe mais ou o endereço está errado.',
    ],
    419 => [
        'title' => 'A página ficou aberta tempo demais',
        'body' => 'Nada foi gravado. Atualize a página e tente de novo.',
    ],
    429 => [
        'title' => 'Muitas tentativas',
        'body' => 'Espere um minuto e tente de novo.',
    ],
    500 => [
        'title' => 'Algo deu errado',
        'body' => 'O erro foi registrado. Tente de novo em instantes.',
    ],
    503 => [
        'title' => 'Em manutenção',
        'body' => 'O sistema volta em alguns minutos.',
    ],
];
