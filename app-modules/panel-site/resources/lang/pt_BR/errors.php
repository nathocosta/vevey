<?php

declare(strict_types=1);

return [
    403 => ['title' => 'Você não pode abrir esta página', 'body' => 'Volte para o início e continue a sua festa.'],
    404 => ['title' => 'Não achamos esta página', 'body' => 'O produto saiu de venda ou o endereço está errado.'],
    419 => ['title' => 'A página ficou aberta tempo demais', 'body' => 'Nada foi enviado. Atualize a página e tente de novo.'],
    429 => ['title' => 'Muitas tentativas seguidas', 'body' => 'Espere alguns minutos e tente de novo.'],
    500 => ['title' => 'Algo deu errado na loja', 'body' => 'O erro foi registrado. Tente de novo em instantes.'],
    503 => ['title' => 'A loja está em manutenção', 'body' => 'Voltamos em alguns minutos.'],
];
