# F04: API de parceiros (contrato)

## Antes de começar

- Docker com Compose, Git e `curl`.
- Um clone limpo do commit avaliado, com o produto no ar por `./bin/subir`, no modo padrão. O endereço padrão é `http://localhost:8600`. Com outra avaliação rodando na mesma máquina, use `CATRACA_PROJETO` e `CATRACA_PORTA` próprios.
- Credenciais da seed e chave de parceiro no [README](../../../README.md).
- Os eventos são criados e publicados pela área do organizador.
- Cartões: `4000000000000001` aprova rápido e `4000000000000004` recusa em 30 a 40 segundos.
- O cancelamento está em outra branch. Para testar um evento cancelado, mude a situação direto no banco: `docker compose exec db psql -U catraca -d catraca -c "update eventos set situacao = 'cancelado' where id = '...'"`.

## Itens

| Item | Como verificar | Resultado esperado |
|---|---|---|
| C01 | Chamar as três rotas sem `X-Api-Key`, com a chave vazia e com chave errada. Na compra, usar também corpo inválido e evento inexistente | Sempre 401 com `{"error":"unauthorized"}` |
| C02 | Listar os eventos com um evento publicado de R$ 100,00 e lotação 2 | 200, com exatamente os campos `id`, `name`, `startsAt`, `priceCents` e `availableSeats`. `priceCents` é 10000 e `availableSeats` é 2, como números. `startsAt` tem data, hora e fuso corretos |
| C03 | Listar com um evento em rascunho, publicar e listar de novo. Tentar comprar enquanto é rascunho | O rascunho não aparece, e a compra responde 404 com `event_not_available`. Depois de publicado, aparece |
| C04 | Marcar um evento como cancelado no banco, listar e tentar comprar | Não aparece, e a compra responde 404 com `event_not_available` |
| C05 | Comprar com e-mail e cartão válidos | 202 em menos de 1 segundo, com exatamente `ticketId`, `code` e `status`, que é `pending`. Com final 0001, a consulta mostra `confirmed` entre 2 e 5 segundos depois |
| C06 | Comprar sem corpo, com JSON quebrado, sem cada campo, com e-mail mal formado e com cartão `123`, de 17 dígitos, com letras e enviado como número | Sempre 422 com `{"error":"invalid_request"}`, e nenhum ingresso é criado |
| C07 | Conferir a ordem: corpo inválido em evento inexistente, corpo inválido em evento esgotado, e corpo válido em id inexistente e em id fora do formato (curto, vazio e `%FF`) | 422 com corpo inválido e 404 com `event_not_available` com corpo válido |
| C08 | Em um evento de lotação 1, comprar com final 0004. Listar, comprar de novo e abrir a vitrine. Repetir a consulta depois de 45 segundos | Com a primeira pendente, `availableSeats` é 0, a compra responde 409 com `sold_out` e a vitrine mostra "Ingressos esgotados". Depois, o ingresso está `declined` e `availableSeats` volta a 1 |
| C09 | Disparar 30 compras simultâneas em um evento de lotação 5. Fazer 5 rodadas, cada uma com um evento novo | Em cada rodada, exatamente 5 respostas 202 e 25 respostas 409. Depois da confirmação, 5 ingressos `confirmed` e `availableSeats` 0 |
| C10 | Consultar um ingresso comprado na vitrine, com o id tirado do banco, e um comprado pela API | 200, com exatamente `ticketId`, `code`, `eventId`, `status` e `checkedIn`, que é `false`. O código é o mesmo de "Meus ingressos" |
| C11 | Preencher `utilizado_em` de um ingresso no banco e consultar | `checkedIn` é `true` |
| C12 | Consultar um ingresso inexistente e um id fora do formato (curto, vazio e `%FF`) | 404 com `{"error":"ticket_not_found"}` |
| C13 | Rodar `./bin/gates` | Termina com código 0 e a saída mostra testes executados |

Ficam de fora do C07 e do C12 os endereços que o servidor web recusa antes do PHP, como `%2F` e `..%2f..`. A [spec](spec.md) explica essa limitação. Ela foi registrada depois da avaliação 01.

## Critérios do PRD

| Critério | Itens |
|---|---|
| F04-1 | C01 |
| F04-2 | C02 |
| F04-3 | C05 |
| F04-4 | C06, C07, C08 |
| F04-5 | C10, C11, C12 |
| X06 | C02, C03, C04 |
| X07 | C08 |
| X08 | C09 |
| X09 | C10 |
