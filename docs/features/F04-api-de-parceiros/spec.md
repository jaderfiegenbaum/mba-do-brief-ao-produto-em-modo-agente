# F04: API de parceiros (spec)

Atende os critérios F04-1 a F04-5 e X06 a X09 do [PRD](../../PRD.md). São as três rotas que os parceiros usam para vender, com o contrato fixado no brief.

Usa os eventos à venda da [F02](../F02-eventos/spec.md) e a compra, as vagas e os ingressos da [F03](../F03-compra-e-pagamento/spec.md). A API não tem regra de venda própria: ela recebe a requisição, chama o que já existe e monta a resposta.

## Chave

Toda rota em `/api/partner` exige o cabeçalho `X-Api-Key`. Sem ele, ou com valor errado, a resposta é 401 com `{"error":"unauthorized"}`, antes de qualquer outra verificação.

A chave fica em `config/parceiros.php` e pode mudar pela variável `PARCEIRO_API_KEY`. O padrão é `catraca-parceiro-local`, documentado no README. A comparação usa `hash_equals`.

## Rotas

As rotas ficam em `routes/api.php`, sem sessão, sem CSRF e sem limite de requisições, para que uma rajada de compras não receba outro erro no lugar de `sold_out`.

### `GET /api/partner/events`

Responde 200 com a lista de `Evento::aVenda()`, por ordem de início. Sem eventos, a lista é vazia.

| Campo | De onde vem |
|---|---|
| `id` | id do evento |
| `name` | nome |
| `startsAt` | início, com o fuso de Brasília: `2026-12-05T21:00:00-03:00` |
| `priceCents` | preço atual, em centavos, como número |
| `availableSeats` | `Evento::vagasDisponiveis()`, como número |

### `POST /api/partner/events/{eventId}/purchases`

Recebe `buyerEmail` e `cardNumber` em JSON e chama `ComprarIngresso` sem participante. Responde 202 com `ticketId`, `code` e `status`.

Os erros são verificados nesta ordem:

1. chave: 401 `unauthorized`
2. corpo: 422 `invalid_request`
3. evento inexistente, em rascunho ou cancelado: 404 `event_not_available`
4. falta de vaga: 409 `sold_out`

O corpo é inválido quando não é um JSON, quando falta um campo, quando o e-mail é mal formado ou quando o cartão não tem 16 dígitos. Os dois campos precisam ser textos. O e-mail segue a mesma regra do cadastro (F01), e o cartão, a mesma da vitrine (F03).

As rotas da web só aceitam id de evento no formato certo. Aqui não pode ser assim: um id fora do formato, até vazio ou com caracteres inválidos, precisa passar pela conferência do corpo e receber `event_not_available`, e não o 404 padrão do Laravel.

### `GET /api/partner/tickets/{ticketId}`

Responde 200 com `ticketId`, `code`, `eventId`, `status` e `checkedIn`, para ingresso de qualquer canal. `checkedIn` é verdadeiro quando `utilizado_em` está preenchido. Ingresso inexistente ou com id fora do formato responde 404 `ticket_not_found`.

## Respostas de erro

Todas têm só o campo `error`, sem mensagem extra. As exceções `EventoIndisponivel` e `IngressosEsgotados` viram resposta no controller da API, sem mudar o comportamento da vitrine.

## Limitação: endereços que o servidor web recusa

O servidor web recusa alguns endereços antes de chamar o PHP. A resposta sai em texto, com ou sem chave:

| Endereço | Exemplos | Resposta |
|---|---|---|
| partes codificadas que, decodificadas, formam duas barras seguidas ou um trecho `.` ou `..` | `%2F`, `%2e%2e`, `..%2f..` | 400 |
| `%` que não forma um código válido | `%`, `100%`, `%zz` | 400 |
| endereço enorme, testado com 2 milhões de caracteres | | 431 |

Isso vale para o endereço inteiro, não só para o lugar do id, e também para as páginas do produto.

A primeira versão desta spec prometia o erro da API para qualquer id, e a avaliação 01 mostrou que isso não valia para esses endereços. Para contornar, seria preciso trocar o servidor ou repetir nele a conferência da chave e do corpo. Não compensa: os ids da Catraca só têm letras, números e `_`, então um parceiro nunca monta um endereço assim a partir de um id recebido da API.

## O que as próximas features usam daqui

- a venda por parceiros, que aparece no check-in (F06) e no painel (F07) como qualquer outra
- a consulta de ingresso, que mostra o status e o `checkedIn`
