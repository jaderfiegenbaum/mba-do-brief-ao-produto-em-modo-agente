# F06: Check-in (contrato)

## Antes de começar

- Docker com Compose, Git e `curl`.
- Um clone limpo do commit avaliado, com o produto no ar por `./bin/subir`, em `http://localhost:8600`, no modo padrão.
- Credenciais da seed e chave de parceiro no [README](../../../README.md).
- Os formulários têm proteção CSRF. Com `curl`, abra a página antes, guarde os cookies e envie o `_token` que vem no HTML.
- Cartões: `4000000000000001` aprova e `4000000000000002` recusa, rápidos. `4000000000000003` aprova em 30 a 40 segundos.
- As mensagens precisam aparecer exatamente como estão aqui, inclusive nos acentos.

## Itens

| Item | Como verificar | Resultado esperado |
|---|---|---|
| C01 | Comprar pela vitrine com final 0001, esperar a confirmação e enviar o código no check-in | "Entrada liberada" |
| C02 | Enviar o mesmo código de novo | "Ingresso já utilizado" |
| C03 | Enviar `ZZZZZZZZ`, um código vazio e o código de um ingresso confirmado de outro evento do mesmo organizador e de um evento do organizador B | "Ingresso inválido para este evento" em todos, e nenhum ingresso é marcado como utilizado |
| C04 | Enviar o código de um ingresso pendente e o de um recusado | "Ingresso não confirmado" nos dois. O pendente, depois de confirmado, entra |
| C05 | Comprar pela API, esperar a confirmação, enviar o código e consultar o ingresso pela API | "Entrada liberada". `checkedIn` passa de `false` para `true`, e `status` continua `confirmed` |
| C06 | Com ingressos confirmado, já utilizado, pendente e recusado, cancelar o evento e abrir a gestão. Enviar os quatro códigos por requisição direta | "Evento cancelado" aparece no lugar do campo. Os quatro envios resultam em "Evento cancelado", e nenhum registro de entrada muda |
| C07 | No evento cancelado do C06, enviar `ZZZZZZZZ` e um código de outro evento por requisição direta | "Ingresso inválido para este evento", porque essa situação vem antes na lista |
| C08 | Enviar um código válido em minúsculas e com espaços nas pontas | "Entrada liberada" |
| C09 | Abrir 20 sessões do organizador, como se fossem 20 aparelhos, e enviar o mesmo código de todas ao mesmo tempo. Fazer 5 rodadas com ingressos novos | Em cada rodada, uma "Entrada liberada" e 19 "Ingresso já utilizado". Nenhuma resposta é 500 |
| C10 | Como organizador B, participante e visitante, tentar o check-in no evento do A com um código válido | B recebe 404, participante recebe 403 e visitante vai para `/entrar`. O ingresso não é marcado |
| C11 | Abrir a gestão de um rascunho e de um evento publicado | O campo aparece só no publicado, e o check-in é feito na própria página de gestão |
| C12 | Rodar `./bin/gates` | Termina com código 0 e a saída mostra testes executados |
| C13 | Conferir no HTML da gestão e da página de compra o script que desativa os botões depois do envio | O script está nas duas páginas |

## Critérios do PRD

| Critério | Itens |
|---|---|
| F06-1 | C01, C02, C08 |
| F06-2 | C03 |
| F06-3 | C09, C13 |
| X12 | C10, C11 |
| X13 | C04 |
| X14 | C05 |
| X15 | C06, C07 |
