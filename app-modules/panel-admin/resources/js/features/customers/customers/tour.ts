import type { TourStep } from '@/lib/tour';
import { tablePagesStep, tableSelectionStep } from '@admin/lib/table-tour';

export const customersTour: TourStep[] = [
    {
        title: 'Clientes',
        description: 'Aqui ficam os clientes cadastrados. Este tour só explica a tela: nada é alterado.',
    },
    {
        target: 'table-filters',
        title: 'Busca e filtros',
        description:
            'Procure por nome, telefone, e-mail ou CPF. A busca também acha por um contato antigo e avisa quando for o caso. Filtre por quem tem conta no site ou mostre os excluídos.',
    },
    {
        target: 'table',
        title: 'Lista de clientes',
        description: 'Clique no nome para abrir o cadastro, com os contatos e os endereços.',
    },
    tableSelectionStep,
    tablePagesStep,
    {
        target: 'page-actions',
        title: 'Novo cliente',
        description: 'Abre o cadastro de um cliente.',
    },
];

export const newCustomerTour: TourStep[] = [
    {
        title: 'Novo cliente',
        description:
            'Aqui você cadastra um cliente. Este tour só explica a tela: nada é alterado, e o que você já preencheu continua aqui.',
    },
    {
        target: 'customer-data',
        title: 'Dados do cliente',
        description:
            'O nome é obrigatório. CPF e e-mail são opcionais, e cada um só pode estar em um cadastro. Diga também de onde o cliente veio.',
    },
    {
        target: 'customer-contacts',
        title: 'Contatos',
        description:
            'Escolha o tipo e preencha o contato. O primeiro de cada tipo vira o principal. Se não tiver nenhum, tire a linha pela lixeira.',
    },
    {
        target: 'save',
        title: 'Criar cliente',
        description: 'Nada é gravado antes deste botão. Os endereços são cadastrados depois de criar.',
    },
];

export const customerTour: TourStep[] = [
    {
        title: 'Cadastro do cliente',
        description:
            'Aqui ficam os dados, os contatos e os endereços de um cliente. Este tour só explica a tela: nada é alterado.',
    },
    {
        target: 'customer-data',
        title: 'Dados do cliente',
        description: 'CPF, e-mail, se o cliente tem conta no site e quando foi cadastrado.',
    },
    {
        target: 'customer-contacts',
        title: 'Contatos',
        description:
            'O principal é o usado primeiro de cada tipo. Trocar ou aposentar um contato não apaga o antigo: ele fica no histórico, riscado.',
    },
    {
        target: 'customer-addresses',
        title: 'Endereços',
        description:
            'Um deles é o padrão. Mudar ou excluir um endereço não muda os pedidos já feitos, que guardam uma cópia.',
    },
    {
        target: 'edit',
        title: 'Editar',
        description: 'Muda o nome e o CPF.',
    },
    {
        target: 'delete',
        title: 'Excluir',
        description: 'O cadastro vai para a lixeira, e os pedidos continuam iguais. Dá para restaurar depois.',
    },
    {
        target: 'restore',
        title: 'Restaurar',
        description: 'Este cliente está na lixeira. Restaurar traz o cadastro de volta para a lista.',
    },
];
