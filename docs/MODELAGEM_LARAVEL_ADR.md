# Vevey — Migração para Laravel + Filament: discussão de modelagem (ADRs)

Data: 2026-11-02 / 2026-11-03 (sincronizado com o artefato v15 em 2026-11-03)
Mapa visual do sistema atual e das discussões de modelagem: [`docs/mapa-do-sistema.html`](mapa-do-sistema.html) (abra no navegador).

Este arquivo registra tudo o que foi discutido sobre a nova modelagem antes de migrar o sistema
de FastAPI + frontend estático para Laravel + Filament. Serve de base para os ADRs do projeto novo
e como contexto para continuar a conversa em outra sessão.

---

## 1. Contexto: o sistema atual

- **Stack**: FastAPI (Python), SQLAlchemy 2.0, Pydantic v2, PyJWT HS256, bcrypt, slowapi (rate limit),
  PostgreSQL no Supabase (sa-east-1, pooler 6543). Frontend em Vanilla JS + Tailwind CDN, 12 páginas HTML,
  `js/app.js` (~1700 linhas), `admin.html` (~2900 linhas) com fallbacks em localStorage.
- **Tabelas (10)**: categorias, produtos, produtos_categorias, clientes, enderecos, pedidos, itens_pedido,
  pagamentos, historico_status_pedidos, usuarios_admin.
- **Enums Python/Postgres**: CargoAdmin (ADMIN/OPERADOR/LOGISTICA), StatusPedido, MetodoPagamento,
  StatusPagamento, TipoEntrega.
- **Triggers no banco (3)** em `database/schema.sql`: baixa de estoque, histórico de status, updated_at.

### Achados relevantes para a modelagem

| Achado | Onde | Efeito |
|---|---|---|
| Estoque debitado duas vezes | código + trigger | saldo errado após cada pedido |
| Dinheiro em float/Numeric sem padrão | models + schemas | divergência de preço entre tela e API |
| Cliente "placeholder" com senha fake para pedido de WhatsApp/visitante | pedidos.py | bloqueia cadastro futuro do mesmo email |
| Status de pedido único misturando pagamento, separação e entrega | StatusPedido | transições inválidas, `aprovar-teste` usa `EM_SEPARACAO` que não existe (500) e não tem auth |
| `minha-conta` chama `GET /pedidos/` (rota admin) em vez de `/pedidos/meus` | frontend | 403 para cliente |
| Upload de imagem no disco do servidor da API | produtos.py | some em deploy efêmero |
| `schema.sql` desatualizado em relação aos models | database/ | fonte de verdade ambígua |
| Admin assume cargo ADMIN quando API está fora | admin.html | escalação de permissão na UI |

---

## 2. Decisões já tomadas (Richard)

Regras transversais, todas decididas em 2026-11-02:

1. **Nada de triggers no banco.** Regras de negócio ficam na aplicação (`DB::transaction` + `lockForUpdate`).
   Constraints declarativas (CHECK, UNIQUE, FK, NOT NULL) continuam bem-vindas. Motivo: "pode dar b.o muito fácil".
2. **Sem enum nativo no Postgres.** Coluna `string` + cast para PHP enum no Eloquent.
3. **Nomenclatura padrão Laravel, em inglês.** Tabelas plural snake_case (`orders`, `order_items`),
   models singular PascalCase, pivôs singulares em ordem alfabética (`category_product`). Português só em labels de UI.
4. **Imagens com `spatie/laravel-medialibrary`.** Disco S3, conversions em WebP,
   `SpatieMediaLibraryFileUpload` / `SpatieMediaLibraryImageColumn` no Filament.
5. **Sem auditoria de produto por enquanto** (revisto em 2026-11-12: `spatie/laravel-activitylog` não entra). Não há tabela de versão de produto (ver ADR 5).
6. **Soft deletes** em produto, cliente, usuário. Produto nunca é apagado fisicamente (pedidos antigos referenciam).
7. **Guards separados**: `users` (equipe, acessa o painel via `FilamentUser::canAccessPanel`) e `customers` (loja).
8. **Arquitetura: monólito modular** (decidido 2026-11-04). Richard vai detalhar depois.
9. **Autorização por RBAC** (decidido 2026-11-04). Richard tem um módulo de projeto pronto para compartilhar;
   os papéis da equipe (hoje admin/operador/logística no repo, atendente/administrador no TCC) viram dados desse
   módulo, não enum. Detalhes quando o módulo for apresentado.
10. **Hospedagem não será Supabase** (decidido 2026-11-15). O Postgres do sistema novo fica em provedor ainda a definir;
    extensões (`unaccent`, `pg_trgm`) e dicionários deixam de ser limitação imposta pela plataforma.

---

## 3. ADR 1 — Dinheiro

**Contexto.** Hoje preços são float/Numeric sem regra, e o frontend recalcula totais.

**Decisão (cast implementado no PR do catálogo, 2026-11-15):**
- Todo valor monetário é **inteiro em centavos** (`bigint`), sufixo `_cents`: `price_cents`, `subtotal_cents`,
  `discount_cents`, `shipping_cents`, `total_cents`.
- Sem coluna `currency`: só BRL. Se um dia precisar, adiciona com default.
- Cast `App\Casts\MoneyCast` (`brick/money`): a coluna `*_cents` é lida como `Money` BRL e só aceita `Money` na
  escrita; DTOs carregam `Money`. No Filament, `MoneyInput` (digita em reais, grava `Money`) e `MoneyColumn`
  (`->money('BRL', divideBy: 100)` sobre os centavos).
- **Totais do pedido são fato histórico**, gravados na criação, nunca recalculados a partir dos produtos atuais.
  CHECK: `total_cents = subtotal_cents - discount_cents + shipping_cents`.
- Tabela `order_adjustments` (cupom, desconto Pix, frete grátis, ajuste manual) para explicar o `discount_cents`.
- Desconto rateado por linha com `Money::allocate()` para que a soma das linhas feche com o total.
- Tabela `coupons` separada.

**Pagamentos.**
- `payments` 1:N com o pedido: `amount_cents`, `method`, `provider`, `provider_id`, `status`, `expires_at`, `paid_at`.
- `payment_events`: corpo e cabeçalhos brutos do webhook + chave de idempotência (`provider`, `event_id` unique).
- Regra: **webhook dispara, GET no provedor é a verdade.** Nunca mudar status só pelo payload do webhook.

**Detalhado na implementação do módulo `payments` (Richard, 2026-12-20):**
- **A regra de ouro vale para toda transição**, não só para o webhook. Nem o payload do webhook nem as respostas de
  criar cobrança, estornar ou cancelar gravam status: tudo passa por `SyncPaymentWithProvider`, que consulta o provedor
  (`fetchCharge`) e grava o que ele responde. A cobrança sempre nasce `pending`, mesmo que o provedor responda "aprovado"
  na criação. Única exceção: o pagamento manual do balcão, que não tem provedor.
- **Regras da fronteira com o provedor** (decidido 2026-12-30; valem para todo módulo que fala com fora, como o frete):
  - **Nenhuma linha muda de status sem uma resposta do provedor sobre aquele objeto.** Webhook avisa e timeout cria
    dúvida: os dois só disparam uma consulta. Uma recusa explícita do provedor (`ChargeRefused`, `RefundRefused`) é
    resposta; qualquer outro erro é "sem resposta".
  - **"Não encontrado" não é resposta**: pode ser "ainda não aparece". Nada falha ou expira por tempo ou por não
    aparecer na consulta. Única exceção: uma cobrança que o provedor **nunca respondeu** (sem `provider_id`) não moveu
    dinheiro (o cliente não viu o QR, e o cartão só é confirmado com a resposta do provedor), então é fechada por nós
    depois do prazo: o Pix como `expired` depois de vencer (mais 2 min), o cartão como `failed` depois de 24 horas.
    Assim o pedido não fica preso a uma cobrança que ninguém pode pagar.
  - **Nosso banco primeiro, depois o provedor**: a linha (cobrança ou estorno) é gravada e commitada antes da chamada, e o
    id dela vai como chave de idempotência. Uma linha sem resposta fica `pending` e a varredura a retoma.
  - **Reenviar só a provedor idempotente** (`PaymentGateway::supportsIdempotency()`; a API Pix do Banco Central já usa o
    nosso id em `PUT /cob/{txid}` e `PUT /pix/{e2eid}/devolucao/{id}`). Sem idempotência, a linha fica pendente e a
    varredura avisa uma pessoa depois de 1 hora. O pior caso é demora, nunca dinheiro em dobro.
  - **Depois de chamar o provedor, nenhum erro volta para quem chamou**: a cobrança ou o estorno volta como está
    (`pending`, `failed` ou o que a consulta disser). Um erro faria o orders tentar de novo, ou desfazer a linha, e a
    atendente estornar de novo.
- **Criar cobrança nunca move dinheiro** (decidido 2026-12-30): o Pix é pago pelo cliente; o cartão é confirmado pelo
  cliente no navegador (com 3DS), nunca cobrado direto do servidor. Uma cobrança aberta que ninguém paga só expira.
- **O orders chama `CreateCharge` depois do commit do pedido**, nunca dentro da própria transação (decidido 2026-12-30):
  um rollback do pedido deixaria uma cobrança aberta sem pedido. Fica no docblock e num teste do orders, sem checagem no
  código.
- **Cobrança aberta é reaproveitada** (decidido 2026-12-30): `CreateCharge` para um pedido com cobrança `pending` do mesmo
  valor e método devolve essa cobrança (mesmo QR) em vez de abrir outra; pedido já pago é recusado (`OrderAlreadyPaid`).
  Não reaproveita a que teve cancelamento pedido, a sem resposta que não pode ser reenviada (provedor sem idempotência)
  nem a que vence antes da expiração pedida: esta é cancelada e substituída. A recusa de pedido já pago vale
  inclusive no balcão (`RecordManualPayment`), para um duplo clique não anunciar dois pagamentos. As duas ações rodam sob
  um lock por pedido no cache. Pagamento dividido num mesmo pedido continua adiado.
- `method`: `pix`, `credit_card`, `debit_card`, `cash`. Sem boleto: compensa em dias e a reserva de estoque dura minutos.
  Online, só Pix e crédito; débito e dinheiro só no balcão, onde todo método é pagamento manual (cartão é a maquininha).
  Pix sempre com expiração.
- `status`: `pending`, `paid`, `failed`, `expired`, `cancelled`, `partially_refunded`, `refunded`.
- `provider`: string no banco + enum PHP `PaymentProvider` (`manual`, `fake`). Cada `integration-*` acrescenta o seu case.
- `pix_code` (text) guarda o copia-e-cola, para o cliente reabrir o QR sem consultar o provedor.
- **Cancelamento** (`cancelled`): ao cancelar o pedido, o orders chama `CancelCharge`; o payments pede o cancelamento ao
  provedor (`cancelCharge`, que não faz nada num provedor sem suporte) e depois consulta. Se a consulta disser pago
  (cliente pagou no mesmo segundo), vale o item abaixo; se o provedor não cancelou, a varredura pede de novo por até 24
  horas (cartão não expira, ficaria pagável); um Pix também fecha quando expirar. O pedido de
  cancelamento fica gravado (`cancel_requested_at`): uma cobrança ainda sem resposta é reenviada com o mesmo id, para
  achá-la no provedor, e cancelada; se o provedor seguir sem responder, a varredura cancela assim que ela abrir.
- **Recusada, expirada ou cancelada que a consulta diz paga**: grava `paid` e anuncia `PaymentConfirmed`. O dinheiro entrou
  (cartão recusado tentado de novo na mesma cobrança, Pix pago no último segundo). O que fazer com pedido e estoque nesse
  caso continua adiado (ver ADR 2, "Pix pago depois da expiração").
- **Estorno** em tabela própria `payment_refunds` (uma linha por estorno, parcial ou total): `amount_cents`, `status`
  (`pending`, `succeeded`, `failed`), `provider_refund_id`, `reason`, `user_id` (quem pediu), `refunded_at`, `attempts` e
  `next_attempt_at` (reenvio de um estorno sem resposta). O status do estorno vem do provedor, que prevalece sobre o
  nosso; um estorno `succeeded` é final. Só estorno
  `succeeded` conta como devolvido; um `pending` já reduz o que ainda pode ser estornado. Estorno feito direto no painel
  do provedor aparece na próxima consulta, sem usuário. Permissão: `create_payment_refunds` (CRUD reaproveitado), só Admin.
- **Webhook**: `POST /webhooks/payments/{provider}` no próprio `payments`, fora do grupo `web`. Grava o evento (corpo e
  cabeçalhos exatamente como chegaram, para auditoria, além do que foi lido) e processa na fila; aviso repetido responde
  200 sem reprocessar; aviso assinado sem id de evento responde 400 e não é gravado; aviso assinado sem id de cobrança
  (evento de conta, de saque) responde 200 e é ignorado, para o provedor não reenviar sem parar; cabeçalhos cujo nome
  indica credencial ou cookie (`authorization`, `cookie`, `token`, `secret`, `password`, `api-key`) não são gravados. Aviso de cobrança ainda desconhecida fica pendente e é tentado de novo (o job
  tenta por prazo, não por número de tentativas, e é único por evento enquanto vive); só depois de 1 hora é dado como
  perdido e registrado no log.
- **Varreduras** (`payments:reconcile`) a cada 5 min (scheduler registrado no módulo; só pagamentos do provedor ligado,
  e nada sem provedor ligado):
  - cobranças sem resposta (`pending` sem `provider_id`): reenviadas com o mesmo id a provedor idempotente, por até 24
    horas, nunca depois de vencidas (o cliente não viu o QR, e o provedor recusaria uma expiração no passado); depois do
    prazo, fechadas (ver a exceção da regra de ouro);
  - cobranças com cancelamento pedido que o provedor não cancelou: cancelamento pedido de novo, por até 24 horas;
  - cobranças `pending` vencidas, e as sem expiração (cartão) pendentes há mais de 15 min: consultadas no provedor por até
    24 horas (muitos provedores não avisam a expiração de um Pix, e um aviso pode se perder); uma cobrança que o provedor
    mantém aberta depois disso foi abandonada, e o que fazer com o pedido é do orders;
  - estornos sem resposta: reenviados com o mesmo id a provedor idempotente, com espera crescente (5, 15, 60 min e depois
    de hora em hora), por até 7 dias. O estorno já nasce com o horário do primeiro envio, então é enviado mesmo se o
    processo cair antes de chamar o provedor;
  - pagamentos com estorno ainda `pending` no provedor: consultados por até 7 dias (estorno de cartão leva dias). Um
    estorno que o provedor aceitou e ainda mantém `pending` depois disso gera um erro no log, uma vez.

  O que segue sem resposta depois de 1 hora gera um erro no log, uma vez. A varredura nunca muda status por conta
  própria. Eventos gravados e não processados voltam para a fila por até 2 horas; depois disso são erro permanente e vão
  para o log, uma vez cada.
- **O contrato `PaymentGateway`** exige que cada integração mande o nosso id (da cobrança e do estorno) ao provedor e o
  leia de volta na consulta, e declare se o provedor é idempotente.
- Eventos de domínio: `PaymentConfirmed` (inclusive no balcão), `PaymentFailed`, `PaymentExpired`, `PaymentCancelled`,
  `PaymentRefunded`. O listener do orders precisa ser idempotente.
- **Outbox para os eventos de domínio** (decidido 2026-12-30, a implementar em ADR e branch próprios, antes do listener
  do orders): hoje o evento é disparado depois do commit no mesmo processo, e se o processo cair entre o commit e o
  listener o evento se perde. O outbox grava cada evento numa tabela de mensagens na mesma transação da mudança, e um
  relay entrega aos listeners ("pelo menos uma vez"; listeners idempotentes), com alerta quando uma mensagem fica parada.
  Mora no `shared`, porque todos os módulos publicam e consomem por ele (o frete também), e deixa o rastro do que foi
  gerado e publicado. Não usar a tabela `jobs` como outbox: ela mistura assuntos, apaga o job ao executar e depende do
  driver da fila.
- Enquanto o provedor não é escolhido, um gateway fake (`FakePaymentGateway`, no próprio `payments`) é ligado fora de produção.
  Sem provedor ligado (produção só com o balcão), pagamento, estorno e cancelamento no balcão funcionam; só o que fala
  com um provedor recusa (`NoPaymentProvider`).
- Antes de recusar um estorno de cobrança ainda `pending`, o payments consulta o provedor: o aviso de pago pode ter se
  perdido.

---

## 4. ADR 2 — Estoque: ledger simples + reservas + cache de saldo

### 4.1 Por que ledger e não só um update atômico?

Pergunta feita em 2026-11-03. Resposta:

- O update atômico (`UPDATE stock_levels SET on_hand = on_hand - 3 WHERE product_id = ? AND on_hand >= 3`)
  resolve **concorrência**. Ele continua existindo: é o que `stock_levels` faz dentro da transação com lock.
- O ledger resolve **explicabilidade**. Com só o número atual não há como responder "por que tem 7 se comprei 20
  e vendi 10?". Estoque físico diverge sempre (quebra, erro de contagem, brinde, devolução não registrada);
  sem histórico só dá para corrigir o número, nunca achar onde divergiu.
- O ledger compra: auditoria (quem, quando, por quê, referência), reconciliação na contagem física,
  reversão limpa (cancelamento = movimentação compensatória), idempotência via unique em
  `(reference_type, reference_id, reason)`, relatórios (`GROUP BY` no ledger).
- Custo: um insert a mais por movimento e a disciplina de que **todo ajuste passa por um único serviço**.
  Nunca expor `on_hand` como campo editável no Filament; só uma ação "ajustar estoque" que grava movimentação.

### 4.2 Por que não double-entry?

Double-entry (débito/crédito entre "contas" de estoque) só paga o custo quando existe:
- segundo local de estoque (transferência loja ↔ depósito),
- valoração (custo médio, CMV contábil),
- necessidade de provar que "nada se cria nem se perde" entre locais.

Vevey hoje tem um estoque. Decisão: **ledger de entrada única** (uma linha por movimento), append-only.
Se aparecer um segundo local, adiciona `location_id` nas tabelas e, se precisar, migra para double-entry depois.

### 4.3 Tabelas

**`stock_movements`** (append-only, nunca UPDATE/DELETE)

| coluna | tipo | nota |
|---|---|---|
| id | uuid | decidido 09/11: UUID em todos os models |
| product_id | FK products | |
| qty | integer, signed, NOT NULL, CHECK qty <> 0 | **única verdade**; positivo entra, negativo sai |
| direction | string, **stored generated** | `CASE WHEN qty > 0 THEN 'in' ELSE 'out' END`; app nunca escreve |
| reason | string (cast enum PHP) | `purchase`, `sale`, `return`, `adjustment` |
| reference_type / reference_id | string / uuid (`uuidMorphs`) | polimórfico: order, purchase, adjustment |
| balance_after | integer | saldo do produto após o movimento, gravado sob lock |
| user_id | FK users nullable | quem fez |
| note | text nullable | |
| created_at | timestampTz | |

Unique: `(reference_type, reference_id, reason, product_id)` como guarda de idempotência (webhook repetido não baixa duas vezes).
Corrigido em 09/11: sem `product_id` na chave, um pedido com mais de um produto não conseguiria gravar a segunda linha `sale`.

Discussão sobre `direction`:
- Pergunta: não é mais legível ter `qty_in`/`qty_out` em vez de qty negativa? Resposta: duas colunas criam
  estado inválido (as duas preenchidas, as duas zero) e obrigam `COALESCE` em todo SUM.
- Decisão: `qty` signed + `direction` como coluna gerada **stored** (não virtual) para legibilidade em consultas
  e no Filament. Redundância controlada: o banco calcula, a aplicação só lê.
- Risco de coluna stored: não dá para `ALTER` a expressão, só drop + recreate; não aceita default nem ser
  escrita. Para esta coluna isso é irrelevante, então mantém. Se um dia mudar, migration de drop/recreate.
- Sem enum nativo: `direction` e `reason` são `string`.

**`stock_reservations`**

| coluna | nota |
|---|---|
| order_id, product_id, qty | |
| status | `active`, `fulfilled`, `released` (string + enum PHP) |
| expires_at | timestampTz |
| created_at / updated_at | |

- Criada no checkout, antes do pagamento. Não toca no ledger.
- Pagamento confirmado → `fulfilled` + movimento `sale` no ledger (decidido 03/11: saída no pagamento confirmado).
- Cancelamento / expiração → `released`. Nada no ledger.
- **Pix pago depois da expiração** (reserva já `released`, pagamento confirmado depois): **adiado (09/11)**, decidir no futuro. Opções:
  (a) baixar mesmo assim com movimento `sale` e alerta, aceitando saldo negativo como exceção ao "site e WhatsApp não ficam
  negativos"; (b) só baixar se houver saldo disponível, senão o pedido vai para tratamento manual (estorno ou espera de reposição).
- **Expiração lazy**: `reserved` conta só `active AND expires_at > now()`. Job no scheduler marca `released`
  periodicamente para limpar, mas a correção não depende do job rodar.

**`stock_levels`** (cache de saldo, uma linha por produto)

| coluna | nota |
|---|---|
| product_id | PK/unique |
| on_hand | saldo físico = SUM(stock_movements.qty) |
| reserved | SUM(reservations active não expiradas) |
| available | gerado: `on_hand - reserved` |
| reorder_point | estoque mínimo para alerta (o que Richard chamava de "SKU" no início) |

- Atualizada **na mesma transação** que insere no ledger, com `lockForUpdate`.
- Para evitar deadlock em pedidos com vários itens: travar as linhas **ordenadas por `product_id`**.
- Pode ser recomputada do ledger a qualquer momento (`stock:rebuild`).

### 4.4 Reservations vs Redis

Pergunta: a reserva serve como garantia em vez de um Redis? Sim. A garantia é a transação + lock de linha no
Postgres. Redis fica para cache, filas, rate limit e sessão. Nunca para correção de estoque: um Redis que cai
ou reinicia perde reservas, e aí vende sem lastro.

### 4.5 Simulação (2 dias) registrada no artefato

- Compra de 20 brigadeiros → `purchase +20`, balance_after 20.
- Pedido web A (3 un.) → reserva active (expira em 30 min). Pago → `sale -3`, balance_after 17, reserva fulfilled.
- Pedido web B (5 un.) → reserva active. Cliente desiste / Pix expira → reserva released. Ledger intocado. Saldo 17.
- Venda no balcão de 2 → pedido com `channel = pos` (ADR 5) e `sale -2`, balance_after 15.
- Contagem física encontra 14 → `adjustment -1`, nota "quebra", balance_after 14.

---

## 5. ADR 3 — Snapshot nas linhas do pedido, sem versionamento de produto

**Contexto.** Se o produto muda de preço, nome ou descrição, o pedido antigo precisa continuar mostrando o que foi
vendido. Opção A: tabela `product_versions` e `order_items.product_version_id`. Opção B: snapshot na linha.

**Discussão.** Richard perguntou se "gravar o histórico com a versão do produto resolve". Resolve a descrição,
mas cria um join a mais em todo relatório, obriga a criar versão a cada edição (inclusive correção de typo) e
não cobre variações de preço por cupom/canal.

**Decisão (2026-11-02): snapshot na linha, sem tabela de versão.**
`order_items`: `product_id` (FK, para análise), `sku`, `name`, `unit_price_cents`, `quantity`, `discount_cents`,
`total_cents`, `product_snapshot` jsonb opcional (descrição, imagem, atributos na hora da venda).
Histórico de edição do produto não é guardado por enquanto; o pedido depende só do snapshot.

**Glossário — SKU.** *Stock Keeping Unit*: código único que identifica um produto (ou variante) no catálogo,
ex. `BRIG-TRAD-UN`. Não é estoque mínimo (isso é `reorder_point`) e não é por local de estoque: um mesmo SKU
pode ter saldo em vários locais. Produto também terá `barcode` (EAN) opcional. Sem variantes: cada cor é um produto (decidido 2026-11-03).

---

## 6. ADR 4 — Pedido: status dividido, snapshots de cliente e endereço

- `orders.payment_status`: `pending`, `paid`, `failed`, `refunded`, `partially_refunded`, `expired`. É o resumo do
  dinheiro do pedido, que pode ter várias cobranças; o histórico de cada uma fica no `payments`. Como o listener do orders
  traduz os eventos do `payments` (decidido 2026-12-30; a implementar no orders, inclusive o case `partially_refunded`
  no enum `OrderPaymentStatus`):
  - `PaymentConfirmed` → `paid`.
  - `PaymentRefunded` → `refunded` se o pagamento foi devolvido por inteiro (`isFullyRefunded`), senão
    `partially_refunded`. Sem o valor próprio, um pedido com dinheiro devolvido ficaria `paid` nos filtros e no relatório
    de vendas, ou `refunded` por inteiro. Limite: vale para um pagamento por pedido; com pagamento dividido, "por inteiro"
    passa a ser a soma das cobranças.
  - `PaymentFailed` / `PaymentExpired` → `failed` / `expired` **só se nenhuma outra cobrança do pedido estiver paga ou
    aberta**. Os eventos de cobranças diferentes chegam fora de ordem: o Pix A vencido é achado pela varredura depois que
    o Pix B já foi pago, e o pedido pago não pode voltar a `expired`.
  - `PaymentCancelled` → não muda nada. `cancelled` não entra no status de pagamento: o cancelamento é do pedido
    (`cancelled_at`, `fulfillment_status = cancelled`), e uma cobrança cancelada também acontece quando o cliente troca de
    forma de pagamento, com o pedido vivo. Uma cobrança cancelada ainda pode virar paga (ADR 1).
  - Pedido já cancelado que recebe `PaymentConfirmed` (Pix pago depois de expirar) continua adiado (ADR 2).
- `orders.fulfillment_status`: `pending`, `preparing`, `ready`, `shipped`, `delivered`, `cancelled`.
- `orders.delivery_method`: `delivery`, `pickup`.
- Timestamps de transição: `paid_at`, `shipped_at`, `delivered_at`, `cancelled_at`.
- `orders.number` gravado (ex. `VV-2026-000123`), não derivado do id.
- `orders.customer_id` **nullable**; pedido guarda snapshot do cliente (`customer_name`, `customer_email`,
  `customer_phone`). Visitante e WhatsApp não geram conta fake.
- Endereço de entrega é snapshot no pedido (`shipping_*`); `pickup` não tem endereço.
- `order_status_histories` gravada pela aplicação (não por trigger).
- `orders.seller_id`: FK users, **nullable, criado desde já** (decidido 2026-11-04). Preenchido no balcão quando
  houver quem informe; ranking e comissão ficam para quando o stakeholder pedir. Não vira regra obrigatória.

---

## 7. ADR 5 — Venda física é um pedido, não um ajuste de estoque

**Contexto.** O documento acadêmico original (UC04, Cenário 3) trata a venda presencial como o administrador
abrindo o produto e digitando o estoque novo ("de 20 para 15"). Isso apaga o motivo da saída e é a maior fonte de
divergência entre estoque físico e online, risco que o próprio documento classificou como alto.

**Decisão (Richard, 2026-11-03): "é registrar uma venda mesmo, não faz sentido baixa de estoque na mão".**
- Venda de balcão vira um `order` com `channel = pos`, itens, totais e pagamento como qualquer outro pedido.
- O ledger recebe `sale`, com `reference` apontando para o pedido. `adjustment` fica só para contagem, quebra e erro.
- `on_hand` nunca é editável diretamente no Filament. Existem duas ações: "registrar venda" (cria pedido) e
  "contagem / ajuste de estoque" (usuário informa o contado, sistema grava `adjustment` com a diferença e um motivo).
- `orders.channel`: `web`, `pos`, `whatsapp` (string + enum PHP). Decorre desta decisão.

**Consequências.** Relatórios de vendas por canal saem do mesmo lugar (`orders`), sem somar ajustes. O balcão
precisa de uma tela rápida de pedido no painel (busca por SKU/nome, quantidade, forma de pagamento, concluir).
Pedido `pos` nasce já `paid` e `delivered`, sem endereço, sem frete.

**Saldo negativo no balcão: permitido (Richard, 2026-11-03, "se não vamos atrapalhar as vendas").**
Cenário: o produto está na prateleira mas o sistema diz 0 (entrada do fornecedor não lançada, erro de contagem).
Pedido `pos` passa, `on_hand` fica negativo e o painel mostra alerta "estoque negativo, lance a entrada ou faça
contagem". Consequências: sem CHECK `on_hand >= 0` no banco; a regra "site não vende sem saldo" fica no serviço
de reserva (`available > 0`), nunca no banco; `stock_levels.on_hand < 0` é um sinal de divergência a tratar, não um bug.
Site e WhatsApp continuam bloqueando: o cliente remoto não vê a prateleira.

**Decidido 04/11:** `orders.seller_id` (quem vendeu) existe como coluna nullable; ranking e comissão ficam para quando o stakeholder pedir (ver ADR 4).

## 8. ADR 6 — Catálogo plano, atributos para filtro, busca por texto

**Contexto.** Os protótipos do TCC filtram a listagem por "Paleta de Cores" e "Tipo de produto" e têm um
"seletor de variações" na página do produto. O DER deles ignora isso (`produtos.estoque` é um número só).

**Decisão 1 (2026-11-03): catálogo plano, sem `product_variants`.** Cada cor é um produto com SKU e saldo
próprios ("por mais que seja um balão, não deixa de ser outro produto"). Ledger, reservas e `order_items` apontam
sempre para `products`. No Filament, ação "duplicar produto" para cadastrar cores em série.

**Decisão 2 (2026-11-03): atributos genéricos, opção completa.** Coluna `color` em `products` descartada como
gambiarra (amanhã vem tamanho, material, e cada um vira coluna nula para metade do catálogo). Tags tipadas
(`spatie/laravel-tags`) descartadas por serem texto livre. `ILIKE` descartado: é busca, não filtro, e não usa índice.

| tabela | colunas | restrições |
|---|---|---|
| `attributes` | id, name, slug | unique slug |
| `attribute_values` | id, attribute_id, value, slug | unique (attribute_id, slug) |
| `attribute_value_product` | attribute_value_id, product_id | unique (attribute_value_id, product_id), índice em product_id |

Dados de exemplo: Cor {Azul, Rosa, Dourado}, Tipo {Metalizado, Látex}; produtos `BAL-MET-9-AZ`, `BAL-MET-9-RS`,
`BAL-LTX-11-AZ`, `PRT-DESC-AZ`. O prato tem Cor e não tem Tipo: o atributo não se aplica, e a coluna solta não
expressa isso.

Regra de filtro: valores do mesmo atributo são OU, atributos diferentes são E.

```sql
-- Cor = Azul e Tipo = Metalizado
select p.* from products p
where exists (select 1 from attribute_value_product avp
              where avp.product_id = p.id and avp.attribute_value_id in (1))
  and exists (select 1 from attribute_value_product avp
              where avp.product_id = p.id and avp.attribute_value_id in (4));

-- lateral de filtros com contagem
select a.name, av.value, count(*)
from attribute_value_product avp
join attribute_values av on av.id = avp.attribute_value_id
join attributes a on a.id = av.attribute_id
join products p on p.id = avp.product_id and p.is_active
group by a.name, av.value order by 1, 2;
```

**Busca por texto é outra ferramenta.** Coluna gerada `products.search_vector` (`tsvector` em português de nome e
descrição, com `coalesce`, porque `to_tsvector(null)` anula o vetor inteiro e esconderia produto sem descrição) e índice
GIN sobre ela. No Eloquent, o scope `Product::search($termo)` usa `whereFullText('search_vector', ..., ['vector' => true,
'mode' => 'websearch'])` e também acha SKU e código de barras por igualdade. Painel (tabela e busca global) passa por
esse scope. Nunca `ILIKE`. Coluna gerada e CHECK de preço só existem no Postgres; por isso a CI roda os testes contra
Postgres (o SQLite local pula os testes que dependem deles). **Limitações conhecidas e em aberto: ver ADR 9.**

**Consequências.** Novo atributo é uma linha no painel, sem migration. Eloquent: `Product belongsToMany
AttributeValue`, `AttributeValue belongsTo Attribute`; filtro vira `whereHas` por atributo marcado. Filament: um
`Select` múltiplo por atributo no produto e um resource simples de atributos/valores. O "seletor de variações"
vira navegação entre produtos irmãos, se um dia for pedido.

---

## 9. ADR 7 — Identidades do cliente em modelo próprio

**Contexto.** A atendente precisa achar o cliente pelo telefone (RF013). Um cliente pode ter mais de um número,
pode trocar de número, e no futuro pode chegar por outras plataformas (Instagram, marketplace). Com `phone` e
`email` como colunas únicas em `customers`, trocar de número apaga o histórico de busca e um segundo número não
cabe. O erro do repo atual era criar conta com senha fake, não ter o registro do cliente.

**Decisão (Richard, 2026-11-04): modelo externo de identidade.**

| coluna | nota |
|---|---|
| id | |
| customer_id | FK customers |
| type | string + enum PHP: `phone`, `email`, `whatsapp`, `instagram`, ... |
| value | normalizado (telefone em E.164, email em minúsculas) |
| source | string + enum PHP: de onde veio (`web`, `pos`, `whatsapp`, `instagram`, `import`) |
| is_primary | bool, um por tipo por cliente (unique parcial) |
| verified_at | timestampTz nullable |
| retired_at | timestampTz nullable: número antigo não é apagado, é aposentado |
| created_at / updated_at | |

- Unique parcial `(type, value) WHERE retired_at IS NULL`: um número ativo pertence a um cliente só; um número
  aposentado pode ser reatribuído a outra pessoa no futuro sem conflito.
- **Troca de número:** aposenta a identidade antiga, insere a nova. Os pedidos continuam apontando para
  `customer_id`, então o histórico não se perde; o snapshot do pedido guarda o telefone usado na época.
- **Busca por telefone:** `identities → customer`, incluindo aposentadas (com indicação), para a atendente
  reconhecer "esse era o número antigo da Carla".
- `customers` fica com dados da pessoa: nome, cpf (nullable, unique parcial), `password` nullable, timestamps.
  Cliente de WhatsApp existe sem senha; ativa a conta depois pelo email ou telefone já cadastrado.
- Snapshot no pedido (`customer_name`, `customer_email`, `customer_phone`) continua, com `customer_id` preenchido
  sempre que o cliente for identificado.

**Escopo esclarecido (2026-11-08):** `customer_identities` é sobre **contatos e canais** (mais de um número de
WhatsApp, troca de número, outra plataforma no futuro), não sobre credencial. Login da loja continua padrão Laravel:
`customers.email` + `customers.password` (ambos nullable; cliente de WhatsApp existe sem login). Sem `UserProvider`
custom. Se um dia houver "login por WhatsApp", a identidade vira credencial como decisão separada.

---

## 10. Cruzamento com o documento de requisitos do TCC (2026-11-03)

Fonte: `~/Downloads/3_-_LabEngSW_AulaRemota_14_10.docx` (visão, requisitos, casos de uso, protótipos, classes,
DER, diagramas de sequência). Ele responde parte das perguntas abertas, erra em outras e adiciona itens.

### O que ele responde

| Pergunta | Resposta no documento | Leitura |
|---|---|---|
| Baixa de estoque quando? | No pagamento confirmado (UC02 passo 5, `confirmarPagamento`) | **Aceito.** A reserva cobre a janela entre pedido e Pix |
| Segundo local de estoque? | Não. Estoque único integrado físico + online (Feature 5, riscos) | **Aceito.** Confirma ledger simples sem `location_id` |
| Variantes? | Protótipos filtram por cor e têm seletor de variações; DER ignora | Resolvido com catálogo plano + atributos (ADR 6) |
| Venda física? | Admin digita o estoque novo (UC04, Cenário 3) | **Rejeitado.** Virou pedido `pos` (ADR 5) |
| Canal e vendedor? | Não existe, mas a dona pede "produtos mais vendidos, ticket médio" e ver "todos os pedidos (WhatsApp + site)" | Justifica `channel`. `seller_id` segue sem respaldo |

### Onde o documento está errado ou fraco

- **Pagamento 1:0..1** com unique em `pedido_id`. Quebra no primeiro Pix que expira e o cliente tenta no cartão. Mantido 1:N.
- **`cliente_id` e `endereco_entrega_id` obrigatórios** no pedido. Contradiz o próprio `tipo_entrega` com retirada;
  o UC03 "cadastrar o cliente na hora" é o que gerou as senhas fake no repo. Snapshot no pedido resolve.
- **CPF obrigatório e único** inviabiliza cliente de WhatsApp e visitante. Nullable com unique parcial (`WHERE cpf IS NOT NULL`).
- **Dinheiro em numeric, enums nativos, status único.** Já decidido diferente. "Pendente" = "aguardando pagamento"
  reforça separar `payment_status` de `fulfillment_status`.

### O que ele adiciona ao modelo

- **Cupom** (Tela 4) e **preço à vista no Pix** (Telas 2 e 3): confirmam `coupons` e `order_adjustments`. Desconto Pix é ajuste, não segundo preço.
- **`preco_promocional`** → `products.promo_price_cents` nullable. O snapshot na linha guarda o cobrado.
- **Código de rastreio e frete nomeado** ("Sedex Expresso", "Frete Vevey Grátis") → `orders.tracking_code`, `orders.shipping_method`.
- **Busca de cliente por telefone** (RF013) → índice em `customers.phone`. Motiva a decisão aberta de cliente sem senha.
- **Histórico de status com responsável** (RNF011) → `order_status_histories.user_id`. Já previsto.
- **Carrinho persistente** (RF003) sem tabela no DER. Se for entre dispositivos, precisa de `carts`.
- **Lista de desejos e avaliações** nos protótipos, em nenhum requisito. Decoração até alguém pedir (`wishlists`, `reviews`).
- **Papéis:** documento tem Atendente e Administrador; repo tem três. Alinhar.
- RNF007 (bloqueio após 5 falhas de login) → RateLimiter do Laravel, sem coluna.

### Pedido por WhatsApp

UC03 põe a atendente montando o pedido no painel e gerando link de pagamento. O stakeholder quer automatizar.
Leituras possíveis: carrinho por link que cai no checkout normal (`carts` com token e `created_by_user_id`),
bot na API oficial do WhatsApp, ou só notificações automáticas. **Adiado em 2026-11-03**, fica para o futuro.
O link de pagamento gerado pela atendente (RF007) entra junto com essa decisão (adiado em 2026-12-20).
Regra que fica: pedido nasce sempre pelo mesmo serviço, seja a origem o site, um link ou o balcão; canal é atributo.

---

## 11. Estado das decisões

| Tema | Estado |
|---|---|
| Triggers no banco | decidido: nenhum, tudo em aplicação |
| Enums no banco | decidido: nunca; string + enum PHP |
| Nomenclatura | decidido: convenção Laravel, inglês |
| Imagens | decidido: spatie/laravel-medialibrary |
| Snapshot vs versão de produto | decidido: snapshot na linha |
| Direção no ledger | decidido: qty com sinal, direction stored, balance_after |
| Dinheiro em centavos (ADR 1) | **decidido 04/11** |
| Ledger simples (ADR 2) | **decidido 04/11** |
| Canal de venda | decidido 03/11: `orders.channel` web, pos, whatsapp |
| Venda física | decidido 03/11: é pedido `pos`, nunca baixa na mão |
| Saldo negativo no balcão | decidido 03/11: sim, com alerta; site e WhatsApp não |
| Unique do ledger | **corrigido 09/11**: `(reference_type, reference_id, reason, product_id)` |
| Pix pago após expirar a reserva | **adiado 09/11**: baixar com alerta (pode negativar) ou tratamento manual |
| Saída de estoque | decidido 03/11: no pagamento confirmado |
| Variantes | decidido 03/11: catálogo plano, cada cor é um produto |
| Filtro por cor e tipo | decidido 03/11: atributos genéricos; busca por texto com GIN |
| Segundo local de estoque | decidido 03/11: não, estoque único |
| Pedido por WhatsApp | adiado 03/11 |
| `seller_id` | decidido 04/11: coluna nullable desde já; uso em ranking/comissão fica para o stakeholder |
| Cliente sem senha / identidades | decidido 04/11: `customer_identities` (ADR 7), `password` nulo permitido |
| Arquitetura | decidido 04/11: monólito modular; divisão em módulos decidida 09/11 (ADR 8) |
| Autorização | decidido 04/11: RBAC; detalhado 09/11 no ADR 8 (módulo `permissions`, papéis SuperAdmin/Admin/Attendant/Logistics) |
| Chave primária | **decidido 09/11**: UUID em todos os models (`HasUuids`, v7), FKs `foreignUuid`, morphs `uuidMorphs`; migration de `users` já alterada |
| Provedor Pix | **pendente 09/11**: ainda não escolhido; só bloqueia o `integration-‹pix›` |
| Status de pagamento do pedido | **decidido 30/12**: ganha `partially_refunded`, sem `cancelled`; `failed`/`expired` só sem outra cobrança paga ou aberta (ADR 4) |
| Pagamentos (detalhes) | **decidido 20/12**: GET no provedor é a verdade em toda transição; `cancelled`; estorno em `payment_refunds`; provider como enum PHP (ADR 1) |
| Fronteira com o provedor | **decidido 30/12**: banco primeiro, depois o provedor; nada muda de status sem resposta do provedor ("não encontrado" não é resposta); reenvio só a provedor idempotente; criar cobrança não move dinheiro; cobrança aberta reaproveitada (ADR 1) |
| Outbox de eventos de domínio | **decidido 30/12**: tabela de mensagens + relay no `shared`, ADR e branch próprios, antes do listener do orders (ADR 1) |
| Link de pagamento (RF007) | **adiado 20/12**: entra com a venda direta pelo WhatsApp |
| Frete | **decidido 09/11**: sem cálculo de frete por enquanto; sem `integration-‹frete›` nem contrato `ShippingQuoter` |
| Sufixo de DTO | **decidido 09/11**: `Data` (ADR 8) |
| Login da loja | **decidido 2026-11-08**: padrão Laravel em `customers.email`/`password`; identidades são só contatos |
| Hospedagem do Postgres | **decidido 15/11**: não será Supabase; provedor a definir |
| Qualidade da busca por texto | **em aberto 15/11**: limitações do full text em português (ADR 9, issue #5) |

---

## 12. Esboço do schema alvo (nomes)

```
users (+ tabelas do módulo RBAC), customers, customer_identities, customer_addresses
categories, products, category_product
attributes, attribute_values, attribute_value_product
stock_movements, stock_reservations, stock_levels
orders, order_items, order_adjustments, order_status_histories (carts? wishlists? reviews? só se pedidos)
payments, payment_events, payment_refunds
coupons
media (spatie)
```

## 13. Pacotes previstos

- `brick/money` (cast de dinheiro)
- `spatie/laravel-medialibrary` (imagens)
- Filament (painel staff), scheduler do Laravel (expiração de reservas)
- Postgres com `timestampTz` e colunas geradas via `->storedAs(...)`

---

## 14. ADR 8 — Divisão em módulos (decidido 2026-11-09)

internachi/modular em `app-modules/`, namespace `Vevey\{Studly}`, diretório em kebab-case, nomes em inglês.
Opções avaliadas: A (fina, 7 módulos de domínio), B (por fluxo, 5) e C (enxuta, 3). **Escolhida B, por enquanto.**

### Módulos de domínio

| Módulo | Tabelas | Responsabilidade | Depende de |
|---|---|---|---|
| `catalog` | categories, products, category_product, attributes, attribute_values, attribute_value_product, media | Produto/SKU, preço e preço promocional, atributos para filtro, busca fullText | — |
| `inventory` | stock_movements, stock_reservations, stock_levels | Reservar, liberar, baixar, ajustar, entrada, inventário, expirar reservas | — (só FK para `products`; trabalha com `product_id`) |
| `customers` | customers, customer_identities, customer_addresses | Model `Customer` autenticável (guard `customers`), contatos, endereços | — |
| `orders` | orders, order_items, order_adjustments, order_status_histories, coupons | Serviço único de criação de pedido (web, pos, whatsapp), status, snapshots, cupom, desconto Pix, frete e rastreio (frete sem cálculo por enquanto, ver abaixo) | catalog, inventory, customers, payments |
| `payments` | payments, payment_events, payment_refunds | Cobrança 1:N, Pix com expiração, pagamento manual no balcão, webhook idempotente, estorno; contrato `PaymentGateway` | — (FK `order_id`; avisa por evento `PaymentConfirmed`) |
| `permissions` | rbac_roles, rbac_permissions, rbac_model_has_roles, rbac_model_has_permissions, rbac_role_has_permissions | RBAC sobre spatie/laravel-permission (ver abaixo) | `User` em `app/` |

### Módulos de interface

| Módulo | O que é |
|---|---|
| `panel-admin` | Filament em `/admin` para o staff. O **PDV** (venda no balcão, pedido `pos`) é uma página Filament aqui, sem módulo próprio. |
| `panel-site` | Frontend público em Blade + Livewire + Tailwind: vitrine, busca, carrinho, checkout **e área do cliente** (`/conta`). Não é painel Filament; o nome segue o padrão `panel-*` de interface. |

### Regras

1. **Resources, páginas e widgets do Filament ficam nos `panel-*`**, nunca no módulo de domínio.
2. **Código compartilhado fica em `app/`** por enquanto: model `User` (staff), cast Money, helpers. Só vira módulo se crescer.
3. **Integrações por adapter**: cada provedor é um módulo `integration-*`; a interface (contrato) fica no módulo de domínio e o
   bind acontece no ServiceProvider da integração. Candidatas: `integration-‹pix›` (`PaymentGateway`, provedor ainda não
   escolhido) e `integration-whatsapp` (adiado). Frete sem integração por enquanto. Mais de um provedor ao mesmo tempo: decidir quando
   acontecer (um Manager do Laravel com `extend()` é uma opção).
4. **Comunicação entre módulos**: ver a seção abaixo.

### Comunicação entre módulos (decidido 2026-11-09)

**Banco é relacional, código tem direção.** FK entre tabelas de módulos diferentes é normal (`foreignIdFor`/`foreignUuid`,
`payments.order_id`, `stock_reservations.order_id`). Só `stock_movements` usa morph, porque referencia pedido, compra ou ajuste.
Cuidado único: a migration da tabela referenciada precisa ter timestamp anterior.

**Camadas do código PHP** (um módulo só importa os de baixo):

```
panel-admin, panel-site                       ← usam qualquer módulo, inclusive models
orders                                        ← orquestra a venda (checkout e PDV)
integration-‹pix›   → payments
catalog, customers, inventory, payments       ← base, não importam outro módulo de domínio
permissions, app/                             ← usados por todos
```

**Regras:**
1. **Descer = action + DTO.** O módulo de cima chama a action do de baixo passando um DTO e recebe um DTO. Usar quando o
   chamador precisa da resposta ou da falha na hora: reservar estoque, criar cobrança (devolve o QR Code), ler produto para
   o snapshot.
2. **Subir = evento de domínio.** O módulo de baixo anuncia um fato no passado; o de cima tem o listener. Usar quando o
   emissor não precisa saber quem reage: `PaymentConfirmed`, `PaymentExpired`, `StockBelowReorderPoint`.
3. **Um sentido por par de módulos.** Escutar um evento também é depender (o listener importa a classe do evento). Então
   eventos sempre sobem e chamadas sempre descem. Ex.: payments dispara `PaymentConfirmed`; orders escuta, marca pago e ele
   mesmo chama `FulfillReservation` no inventory.
4. **Nenhum model atravessa a fronteira entre domínios.** DTOs e eventos levam IDs, valores, enums e outros DTOs. Relações
   Eloquent entre módulos não são declaradas no domínio.
5. **Painéis são a exceção.** O Filament precisa de Eloquent: `panel-admin` e `panel-site` usam models de qualquer módulo e,
   se precisarem de relação entre módulos para exibir (pedido → pagamentos), registram com `resolveRelationUsing` no próprio
   ServiceProvider. Painéis também podem escutar eventos (ex.: notificar admin em `StockBelowReorderPoint`).
6. **Integração**: contrato no domínio, bind no `integration-*` (regra 3 da seção anterior).
7. **Garantia**: teste `tests/Arch/ModuleDependenciesTest.php` com Pest `arch()` e o mapa de camadas; roda no `make check` e na CI.

### Padrão de DTO

- Pasta `src/DTOs/`, namespace `Vevey\{Modulo}\DTOs`.
- **Sufixo `Data` sempre** (nunca `Dto`, `DTO` ou sem sufixo).
  Entrada de action: `{Verbo}{Coisa}Data` (`ReserveStockData`, `PlaceOrderData`, `CreateChargeData`).
  Saída/leitura: `{Coisa}Data` (`ProductData`, `ChargeData`). Item de lista: `{Coisa}ItemData`.
- `final readonly class` com promoção no construtor; criar com argumentos nomeados.
- Só escalares, enums, `Money`, `CarbonImmutable` e outros `Data`. Listas tipadas no PHPDoc (`list<StockItemData>`).
  Nunca model Eloquent, `Request` ou `Collection` de models.
- Sem regra de negócio nem acesso a banco. Pode ter construtor estático `fromModel()` **só** para model do próprio módulo
  (`ProductData::fromModel(Product $product)` no catalog).
- O DTO mora no módulo que oferece a action (quem é chamado); quem chama importa para baixo.

### Padrão de evento de domínio

- Pasta `src/Events/`, nome é fato no passado sem sufixo (`PaymentConfirmed`, `OrderCancelled`).
- `final readonly class`, `Dispatchable`, implementa `ShouldDispatchAfterCommit` (some se a transação der rollback).
- Carrega IDs e valores (ou um `Data`), nunca model, para poder ir para fila.
- Listener em `src/Listeners/` do módulo que reage, nomeado pela ação (`MarkOrderAsPaid`), registrado por discovery.

### RBAC (módulo `permissions`)

- Base `spatie/laravel-permission` (nova dependência). `Role` e `Permission` estendem os do Spatie; permissão tem `resource`,
  `resource_group` e `action`.
- **Papéis** (enum `Roles`, com HasLabel/HasColor): `SuperAdmin` (time de desenvolvimento), `Admin` (dona), `Attendant`
  (balcão/PDV e pedidos), `Logistics` (separação e entrega).
- **Permissões** geradas a partir do `Relation::morphMap()`: cada model ganha `{ação}_{alias}` para as ações do
  `PermissionsEnum` (view, view_any, create, update, delete, restore, force_delete). `resource_group` = nome do módulo.
  Consequência: **todo model entra no morph map** (`Relation::enforceMorphMap()`).
- Cada módulo declara `config/rbac.php` (papel → model → ações); `php artisan sync:permissions` sincroniza tudo e dá todas as
  permissões ao SuperAdmin, atribuindo o papel ao usuário **`admin@vevey.com`**.
- Guard `web`, só staff (`User`). Cliente (guard `customers`) não usa RBAC: autorização por policy de dono.
- `RoleResource` fica no `panel-admin`.
- **Estornar pagamento** (decidido 20/12): reaproveita o CRUD, sem estender o enum. `create_payment_refunds` = estornar,
  só Admin; pagamentos e estornos só são escritos pelas Actions do `payments` (ADR 1).
- Tabelas com prefixo `rbac_` e ids em UUID (roles, permissions e `model_id`), coerente com a decisão de UUID.

### Carrinho

**Decidido 09/11, por enquanto:** só componente Livewire no `panel-site`, em sessão, sem tabela `carts`. O pedido nasce pelo
serviço de `orders` no checkout. Se vier carrinho entre dispositivos (RF003) ou pedido por link de WhatsApp, a tabela `carts`
entra em `orders`.

### Adiado

- Ações que não são CRUD (registrar venda no PDV, ajustar estoque, cancelar/estornar pedido, ver relatórios): estender o
  `PermissionsEnum` ou criar permissões avulsas. Decidir ao implementar.

---

## 15. ADR 9 — Busca por texto: limitações do full text (em aberto, 2026-11-15)

**Estado.** Em aberto, para discutir no futuro. Discussão na issue #5. Até lá vale a ADR 6 como está implementada.

**Contexto.** A ADR 6 adotou full text do Postgres: coluna gerada `products.search_vector` (`tsvector` em português de
nome com peso A e descrição com peso B) com índice GIN e o scope `Product::search()`, usado pela tabela e pela busca
global do painel. Testando com 5 mil produtos de exemplo, o radicalizador de português (snowball) mostrou falhas em
buscas comuns numa loja de festas:

| Busca | Esperado | Resultado | Causa |
|---|---|---|---|
| `balões dourados` | "Balão dourado" | nada | `balão` → `balã`, `balões` → `balõ` |
| `festa infantil` | "festas infantis" | nada | `infantil` → `infantil`, `infantis` → `infant` |
| `balao` | "Balão" | nada | `to_tsvector` não remove acento |
| `metal` | "metalizado" | nada | não casa pedaço de palavra |
| `brigaderio` | "Brigadeiro" | nada | não tolera erro de digitação |

Funciona: plural regular (`bolos` → "Bolo"), gênero (`dourada` → "dourado"), termo só na descrição, palavras em
qualquer ordem, operadores do `websearch` (`bolo -decorado`).

Desempenho não é o problema. Medição local com 200 mil produtos (Postgres 18): termo raro no full text usou o índice
GIN (11 ms contra 72 ms do `ILIKE`); termo comum, que casa 20% da tabela, faz leitura sequencial nos dois (28 ms contra
63 ms), e o planejador está certo em preferir isso. Com o volume real da loja os dois ficam abaixo de 1 ms.

**Opções.**
1. **Full text + `unaccent` + `pg_trgm`.** Trigramas resolvem plural irregular, acento, pedaço de palavra e erro de
   digitação, com índice GIN e ordenação por semelhança; full text continua dando a relevância. Exige rever o "nunca
   `ILIKE`" da ADR 6, porque com `pg_trgm` o `ILIKE` passa a usar índice. `unaccent` dentro de coluna gerada precisa
   de função wrapper `immutable`.
2. **Dicionário pt_BR (hunspell/ispell) no Postgres.** Radicaliza melhor; exige arquivos no servidor e não resolve
   erro de digitação nem pedaço de palavra.
3. **Motor de busca externo** (Meilisearch ou Typesense via Laravel Scout). Melhor tolerância e relevância; mais um
   serviço para operar e manter sincronizado.
4. **Manter como está** até a busca da loja (`panel-site`) existir.

**Perguntas para a decisão.** A busca da loja e a do painel precisam ser iguais? O painel já resolve bem com SKU,
código de barras e palavra inteira; a loja é onde cliente digita "balao" e "baloes". A decisão depende também do
provedor do Postgres (decisão 10 da seção 2), que precisa oferecer as extensões escolhidas.

**Consequências enquanto em aberto.** Nada muda no código. Quem buscar no painel precisa usar a palavra inteira e com
acento. A troca, quando vier, fica contida no scope `Product::search()` e na migration de `products`; o painel não
muda porque já passa pelo scope.

