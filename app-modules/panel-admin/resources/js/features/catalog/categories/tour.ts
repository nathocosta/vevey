import type { TourStep } from '@/lib/tour';

export const categoriesTour: TourStep[] = [
    {
        title: 'Categorias',
        description:
            'As categorias organizam os produtos na loja. Uma categoria pode ter subcategorias, em um nível só. Este tour só explica a tela: nada é alterado.',
    },
    {
        target: 'table',
        title: 'Lista de categorias',
        description:
            'Veja quantos produtos cada categoria tem e se ela está ativa. As subcategorias ficam logo abaixo da categoria pai. Conforme a sua permissão, os botões no fim da linha editam ou excluem.',
    },
    {
        target: 'category-order',
        title: 'Ordem na loja',
        description:
            'As setas desta coluna sobem ou descem a categoria, e a mudança é salva na hora. As subcategorias vão junto com a categoria pai.',
    },
    {
        target: 'page-actions',
        title: 'Nova categoria',
        description: 'Crie uma categoria. Para criar uma subcategoria, escolha a categoria pai no formulário.',
    },
];
