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
- **Estorno total encerra o pedido** (decidido e implementado em 2026-12-31): um pedido estornado por inteiro não aceita novo
  pagamento, online ou no balcão; quem quiser comprar de novo faz outro pedido. O `OrderPaymentLock` recusa todo
  pedido que já teve uma cobrança paga, mesmo devolvida.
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
- **Pagou uma, cancela as outras do mesmo pedido** (issue #15, decidido e implementado em 2027-01-01): a cada
  `PaymentConfirmed`, `CancelOtherCharges` chama `CancelCharge` para as cobranças ainda abertas daquele pedido. Se duas forem
  pagas quase juntas, nada é estornado sozinho: o Admin é avisado no sininho e no pedido, e estorna uma.
- **Recusada, expirada ou cancelada que a consulta diz paga**: grava `paid` e anuncia `PaymentConfirmed`. O dinheiro entrou
  (cartão recusado tentado de novo na mesma cobrança, Pix pago no último segundo). O que acontece com o estoque está
  na ADR 2, "Pagamento confirmado depois da reserva".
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
- **Outbox para os eventos de domínio** (decidido 2026-12-30, detalhado na ADR 10, antes do listener
  do orders): disparado depois do commit no mesmo processo, o evento se perderia se o processo caísse entre o commit e
  o listener. O outbox grava cada evento numa tabela de mensagens na mesma transação da mudança, e um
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
  `(reference_type, reference_id, reason, product_id)` (com `product_id` desde 09/11, ver abaixo), relatórios
  (`GROUP BY` no ledger).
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
| reference_type / reference_id | string / uuid (sem índice próprio: a unique abaixo cobre a busca) | polimórfico: `orders` (venda, devolução) ou `stock_operations` (entrada, contagem); ver abaixo |
| balance_after | integer | saldo do produto após o movimento, gravado sob lock |
| user_id | FK users nullable | quem fez |
| note | text nullable | |
| created_at | timestampTz | |

CHECKs no Postgres (atualizado 20/12): `qty <> 0` e **sinal coerente com o motivo** (`stock_movements_reason_sign_check`):
`purchase` e `return` só positivos, `sale` só negativo, `adjustment` qualquer sinal diferente de zero.
O model recusa update e delete (append-only também na aplicação, não só por convenção).

Unique: `(reference_type, reference_id, reason, product_id)` como guarda de idempotência (webhook repetido não baixa duas vezes).
Corrigido em 09/11: sem `product_id` na chave, um pedido com mais de um produto não conseguiria gravar a segunda linha `sale`.
Consequência (registrada em 20/12): **cada pedido dá baixa de cada produto uma vez, com a quantidade final**. Uma segunda
baixa do mesmo produto no mesmo pedido é tratada como repetição e ignorada, sem erro. Premissa: a Vevey não entrega pedido
em partes. Se passar a entregar, a referência da venda deixa de ser o pedido e passa a ser a entrega (como a issue #8
propõe para devoluções).

Referência conferida antes de gravar (decidido 20/12): quando a referência vem de outro módulo (devolução, venda no
balcão), o inventory confere que o `reference_type` está no morph map e que o registro existe, e recusa com
`InvalidArgumentException` antes de gravar. Uma referência errada não poderia ser corrigida depois (o ledger é
append-only) e derrubaria a tela de movimentações do painel, que carrega a origem de todas as linhas da página. A conferência é pelo morph map,
sem importar o módulo de origem. Um teste garante que o alias `'orders'` que o inventory grava é o do morph map do orders.
Um id que não é UUID também é recusado com `InvalidArgumentException`. Ids de produto e de referência são comparados em
minúsculas, como o Postgres imprime UUIDs.

Discussão sobre `direction`:
- Pergunta: não é mais legível ter `qty_in`/`qty_out` em vez de qty negativa? Resposta: duas colunas criam
  estado inválido (as duas preenchidas, as duas zero) e obrigam `COALESCE` em todo SUM.
- Decisão: `qty` signed + `direction` como coluna gerada **stored** (não virtual) para legibilidade em consultas
  e no Filament. Redundância controlada: o banco calcula, a aplicação só lê.
- Risco de coluna stored: não dá para `ALTER` a expressão, só drop + recreate; não aceita default nem ser
  escrita. Para esta coluna isso é irrelevante, então mantém. Se um dia mudar, migration de drop/recreate.
- Sem enum nativo: `direction` e `reason` são `string`.

**`stock_operations`** (cabeçalho de entrada e contagem, decidido 20/12; append-only)

| coluna | nota |
|---|---|
| id | uuid, gerado quando o formulário do painel abre: clicar duas vezes em enviar grava uma vez só |
| type | `receipt` (entrada: nota de fornecedor ou produção da cozinha) ou `count` (contagem) |
| document | nullable; número da nota |
| user_id | FK users nullable |
| note | nullable |
| created_at | timestampTz |

- Os movimentos de entrada (`purchase`) e de contagem (`adjustment`) referenciam a operação (`reference_type = 'stock_operations'`).
  Sem ela não haveria o que pôr em `reference_id`, e a unique do ledger não protegeria contra o duplo envio.
- Uma contagem sem nenhuma diferença deixa só a linha da operação (registro de que a contagem aconteceu).
- Contagem: a pessoa informa o **valor contado**, nunca a diferença; o sistema calcula a diferença sob o lock e grava o ajuste.
- O id da operação volta do formulário: um id que não é UUID vira erro de validação, e o id de uma operação de outro tipo
  (entrada reaproveitada numa contagem) é recusado em vez de passar como repetição (atualizado 30/12).
- Produção da cozinha entra como `receipt`/`purchase`; não há motivo novo no ledger.

**`stock_reservations`**

| coluna | nota |
|---|---|
| order_id | FK orders (índice próprio) |
| product_id, qty | FK products; CHECK `qty > 0` |
| status | `active`, `fulfilled`, `released` (string + enum PHP) |
| expires_at | timestampTz |
| resolved_at | timestampTz nullable (atualizado 20/12): quando virou `fulfilled` ou `released`; CHECK `(status = 'active') = (resolved_at is null)` |
| created_at / updated_at | |

- Índice único parcial `(order_id, product_id) where status = 'active'`: uma reserva ativa por pedido e produto.
- Reservar de novo o mesmo carrinho é repetição (não muda nada); um carrinho diferente é recusado (`OrderAlreadyReserved`):
  o orders libera a reserva antiga e reserva de novo. A comparação usa as reservas `active` e `fulfilled` do pedido
  (atualizado 30/12): depois do pagamento, uma nova tentativa de reservar não segura o estoque de novo. Antes de comparar,
  as reservas vencidas do pedido são liberadas, então um produto que saiu do carrinho não bloqueia o carrinho novo.
- **Lock por pedido** (atualizado 30/12): o lock de `stock_levels` é por produto e não serializa duas chamadas do mesmo
  pedido com produtos diferentes (carrinhos {A} e {B} ao mesmo tempo reservariam os dois). Reservar, concretizar,
  liberar e vender no balcão pegam antes um advisory lock do Postgres pelo `order_id` (`pg_advisory_xact_lock`, solto
  no fim da transação), sempre antes dos produtos. Não toca na tabela `orders`. Entrada e contagem fazem o mesmo pelo
  id da operação.
- `expires_at` é convertido para o fuso do app antes de gravar: o Laravel grava a data sem o offset, e uma expiração
  montada em UTC seguraria o estoque por 3h30 em vez de 30 min.

- Criada no checkout, antes do pagamento. Não toca no ledger.
- Pagamento confirmado → `fulfilled` + movimento `sale` no ledger (decidido 03/11: saída no pagamento confirmado).
- Pedido que reservou e é pago **no balcão** (decidido 20/12): a venda de balcão (`SellWithoutReservation`) fecha as
  reservas do pedido na mesma transação: `fulfilled` para o que foi vendido, `released` para o que o cliente não levou.
  Grava a quantidade final numa linha só, inclusive quando o cliente leva mais ou menos do que reservou. Assim o estoque
  não conta a mesma unidade como vendida e reservada, qualquer que seja a Action que o orders chamar.
- Cancelamento / expiração → `released`. Nada no ledger.
- **Devolução** (atualizado 20/12): o inventory não define o que é uma devolução; quem chama manda a referência. Até o orders
  decidir como registra devoluções, vale uma devolução por produto por pedido (a mesma unique do ledger). Devolução parcial
  em mais de uma vez está na issue #8.
- **Pagamento confirmado depois da reserva** (adiado em 09/11, decidido e implementado em 2026-12-31). Um Pix vencido não
  pode mais ser pago, mas um pago no prazo pode ser confirmado depois dele:
  - **A reserva vence 10 minutos depois do Pix** (Pix de 30 minutos, reserva de 40). A folga cobre o atraso normal da
    confirmação.
  - **Se mesmo assim a reserva já venceu**, o pedido fica `paid`, **sem baixa automática**, e o Admin recebe um alerta para
    decidir entre entregar e estornar. O listener trata o caso (`ReservationExpired`) e termina sem erro, senão o relay
    repetiria a mensagem para sempre. Vale também para o cartão, cuja cobrança não vence.
  - **`orders.stock_taken_at`** diz quando o estoque do pedido saiu. Pago com ele vazio é um pedido à espera dessa decisão:
    ninguém o separa até o Admin entregar mesmo assim (`TakeStockOfPaidOrder`, que pode deixar o saldo negativo, como no
    balcão) ou estornar. Decide quem pode estornar (`create_payment_refunds`).
  - Desde 2027-01-01 o pedido com Pix é cancelado quando a reserva vence (ADR 4). Pago depois disso, só resta estornar; a
    escolha de entregar vale para o pedido com cartão e para a confirmação que chega antes do cancelamento.
- **Expiração lazy**: `reserved` conta só `active AND expires_at > now()`. Job no scheduler marca `released`
  periodicamente para limpar, mas a correção não depende do job rodar. **Garantido em 20/12** calculando o reservado na
  leitura (ver "Disponível calculado na leitura" abaixo): uma reserva para de contar no instante em que vence, com ou sem job.

**`stock_levels`** (cache de saldo, uma linha por produto)

| coluna | nota |
|---|---|
| product_id | PK/unique |
| on_hand | saldo físico = SUM(stock_movements.qty) |
| reorder_point | estoque mínimo para alerta (o que Richard chamava de "SKU" no início) |

- Atualizada **na mesma transação** que insere no ledger, com `lockForUpdate`.
- Para evitar deadlock em pedidos com vários itens: travar as linhas **ordenadas por `product_id`**.
- A linha também é o lock de toda mudança de estoque do produto, inclusive reserva, que não toca em `on_hand`.
- `on_hand` pode ser recomputado do ledger a qualquer momento com `stock:rebuild` (decidido 20/12: só comando manual,
  sem botão no painel). Mostra a divergência e pede confirmação (`--force` sem terminal), aceita `--dry-run` e
  `--product=`; corrige só `stock_levels`, nunca grava movimento nem reescreve `balance_after` antigo.
- Reconciliação diária (job no scheduler): compara `on_hand` com o ledger e **só avisa** (log de warning e evento
  `StockLevelDiverged`); nunca corrige sozinha.
- Alertas: `StockBelowReorderPoint` quando o saldo cruza o ponto de reposição (também quando o ponto é definido acima do
  saldo atual) e `StockWentNegative` quando uma venda no balcão cruza o zero. Os dois disparam uma vez por cruzamento.
- Quem é avisado (provisório, 30/12, até a issue #9 decidir): o `panel-admin` escuta os três eventos (incluindo
  `StockLevelDiverged`) e manda notificação no sininho do painel para Admin e Logistics, com link para as movimentações
  do produto. As notificações vão para a fila: em produção precisa de um worker rodando.
- `reserved` e `available` **não são colunas** (decidido 20/12, abaixo).

#### Disponível calculado na leitura (decidido 2026-12-20)

Problema: "reserva vencida" depende do relógio. Às 14:30, quando uma reserva vence, nada acontece no banco, então uma
coluna `reserved` gravada só fica certa se alguém a reescrever nessa hora. Na primeira versão quem fazia isso era o job
do scheduler. Com o scheduler parado, painel e vitrine passariam a mostrar estoque preso indefinidamente, e o site
recusaria vendas que tinham estoque, sem nenhum aviso (o próprio job de reconciliação também roda pelo scheduler).

Decisão:

- `reserved = SUM(qty) das reservas active com expires_at > agora`, `available = on_hand - reserved`, calculados **na
  hora da leitura**, numa única instrução SQL (on_hand e reservas lidos no mesmo instante).
- **Um lugar só**: `Vevey\Inventory\Support\StockAvailability`. `forProducts([...])` devolve um
  `StockAvailabilityData` por produto (onHand, reserved, available); `withAvailable($query)` acrescenta as colunas a
  uma consulta de saldos, para listas que paginam, ordenam ou filtram (painel). Painel, vitrine, orders e as próprias
  Actions do inventory (o `ReserveStock` checa o saldo por ela, sob o lock) usam esse método; ninguém escreve a conta de novo.
- A definição de "reserva que segura estoque" é o scope `holding($at)` de `StockReservation`; só o `StockAvailability` o usa.
- "Agora" é o relógio da aplicação (o mesmo que grava `expires_at`), passado como parâmetro, nunca o `now()` do banco.
- O job de expiração vira **só limpeza**: marca `released` as reservas vencidas. Se parar, o status de linhas antigas
  fica atrasado, mas nenhuma conta muda. O `ReserveStock` continua marcando como `released` as vencidas dos produtos que
  trava, porque o índice único parcial permite uma reserva `active` por pedido e produto.
- Reconciliação e `stock:rebuild` cuidam só de `on_hand` (o único valor guardado).

Garantia (testes que falham se alguém duplicar a consulta):

- `StockReservation` só pode ser usado dentro de `Vevey\Inventory` (arch): painéis e outros módulos não leem reservas.
- Comparação com `expires_at` só existe no model `StockReservation`; `->holding(` e a soma de reservas só existem em
  `StockAvailability` (varredura do código de `app/` e `app-modules/*/src`).
- Teste de consistência: com uma reserva vencida e o job parado, painel, recusa de reserva (`InsufficientStock`) e
  `StockAvailability` dão o mesmo número.

Custos aceitos: filtrar ou ordenar a vitrine por disponibilidade soma as reservas de cada produto na consulta (irrelevante
no porte atual; se crescer muito, view materializada); quem olha a tabela de reservas direto precisa tratar
"active e vencida" como vencida.

### 4.4 Reservations vs Redis

Pergunta: a reserva serve como garantia em vez de um Redis? Sim. A garantia é a transação + lock de linha no
Postgres. Redis fica para cache, filas, rate limit e sessão. Nunca para correção de estoque: um Redis que cai
ou reinicia perde reservas, e aí vende sem lastro.

### 4.5 Simulação (2 dias) registrada no artefato

- Compra de 20 brigadeiros → `purchase +20`, balance_after 20.
- Pedido web A (3 un.) → reserva active (Pix vence em 30 min, reserva em 40). Pago → `sale -3`, balance_after 17, reserva fulfilled.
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
  dinheiro do pedido, que pode ter várias cobranças; o histórico de cada uma fica no `payments`.
- **O status de pagamento é calculado, não traduzido do evento** (decidido 2026-12-31, substitui a tradução evento a evento de
  30/12; implementado em 2026-12-31 no `SyncOrderPayment`). O evento só
  avisa que algo mudou: pode repetir e chegar fora de ordem (ADR 10). Todos os listeners chamam a mesma action do orders,
  que trava o pedido, pede ao `payments` a situação atual das cobranças (`FindOrderCharges`) e aplica a primeira
  linha que servir:

  | Cobranças do pedido | `payment_status` |
  |---|---|
  | alguma `paid` | `paid` |
  | alguma `partially_refunded` | `partially_refunded` |
  | alguma `refunded` | `refunded` |
  | alguma `pending` | `pending` |
  | só `failed`, `expired` ou `cancelled` | `failed` ou `expired`, conforme a mais recente que não foi cancelada; só canceladas: `pending` |

  - Por que não uma máquina de estado aqui: ela só vê o evento. Num pedido pago em dobro (issue #15), estornar uma das
    cobranças o marcaria `refunded`, com o dinheiro da outra na loja. Cada cobrança já tem a sua máquina de estado
    (`PaymentStatus::canMoveTo()`).
  - `cancelled` não entra no status de pagamento: o cancelamento é do pedido (`cancelled_at`,
    `fulfillment_status = cancelled`), e uma cobrança também é cancelada quando o cliente troca de forma de pagamento. Uma
    cobrança cancelada ainda pode virar paga (ADR 1).
  - A baixa do estoque acontece uma vez por pedido, na primeira vez que ele fica pago (`paid_at` vazio).
  - Implementado em `SyncOrderPayment` (2026-12-31). Cobrança recusada ou vencida não solta a reserva, que acaba sozinha.
  - Estorno total encerra o pedido: não aceita novo pagamento (ADR 1).
  - Limite: com pagamento dividido (adiado, issue #13), "pago" e "estornado por inteiro" passam a ser a soma das cobranças.
  - Pedido já cancelado que recebe um pagamento: o que fazer continua em aberto (issue #13). Por ora ele segue cancelado, não
    baixa estoque, e o Admin é avisado para estornar; nada é estornado sozinho.
- `orders.fulfillment_status`: `pending`, `preparing`, `ready`, `shipped`, `delivered`, `cancelled`. **É uma máquina de estado**
  (decidido e implementado em 2026-12-31): `FulfillmentStatus::next()` diz o próximo passo, e só `MoveOrderFulfillment` muda o
  status. O caminho é `pending → preparing → ready → shipped → delivered`, com retirada indo de `ready` para `delivered`, um
  passo por vez e sem volta. Só anda o pedido pago e com o estoque baixado; o que já foi enviado pode ser marcado como
  entregue mesmo se estornado no caminho. Permissão: `update_orders` (Admin, Atendente e Logística). Cancelar não é um
  desses passos: quem da equipe cancela, e de quais estados, fica para a issue #12.
- **O cliente cancela o próprio pedido enquanto não pagou** (implementado em 2027-01-01): `CancelOrderForBuyer` pede o
  cancelamento das cobranças ao provedor antes de cancelar; se ele disser pago, recusa com `CancellationRefused`. Sem
  resposta, cancela mesmo assim, como no Pix vencido. Solta a reserva e grava o histórico. Pedido pago não é cancelado pela
  loja online: é estorno, que só o Admin faz (ADR 1).
- **Pix vencido cancela o pedido** (decidido e implementado em 2027-01-01): `orders:cancel-unpaid`, a cada minuto, cancela o
  pedido não pago 10 minutos depois de o Pix vencer (40 da criação), a folga para o aviso atrasado do provedor. Antes de
  cancelar, `CancelUnpaidOrder` consulta o provedor uma última vez; se ele disser pago, não cancela. Sem resposta, cancela
  mesmo assim. Solta a reserva e grava o histórico. Para comprar de novo, o cliente faz outro pedido. Não vale para cartão,
  cuja cobrança não vence. **Pedido sem cobrança nenhuma** (o provedor falhou, ou não há provedor) é cancelado no mesmo prazo.
  Nunca vale para o balcão.
- `orders.delivery_method`: `delivery`, `pickup`.
- Timestamps de transição: `paid_at`, `shipped_at`, `delivered_at`, `cancelled_at`.
- `orders.number` gravado (ex. `VV-2026-000123`), não derivado do id. Sequência por ano, na tabela `order_number_counters`:
  a linha do ano fica travada até o commit do pedido, então não repete nem deixa buraco.
- **Criação do pedido** (`PlaceOrder`, implementada em 2026-12-31): a única porta de entrada, para todos os canais.
  - Site e WhatsApp: pedido, itens, histórico e reserva numa transação só; a cobrança abre depois do commit (ADR 1). O
    cliente tem 30 minutos para pagar, contados da criação, e a reserva dura 40 (ADR 2).
  - Balcão: nasce `paid` e `delivered`, com a baixa do estoque e o pagamento na mesma transação (ADR 5).
  - **O id do pedido vem de quem chama**, gerado ao abrir a tela. Reenviar os mesmos dados devolve o mesmo pedido e a mesma
    cobrança, e cria a cobrança se ela faltou na primeira vez; reenviar com qualquer dado diferente é recusado (`OrderAlreadyPlaced`), e a tela começa outro pedido.
  - O preço é o do catálogo na hora de gravar. O frete é informado por quem chama. O desconto é zero até cupom e
    desconto no Pix serem decididos.
  - **Preço mudou entre o carrinho e a confirmação** (decidido e implementado em 2027-01-01): o site manda o total que o
    cliente viu (`expectedTotal`). Se não for o atual, para mais ou para menos, o pedido é recusado (`PriceChanged`, com o
    novo total) e o cliente confirma de novo. No balcão vale o preço atual.
- `orders.customer_id` **nullable**; pedido guarda snapshot do cliente (`customer_name`, `customer_email`,
  `customer_phone`). Balcão e WhatsApp podem vender sem cliente e não geram conta fake.
- **No site só compra quem entrou na conta** (decidido e implementado em 2027-01-01): `PlaceOrder` recusa pedido do site sem
  `customer_id` (`CustomerAccountRequired`). Ver a loja e montar a sacola seguem abertos a todos.
- Endereço de entrega é snapshot no pedido (`shipping_*`); `pickup` não tem endereço.
- `order_status_histories` gravada pela aplicação (não por trigger), na transação da mudança: qual dos dois status, de, para e
  quem fez (vazio quando foi o cliente ou um aviso de pagamento).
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

**Busca por texto é outra ferramenta.** (Os detalhes deste parágrafo foram substituídos pela ADR 9 em 2027-01-01.) Coluna gerada `products.search_vector` (`tsvector` em português de nome e
descrição, com `coalesce`, porque `to_tsvector(null)` anula o vetor inteiro e esconderia produto sem descrição) e índice
GIN sobre ela. No Eloquent, o scope `Product::search($termo)` usa `whereFullText('search_vector', ..., ['vector' => true,
'mode' => 'websearch'])` e também acha SKU e código de barras por igualdade. Painel (tabela e busca global) passa por
esse scope. Nunca `ILIKE`. Coluna gerada e CHECK de preço só existem no Postgres; por isso a CI roda os testes contra
Postgres (o SQLite local pula os testes que dependem deles). **Limitações resolvidas na ADR 9.**

**Consequências.** Novo atributo é uma linha no painel, sem migration. Eloquent: `Product belongsToMany
AttributeValue`, `AttributeValue belongsTo Attribute`; filtro vira `whereHas` por atributo marcado. Filament: um
`Select` múltiplo por atributo no produto e um resource simples de atributos/valores. O "seletor de variações"
vira navegação entre produtos irmãos. **Feito na loja em 2027-01-01:** a página do produto leva às outras cores. Como nada
no catálogo liga esses produtos, eles são achados pelo nome: mesma categoria e nomes que só diferem na cor. Um nome escrito
de outro jeito fica de fora.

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

**Implementação no módulo `customers` (decidido 2026-12-19):**

- **Telefone:** normalizador próprio (`ContactNormalizer`), sem `libphonenumber`. Sem `+`, o número é tratado como
  brasileiro (DDD + 8 ou 9 dígitos) e vira E.164 `+55...`; com `+55` passa pela mesma validação; com outro código de
  país é aceito como foi digitado. Instagram é guardado sem `@` e em minúsculas.
- **Email de login também é contato:** o cadastro com `customers.email` cria uma identidade `email` com o mesmo valor.
  **Trocar o email de login foi adiado** (2027-01-01): a loja só mostra o email. Quando um email de contato vira login está
  decidido abaixo.
- **CPF e email únicos incluindo clientes excluídos:** os uniques parciais ignoram `deleted_at`, para a atendente
  restaurar o cliente em vez de cadastrar outro. Excluir o cliente não aposenta as identidades dele.
- **`customers.email_verified_at`** existe desde já. Só o link de senha o preenche. **Exigir a confirmação
  (`MustVerifyEmail`) de quem cria a conta no site foi adiado** (2027-01-01).
- **Busca de cliente no painel:** nome por `ILIKE`, CPF exato e contatos (aposentados inclusive) pelo valor
  normalizado. O "nunca `ILIKE`" da ADR 6 vale para a busca de produto; a lista de clientes é pequena e a busca por nome
  é só apoio à busca por contato.
- **Busca por contato:** um resultado por cliente, com o contato mais relevante (ativo antes de aposentado, principal
  antes dos outros). Na lista do painel, o cliente achado por um número aposentado mostra "Número antigo: ..." abaixo do
  contato principal.
- **Cliente excluído é só leitura no domínio:** as actions e o `addContact` recusam com `CustomerIsDeleted` até o
  cliente ser restaurado. Ninguém exclui cliente de vez, nem o super admin: os contatos são histórico e o
  `restrictOnDelete` impede.
- **Conta na loja** exige email e senha; o cadastro recusa senha sem email.
- **Endereços:** CEP com 8 dígitos, validado no model e por CHECK no Postgres. A UF é o enum `BrazilianState`
  (cast no model), sem CHECK no banco.
- **RBAC:** Administrador gerencia e restaura clientes; Atendente cadastra e edita clientes, contatos e endereços, mas
  não apaga nada; Logística só lê, pela página de visualização do cliente. Ninguém apaga identidade (é aposentada).
- **O cliente só vê o que é dele** (feito no `panel-site` em 2027-01-01): por consulta, não por policy de dono. Os pedidos
  saem de `CustomerOrders`, que só enxerga os do cliente da sessão, e os dados da conta são sempre os do próprio cliente. O
  pedido de outra pessoa responde 404, igual a um que não existe. O email vai para minúsculas antes do login.
- **Trocar a senha encerra a conta nos outros aparelhos** (2027-01-01): `EndSessionsOfOldPassword`. O login da equipe no
  mesmo navegador continua. Também cancela um link de senha já enviado.
- **Criar e recuperar a senha por e-mail** (2027-01-01): o balcão nunca define senha. Quem é cadastrado com email e sem senha
  recebe um link para criar a sua (evento `CustomerRegistered`, pelo outbox). O mesmo link, pedido em "Receber link por
  e-mail", serve para quem esqueceu a senha e para quem já estava cadastrado. Vale 24 horas e uma vez, e abrir a conta por ele
  confirma o email (`email_verified_at`). A resposta ao pedido é a mesma para qualquer email.
- **Email de contato vira login** quando o dono abre o link, se o cliente ainda não tem email de login.
- **`orders.customer_id`:** a FK para `customers` é criada por uma migration do módulo `orders`.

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
- **Busca de cliente por telefone** (RF013) → ~~índice em `customers.phone`~~ superado pela ADR 7: busca em
  `customer_identities` pelo valor normalizado. Motivou a decisão de cliente sem senha.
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
| Pix pago após expirar a reserva | **decidido 31/12**: reserva vence 10 min depois do Pix; confirmado depois disso, fica pago sem baixa e o Admin decide (ADR 2) |
| Reservado e disponível | **decidido 20/12**: calculados na leitura em `StockAvailability` (um método só, garantido por teste); job de expiração é só limpeza |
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
| Status de pagamento do pedido | **decidido 30/12**: ganha `partially_refunded`, sem `cancelled`. **31/12**: calculado pelas cobranças a cada evento; estorno total encerra o pedido (ADRs 1 e 4) |
| Pix vencido sem pagamento | **decidido 01/01/2027**: cancela o pedido 10 min depois do vencimento (ADR 4) |
| Compra no site | **decidido 01/01/2027**: só com conta; a sacola fica aberta a qualquer pessoa (ADR 4) |
| Cliente cancela o próprio pedido | **feito 01/01/2027**: enquanto não pagou; pedido pago é estorno do Admin (ADR 4). Cancelamento pela equipe na issue #12 |
| Recuperar senha e ativar conta | **feito 01/01/2027**: link por e-mail, mandado também a quem o balcão cadastra (ADR 7) |
| Status de separação e entrega | **decidido 31/12**: máquina de estado no enum, um único lugar que muda (ADR 4) |
| Pagamentos (detalhes) | **decidido 20/12**: GET no provedor é a verdade em toda transição; `cancelled`; estorno em `payment_refunds`; provider como enum PHP (ADR 1) |
| Fronteira com o provedor | **decidido 30/12**: banco primeiro, depois o provedor; nada muda de status sem resposta do provedor ("não encontrado" não é resposta); reenvio só a provedor idempotente; criar cobrança não move dinheiro; cobrança aberta reaproveitada (ADR 1) |
| Outbox de eventos de domínio | **decidido 30/12**: uma tabela `outbox_messages` + relay no `shared`, sem limpeza, antes do listener do orders (ADR 10) |
| Link de pagamento (RF007) | **adiado 20/12**: entra com a venda direta pelo WhatsApp |
| Frete | **decidido 09/11**: sem cálculo de frete por enquanto; sem `integration-‹frete›` nem contrato `ShippingQuoter` |
| Sufixo de DTO | **decidido 09/11**: `Data` (ADR 8) |
| Login da loja | **decidido 2026-11-08**: padrão Laravel em `customers.email`/`password`; identidades são só contatos |
| Hospedagem do Postgres | **decidido 15/11**: não será Supabase; provedor a definir |
| Qualidade da busca por texto | **decidido 2027-01-01**: `unaccent` + `pg_trgm` no Postgres, sem Scout (ADR 9, issue #5) |
| Entrada e contagem de estoque | **decidido 20/12**: cabeçalho `stock_operations` (receipt/count), id gerado ao abrir o formulário |
| Permissões de estoque | **decidido 20/12**: reaproveitam o CRUD (`create_stock_operations`, `update_stock_levels`); ninguém edita movimento |
| Devolução no estoque | **decidido 20/12, provisório**: referência dada por quem chama, uma por produto por pedido; parcial na issue #8 |
| `stock:rebuild` | **decidido 20/12**: só comando manual; reconciliação diária só avisa |
| Fuso da conexão com o Postgres | **decidido 30/12**: a conexão usa o fuso do app (`APP_TIMEZONE`); sem isso, banco em UTC faz reserva recente parecer vencida |
| Telas da equipe e da loja | **decidido 01/01/2027**: Inertia + React nas duas; Filament e Livewire saem (ADR 11) |
| Regra de negócio | **decidido 01/01/2027**: a action recusa o que quebra a regra, venha de onde vier; o form request valida a entrada (ADR 11) |
| Alertas de estoque | **provisório 30/12**: sininho do painel para Admin e Logistics; quem recebe e por onde na issue #9 |

---

## 12. Esboço do schema alvo (nomes)

```
users (+ tabelas do módulo RBAC), customers, customer_identities, customer_addresses, customer_password_tokens
categories, products, category_product
attributes, attribute_values, attribute_value_product
stock_operations, stock_movements, stock_reservations, stock_levels
orders, order_items, order_adjustments, order_status_histories, order_number_counters (carts? wishlists? reviews? só se pedidos)
payments, payment_events, payment_refunds
outbox_messages
coupons
media (spatie)
```

## 13. Pacotes previstos

- `brick/money` (cast de dinheiro)
- `spatie/laravel-medialibrary` (imagens)
- Inertia + React (painel e loja, ADR 11; o Filament sai), scheduler do Laravel (expiração de reservas)
- Postgres com `timestampTz` e colunas geradas via `->storedAs(...)`

---

## 14. ADR 8 — Divisão em módulos (decidido 2026-11-09)

internachi/modular em `app-modules/`, namespace `Vevey\{Studly}`, diretório em kebab-case, nomes em inglês.
Opções avaliadas: A (fina, 7 módulos de domínio), B (por fluxo, 5) e C (enxuta, 3). **Escolhida B, por enquanto.**

### Módulos de domínio

| Módulo | Tabelas | Responsabilidade | Depende de |
|---|---|---|---|
| `catalog` | categories, products, category_product, attributes, attribute_values, attribute_value_product, media | Produto/SKU, preço e preço promocional, atributos para filtro, busca fullText | — |
| `inventory` | stock_operations, stock_movements, stock_reservations, stock_levels | Reservar, liberar, baixar, ajustar, entrada, inventário, expirar reservas; responder o disponível (`StockAvailability`, único lugar) | — (FKs para `products`, `orders` em `stock_reservations.order_id` e `users`; trabalha com IDs; nenhuma relação Eloquent com outro módulo, nem `morphTo`: o `reference` da tela de movimentações é registrado pelo `panel-admin`) |
| `customers` | customers, customer_identities, customer_addresses, customer_password_tokens | Model `Customer` autenticável (guard `customers`), contatos, endereços | — |
| `orders` | orders, order_items, order_adjustments, order_status_histories, coupons | Serviço único de criação de pedido (web, pos, whatsapp), status, snapshots, cupom, desconto Pix, frete e rastreio (frete sem cálculo por enquanto, ver abaixo) | catalog, inventory, customers, payments |
| `payments` | payments, payment_events, payment_refunds | Cobrança 1:N, Pix com expiração, pagamento manual no balcão, webhook idempotente, estorno; contrato `PaymentGateway` | — (FK `order_id`; avisa por evento `PaymentConfirmed`) |
| `shared` | outbox_messages | Outbox dos eventos de domínio (ADR 10) | — |
| `permissions` | rbac_roles, rbac_permissions, rbac_model_has_roles, rbac_model_has_permissions, rbac_role_has_permissions | RBAC sobre spatie/laravel-permission (ver abaixo) | `User` em `app/` |

### Módulos de interface

| Módulo | O que é |
|---|---|
| `panel-admin` | Painel do staff em `/admin`, em Inertia + React (ADR 11). O **PDV** (venda no balcão, pedido `pos`) é uma página daqui, sem módulo próprio. |
| `panel-site` | Frontend público em Inertia + React + Tailwind (ADR 11): vitrine, busca, carrinho, checkout **e área do cliente** (`/conta`). O nome segue o padrão `panel-*` de interface. |

### Regras

1. **Tela fica nos `panel-*`** (rotas, controllers, form requests, queries de tela e React), nunca no módulo de domínio.
2. **Código compartilhado fica em `app/`** por enquanto: model `User` (staff), cast Money, helpers. Só vira módulo se crescer.
3. **Integrações por adapter**: cada provedor é um módulo `integration-*`; a interface (contrato) fica no módulo de domínio e o
   bind acontece no ServiceProvider da integração. Candidatas: `integration-‹pix›` (`PaymentGateway`, provedor ainda não
   escolhido) e `integration-whatsapp` (adiado). Frete sem integração por enquanto. Mais de um provedor ao mesmo tempo: decidir quando
   acontecer (um Manager do Laravel com `extend()` é uma opção).
4. **Comunicação entre módulos**: ver a seção abaixo.

### Comunicação entre módulos (decidido 2026-11-09)

**Banco é relacional, código tem direção.** FK entre tabelas de módulos diferentes é normal (`foreignIdFor`/`foreignUuid`,
`payments.order_id`, `stock_reservations.order_id`). Só `stock_movements` usa morph, porque referencia um pedido (`orders`) ou uma operação de estoque (`stock_operations`).
Cuidado único: a migration da tabela referenciada precisa ter timestamp anterior.

**Camadas do código PHP** (um módulo só importa os de baixo):

```
panel-admin, panel-site                       ← usam qualquer módulo, inclusive models
orders                                        ← orquestra a venda (checkout e PDV)
integration-‹pix›   → payments
catalog, customers, inventory, payments       ← base, não importam outro módulo de domínio
permissions, shared, app/                     ← usados por todos
```

**Regras:**
1. **Descer = action + DTO.** O módulo de cima chama a action do de baixo passando um DTO e recebe um DTO. Usar quando o
   chamador precisa da resposta ou da falha na hora: reservar estoque, criar cobrança (devolve o QR Code), ler produto para
   o snapshot. Ler disponibilidade de estoque é `StockAvailability::forProducts()` do inventory, que devolve
   `StockAvailabilityData`; nenhum módulo, nem os painéis, consulta `stock_reservations` direto (decidido 20/12, ADR 2,
   garantido por teste).
2. **Subir = evento de domínio.** O módulo de baixo anuncia um fato no passado; o de cima tem o listener. Usar quando o
   emissor não precisa saber quem reage: `PaymentConfirmed`, `PaymentExpired`, `StockBelowReorderPoint`.
3. **Um sentido por par de módulos.** Escutar um evento também é depender (o listener importa a classe do evento). Então
   eventos sempre sobem e chamadas sempre descem. Ex.: payments dispara `PaymentConfirmed`; orders escuta, marca pago e ele
   mesmo chama `FulfillReservation` no inventory.
4. **Nenhum model atravessa a fronteira entre domínios.** DTOs e eventos levam IDs, valores, enums e outros DTOs. Relações
   Eloquent entre módulos não são declaradas no domínio.
5. **Painéis são a exceção.** Para ler, `panel-admin` e `panel-site` usam models de qualquer módulo (escrita só por action, ADR 11) e,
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
- `final readonly class` que implementa `OutboxEvent`: é gravado na transação da mudança com `PublishToOutbox` e entregue
  pelo relay (ADR 10). `ShouldDispatchAfterCommit` fica só para o evento que se repete sozinho (`StockLevelDiverged`).
- Carrega só IDs e valores simples, nunca model nem `Data`: `toOutbox()` grava JSON (ADR 10).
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
- Guard `web`, só staff (`User`). Cliente (guard `customers`) não usa RBAC: só enxerga o que é dele, por
  consulta (ADR 7).
- `RoleResource` fica no `panel-admin`.
- **Estornar pagamento** (decidido 20/12): reaproveita o CRUD, sem estender o enum. `create_payment_refunds` = estornar,
  só Admin; pagamentos e estornos só são escritos pelas Actions do `payments` (ADR 1).
- Tabelas com prefixo `rbac_` e ids em UUID (roles, permissions e `model_id`), coerente com a decisão de UUID.

### Carrinho

**Decidido 09/11, por enquanto** (ajustado em 01/01/2027 pela ADR 11)**:** só no `panel-site`, guardado na sessão do servidor, sem tabela `carts`. O pedido nasce pelo
serviço de `orders` no checkout. As requisições de uma mesma sessão rodam uma por vez (`session.block`), porque cada uma
regrava a sessão inteira e duas ao mesmo tempo perdiam produto; a trava fica no cache, que os servidores precisam dividir. Se vier carrinho entre dispositivos (RF003) ou pedido por link de WhatsApp, a tabela `carts`
entra em `orders`.

### Adiado

- Ações que não são CRUD (registrar venda no PDV, ajustar estoque, cancelar/estornar pedido, ver relatórios): estender o
  `PermissionsEnum` ou criar permissões avulsas. Decidir ao implementar.
  **Estoque decidido 20/12**: reaproveita o CRUD, sem estender o enum. `create_stock_operations` = lançar entrada e contagem;
  `update_stock_levels` = definir o ponto de reposição. Movimentos, saldos e reservas só são escritos pelas Actions: as
  policies negam o resto até para o SuperAdmin. Admin: ver tudo, lançar operações e definir ponto de reposição. Logistics:
  ver tudo e lançar operações. Attendant: só ver.

---

## 15. ADR 9 — Busca por texto (decidido 2027-01-01)

**Estado.** Decidido e implementado em 2027-01-01: opção 1, sem Scout. Discussão na issue #5. Revê a parte de busca da ADR 6.

**Decisão.** A busca fica no Postgres, com as extensões `unaccent` e `pg_trgm`, no scope `Product::search()`, igual na loja e na
lista de produtos do painel.
- A função `catalog_search_text()` tira acento e plural ("Balões" vira "balao", "pães" vira "pao"). O produto e o que a pessoa
  digita passam por ela; as colunas geradas `search_name` e `search_vector` guardam o resultado.
- **Exceções de plural**, escritas na função: "mães" vira "mae"; "três" e as palavras de três letras ("mês", "gás") ficam como
  estão; e as de singular em i ("reis", "heróis", "pais", "pôneis") só perdem o s. Essa última é uma lista: palavra nova exige
  migration que recrie as colunas. "Minion" e "minions" se acham porque o m e o n finais são tentados um pelo outro.
- O full text usa o dicionário `simple`: o de português reduz "prata" e "prato" à mesma raiz e misturava os dois.
- **Duas etapas.** Primeiro cada palavra digitada, inteira ou em pedaço, no nome ou na descrição. Só se nada aparecer, palavras
  parecidas (semelhança a partir de 0,5), para erro de digitação.
- **Sinônimos** em `SearchSynonyms` ("bexiga" é "balão"). É uma lista no código; incluir um é mudar uma linha. Valem palavra por
  palavra, também ao lado de aspas e depois do sinal de menos (`bexiga -azul`). Entre aspas vale o texto exato, sem sinônimo.
- **Sugestões ao digitar** na loja usam a mesma busca.

**Medição** (Postgres 18 local, dados inventados, 6 resultados): pedaço de palavra, 0,1 ms com 5 mil e com 200 mil produtos;
palavra parecida, 6 a 30 ms com 5 mil e 50 a 235 ms com 200 mil.

**Produção.** O provedor precisa oferecer as duas extensões, e quem roda a migration precisa poder criá-las (ou alguém as ativa
antes). A migration recria a coluna de busca e trava a tabela `products` enquanto isso.

**Quando rever.** Catálogo de dezenas de milhares de produtos, busca pesando no banco dos pedidos ou busca por significado: aí
Scout com um motor externo passa a compensar.

O que segue é a análise que levou à decisão.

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

---

## 16. ADR 10 — Outbox para os eventos de domínio (decidido 2026-12-30)

**Estado.** Decidido e implementado no módulo `shared`. Issue #11. Vem antes do listener do `orders` (issue #12).

**Contexto.** Os módulos avisam uns aos outros por eventos de domínio (ADR 8). Antes, o evento era disparado depois do
commit, no mesmo processo. Se o processo caísse entre o commit e o listener, o evento se perdia e nada mostrava que ele deveria
ter existido: o pagamento ficaria pago, com o pedido ainda aguardando pagamento e o estoque sem baixa.

**Decisão.** O evento é gravado numa tabela na **mesma transação** da mudança que o gerou: ou ficam os dois, ou nenhum. Um
relay lê as mensagens pendentes, entrega aos listeners e marca como entregues.

### Opções avaliadas

| Opção | Como é | Resultado |
|---|---|---|
| **A. Uma linha por evento** | Um `published_at`, preenchido quando todos os listeners terminam | **Escolhida** |
| B. Uma marca por listener | Segunda tabela com a entrega de cada listener | Repete só quem falhou, mas exige outra tabela e um registro de listeners. Hoje há poucos listeners por evento |
| C. Objeto PHP serializado | A tabela da A, sem JSON | Ilegível no banco, e mudar a classe quebra mensagens pendentes |

Se a B fizer falta, a segunda tabela entra sem mudar o payload.

### Tabela `outbox_messages`

| Coluna | Tipo | Para que serve |
|---|---|---|
| `id` | uuid | Identifica a mensagem; chave contra envio repetido |
| `name` | string | Nome estável do evento, com o módulo de origem: `payments.payment_confirmed` |
| `version` | smallint | Versão do formato do payload |
| `payload` | jsonb | IDs e valores: dinheiro em centavos, enum pelo valor, data em ISO 8601 |
| `occurred_at` | timestampTz | Quando aconteceu |
| `published_at` | timestampTz, nulo | Quando foi entregue; nulo é pendente |
| `attempts` | integer | Entregas iniciadas, a que deu certo inclusive. Pendente com tentativa e sem `last_error`: o processo morreu no meio |
| `next_attempt_at` | timestampTz | Quando pode ser tentada de novo |
| `last_error` | text, nulo | Classe e código do último erro; a mensagem do erro, que pode ter dados pessoais, vai só para o log |

Índice parcial em `next_attempt_at` onde `published_at is null`: a busca do relay só percorre as pendentes, por maior que a
tabela fique. O nome gravado não é o da classe PHP, então renomear a classe não quebra mensagens antigas.

### Regras

1. **Publicar só dentro de uma transação.** Fora dela a gravação recusa com erro, porque a garantia não existiria.
2. **Quando o relay roda:** um job enfileirado logo após o commit e, como garantia, um comando no scheduler a cada minuto, que
   não depende da fila. Falha ao enfileirar vai para o log e não volta para quem fez a mudança.
3. **Uma transação por mensagem**, com `FOR UPDATE SKIP LOCKED`, para dois relays não pegarem a mesma. Antes dela, uma
   transação curta conta a tentativa e adia a mensagem: se a entrega derrubar o processo, as outras seguem. Cada listener
   roda no próprio savepoint: a falha de um não impede nem desfaz os outros. Se algum falhar, a mensagem continua pendente e
   **todos** rodam de novo.
4. **Listener de evento do outbox não espera o commit:** nada de `ShouldHandleEventsAfterCommit`, `ShouldQueueAfterCommit`,
   `$afterCommit` ou `DB::afterCommit()`. Ele rodaria com a mensagem já marcada como entregue, e uma falha se perderia.
   O mesmo vale para `after_commit => true` em `config/queue.php`. `tests/Feature/OutboxListenersTest.php` recusa tudo
   isso, menos o `DB::afterCommit()`. No evento, `ShouldDispatchAfterCommit` não tem
   efeito, porque o relay chama os listeners direto.
5. **Listener que muda o banco** roda direto no relay e é idempotente: a entrega é "pelo menos uma vez". Para não duplicar,
   usa `insertOrIgnore` ou `createOrFirst`, nunca um `try/catch` em volta do insert: no Postgres o erro aborta a transação,
   e o relay conta o listener como falho.
6. **Listener com efeito externo** (e-mail, WhatsApp, sininho do painel) vai para a fila e usa o id da mensagem como chave
   contra repetição. Nenhuma chamada externa acontece dentro da transação do relay. Para o outbox, a entrega termina na fila:
   o listener define `$tries` e `$backoff`, e o que esgotar as tentativas fica em `failed_jobs`.
7. **Sem garantia de ordem.** O listener decide pelo estado atual, não pela ordem de chegada (ADR 4).
8. **O relay não desiste.** O intervalo entre tentativas cresce até 1 hora. Nome ou versão desconhecidos contam como falha.
9. **Não usar a tabela `jobs` como outbox:** mistura assuntos, apaga o job ao executar e depende do driver da fila.

### Retenção

**Nada é apagado.** A tabela é o rastro do que foi gerado e entregue, e pode servir de auditoria. O índice parcial mantém o
relay rápido, e o tamanho estimado é pequeno (cerca de 100 MB a cada 100 mil eventos, contando 1 KB por mensagem). O payload
não leva dados pessoais, só IDs, valores, status e datas; isso vale para todo evento novo, já que a linha fica para sempre.

### Alerta

Quando a pendente mais antiga passa de **10 minutos**, gera um erro no log e uma notificação no sininho para Admin, no máximo
uma vez por hora enquanto durar; se o aviso falhar, tenta de novo no minuto seguinte. Sai antes da entrega, que pode
derrubar o processo. O `shared` só anuncia o atraso, com um evento comum do Laravel; quem notifica é o
`panel-admin`. Esse aviso não passa pelo outbox, que é justamente o que está parado. Se o scheduler parar, o alerta também
para: vigiar o scheduler fica para quando a hospedagem for escolhida.

### Eventos que migram

| Evento | Migra? | Motivo |
|---|---|---|
| `PaymentConfirmed`, `PaymentFailed`, `PaymentExpired`, `PaymentCancelled`, `PaymentRefunded` | sim | Perder um deixa o pedido com o status errado |
| `StockBelowReorderPoint`, `StockWentNegative` | sim, junto | Disparam uma vez por cruzamento: perdido, o aviso não volta. Os listeners do painel passam para a fila |
| `StockLevelDiverged` | não | A reconciliação dispara de novo no dia seguinte |

Todo evento novo que atravessa módulos nasce no outbox. Ficar de fora exige um motivo como o de `StockLevelDiverged`.

### Onde mora

Módulo novo `shared` (`app-modules/shared`, namespace `Vevey\Shared`), na camada compartilhada do mapa da ADR 8: os módulos
das outras camadas podem importar dele, e ele não importa nenhum módulo. Não fica em `app/` porque tem tabela, job, comando e agendamento próprios.
Cada módulo registra os próprios eventos no `OutboxEventRegistry`, no seu ServiceProvider.

### Consequências

- Nenhum evento migrado se perde numa queda até chegar ao listener ou à fila, e o banco mostra o que saiu e o que está
  parado. Da fila em diante, vale a durabilidade dela e as tentativas do listener (regra 6).
- Mensagem sem listener é marcada como entregue. Um listener criado depois não recebe as antigas.
- O pedido pode levar alguns segundos para aparecer como pago, ou cerca de 1 minuto se a fila estiver parada.
- Os testes conferem a mensagem gravada (`Vevey\Shared\Tests\Support\Outbox`), não o disparo do evento.

**Referências.** [Transactional outbox](https://microservices.io/patterns/data/transactional-outbox.html),
[Polling publisher](https://microservices.io/patterns/data/polling-publisher.html) e
[Idempotent consumer](https://microservices.io/patterns/communication-style/idempotent-consumer.html) (Chris Richardson);
[Transactional outbox pattern](https://docs.aws.amazon.com/prescriptive-guidance/latest/cloud-design-patterns/transactional-outbox.html)
(AWS); [`SKIP LOCKED`](https://www.postgresql.org/docs/current/sql-select.html) (PostgreSQL).

---

## 17. ADR 11 — Telas em Inertia + React, regras nas actions (decidido 2027-01-01)

**Estado.** Decidido. O `panel-admin` já está em Inertia + React, sem Filament nem Livewire. A loja
(`panel-site`) também, desde 2027-01-01.

**Contexto.** O painel da equipe é Filament (Livewire) e a loja estava prevista em Blade + Livewire. Três motivos para mudar:

- **Segurança.** O Livewire manda o estado do componente ao navegador e o recebe de volta, e falhas graves saíram daí:
  execução de código em 2024, 2025 e de novo em 29/12/2026
  ([GHSA-cj62-77f8-5j8p](https://github.com/livewire/livewire/security/advisories/GHSA-cj62-77f8-5j8p)).
  Com Inertia, a tela envia formulários comuns, que o Laravel valida. Não elimina o risco: troca por dependências de
  JavaScript, que também precisam de atualização.
- **Um padrão só.** Loja e painel com as mesmas ferramentas.
- **Regra no lugar certo.** O Filament grava direto no model, então parte das regras hoje vive na tela.

**Decisão.** `panel-admin` e `panel-site` em Inertia + React + TypeScript. Filament e Livewire saem do projeto, e um teste
impede que voltem.

### Opções avaliadas

| Opção | Resultado |
|---|---|
| **A. React na loja e no painel** | **Escolhida** |
| B. React só na loja, painel em Filament | Menos trabalho agora, mas dois jeitos de fazer tela e o Livewire continua exposto |
| C. Blade + Livewire na loja, Filament no painel | O deploy mais simples, com a mesma dependência do Livewire |

### Como uma tela funciona

```
rota -> form request (autoriza e valida) -> controller -> query (lê) ou action do domínio (muda)
                                                 |
     página React <- classe de saída da tela (campo por campo) <-+
```

- **Uma fatia por funcionalidade**, com a mesma pasta no PHP (`src/Features/{Grupo}/{Funcionalidade}`), no React
  (`resources/js/features/...`), nas rotas e nos testes.
- **Controller** só com métodos de resource ou `__invoke()`. Não autoriza nem valida: chama uma action ou query e responde.
  Pode capturar a exceção do domínio e devolver aviso ou erro de campo.
- **Form request** por endpoint que checa algo: permissão em `authorize()`, entrada em `rules()`. Registro de outra pessoa
  responde 404.
- **Nenhum model vai para a página.** Uma classe de saída do painel (`Data/`) lista cada campo. É diferente do DTO entre
  módulos (`DTOs/`, ADR 8), que continua como está.
- **Tipos e rotas do TypeScript são gerados do PHP.** A CI confere tipos e build.
- **Dinheiro** vai em centavos e é formatado num lugar só. Datas vão em ISO 8601.
- Um painel nunca importa o outro. O que os dois usam fica na raiz (`resources/js`, `app/`).

### A action recusa o que quebra uma regra de negócio

Uma action também é chamada por job, comando, listener e outra action, sem form request. Então:

- O **form request** valida a entrada: campo obrigatório, formato, tamanho, o erro que aparece no campo.
- A **action** recusa, com uma exceção do domínio, o que quebra uma regra de negócio, venha de onde vier.
- A mesma regra pode aparecer nos dois lugares; os dois leem a mesma fonte (um método do model ou do enum, um normalizador).
- Corrida se confere na action, com a linha travada. O `CHECK` do banco é a última barreira, não a mensagem para a pessoa.
- A action não autoriza: quem pode fazer o quê é do form request, pelas policies.
- **Toda escrita de tela passa por uma action.** O painel não grava em model.

A exceção fica em `Exceptions/` do módulo e tem o nome da regra, sem sufixo (`PriceChanged`, `InsufficientStock`).

Como estava antes da troca; a coluna da direita foi feita junto com ela:

| Módulo | Antes | Faltava |
|---|---|---|
| `orders`, `payments` | actions com exceções próprias | revisar limites que só a tela confere (tamanho de texto, quantidade máxima) |
| `customers` | actions com exceções próprias | campos em branco ou longos demais em nome e endereço |
| `inventory` | actions, mas a recusa é `InvalidArgumentException` | exceções com nome, para a tela mostrar o motivo |
| `catalog` | sem action de escrita: o Filament grava no model | criar, editar, duplicar e excluir produto, categoria e atributo; preço promocional menor que o normal; valor de atributo em uso não sai; slug, SKU e código de barras únicos |
| `permissions` | sem action de escrita | criar e editar papel e trocar as permissões dele |

### Consequências

- O domínio quase não muda. O painel é refeito, com os testes de tela. Upload de fotos, sininho, filtros e login, que o
  Filament dava prontos, passam a ser nossos.
- Os 19 enums trocam os contratos do Filament (rótulo, cor, descrição) por contratos em `app/`.
- O deploy ganha um build de front-end.
- A vitrine e o produto precisam chegar ao navegador com o HTML pronto, para buscadores e prévia de link. Isso pede
  renderização no servidor (SSR), com um processo Node em produção. **Em aberto** até a hospedagem ser escolhida; o painel
  não precisa.
