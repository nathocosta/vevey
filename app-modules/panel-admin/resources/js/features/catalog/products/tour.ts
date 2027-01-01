import type { TourStep } from '@/lib/tour';
import { tablePagesStep, tableSelectionStep } from '@admin/lib/table-tour';

const productDataStep: TourStep = {
    target: 'product-data',
    title: 'Dados do produto',
    description:
        'Nome, slug (o nome no endereço da loja), SKU, código de barras e descrição. Só produtos ativos são vendidos: desligue "Ativo" para tirar da venda sem excluir.',
};

const productPricesStep: TourStep = {
    target: 'product-prices',
    title: 'Preços',
    description:
        'Enquanto o preço promocional estiver preenchido, é ele que o cliente paga. Apague o promocional para voltar ao preço normal.',
};

const productGroupsStep: TourStep = {
    target: 'product-groups',
    title: 'Categorias e atributos',
    description: 'Escolha em quais categorias o produto entra e os atributos dele, como cor e tamanho.',
};

export const productsTour: TourStep[] = [
    {
        title: 'Produtos',
        description: 'Este é o catálogo da loja. Este tour só explica a tela: nada é alterado.',
    },
    {
        target: 'table-filters',
        title: 'Busca e filtros',
        description:
            'Procure por nome, descrição, SKU ou código de barras. Filtre por categoria e situação, ou mostre os excluídos.',
    },
    {
        target: 'table',
        title: 'Lista de produtos',
        description:
            'Clique no título de uma coluna com setas para ordenar. Conforme a sua permissão, o menu no fim da linha edita, duplica, exclui ou restaura.',
    },
    tableSelectionStep,
    tablePagesStep,
    {
        target: 'page-actions',
        title: 'Novo produto',
        description: 'Abre o cadastro de um produto. As imagens são enviadas depois de criar.',
    },
];

export const newProductTour: TourStep[] = [
    {
        title: 'Novo produto',
        description:
            'Aqui você cadastra um produto. Este tour só explica a tela: nada é alterado, e o que você já preencheu continua aqui.',
    },
    productDataStep,
    productPricesStep,
    productGroupsStep,
    {
        target: 'save',
        title: 'Criar produto',
        description: 'Nada é gravado antes deste botão. Depois de criar, envie as imagens.',
    },
];

export const editProductTour: TourStep[] = [
    {
        title: 'Cadastro do produto',
        description:
            'Aqui você muda um produto. Este tour só explica a tela: nada é alterado, e o que você já preencheu continua aqui.',
    },
    productDataStep,
    productPricesStep,
    productGroupsStep,
    {
        target: 'save',
        title: 'Salvar',
        description: 'Grava os dados, os preços, as categorias e os atributos. As imagens não dependem deste botão.',
    },
    {
        target: 'product-images',
        title: 'Imagens',
        description:
            'Aqui cada mudança é salva na hora. A primeira imagem é a que aparece nas listas: use as setas para mudar a ordem.',
    },
    {
        target: 'duplicate',
        title: 'Duplicar',
        description:
            'Cria outro produto com os mesmos preços, categorias e atributos. O código de barras e as imagens não são copiados.',
    },
    {
        target: 'delete',
        title: 'Excluir',
        description:
            'O produto vai para a lixeira e sai da venda, e os pedidos antigos continuam iguais. Dá para restaurar depois.',
    },
    {
        target: 'restore',
        title: 'Restaurar',
        description: 'Este produto está na lixeira. Restaurar traz o produto de volta para o catálogo.',
    },
];
