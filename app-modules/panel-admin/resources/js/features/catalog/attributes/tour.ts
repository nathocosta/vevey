import type { TourStep } from '@/lib/tour';
import { tablePagesStep } from '@admin/lib/table-tour';

export const attributesTour: TourStep[] = [
    {
        title: 'Atributos',
        description:
            'Atributos são o que diferencia um produto do outro, como cor e tamanho. Cada um tem os seus valores, como azul e rosa. Este tour só explica a tela: nada é alterado.',
    },
    {
        target: 'table-filters',
        title: 'Busca',
        description: 'Procure um atributo pelo nome.',
    },
    {
        target: 'table',
        title: 'Lista de atributos',
        description:
            'Veja cada atributo com os seus valores. Conforme a sua permissão, os botões no fim da linha editam ou excluem. Um atributo com valor usado por algum produto não é excluído.',
    },
    tablePagesStep,
    {
        target: 'page-actions',
        title: 'Novo atributo',
        description:
            'Crie um atributo e já cadastre os valores dele. Depois, escolha os valores no cadastro de cada produto.',
    },
];
