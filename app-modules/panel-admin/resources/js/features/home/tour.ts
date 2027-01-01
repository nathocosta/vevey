import type { TourStep } from '@/lib/tour';

export const homeTour: TourStep[] = [
    {
        title: 'Início',
        description: 'Esta tela mostra o que espera por alguém agora. Este tour só explica a tela: nada é alterado.',
    },
    {
        target: 'home-cards',
        title: 'O que precisa de atenção',
        description:
            'Cada cartão conta uma pendência, como pedidos para separar ou produtos para repor. Clique no cartão para abrir a lista já filtrada.',
    },
    {
        target: 'menu',
        title: 'Menu',
        description: 'Abre e recolhe o menu com as telas do painel. Você só vê as telas que o seu papel permite.',
    },
    {
        target: 'theme',
        title: 'Aparência',
        description: 'Escolha entre o tema claro, o escuro ou o mesmo do seu aparelho.',
    },
    {
        target: 'bell',
        title: 'Avisos',
        description:
            'Os avisos para você chegam aqui, e o número mostra os que ainda não foram lidos. Abrir um aviso leva para onde ele se resolve.',
    },
];
