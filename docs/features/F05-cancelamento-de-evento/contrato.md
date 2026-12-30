# F05: Cancelamento de evento (contrato)

## Antes de começar

- Docker com Compose, Git e `curl`.
- Um clone limpo do commit avaliado, com o produto no ar por `./bin/subir`, no modo padrão. O endereço padrão é `http://localhost:8600`. Com outra avaliação rodando na mesma máquina, use `CATRACA_PROJETO` e `CATRACA_PORTA` próprios.
- Credenciais da seed no [README](../../../README.md).
- Os formulários têm proteção CSRF. Com `curl`, abra a página antes, guarde os cookies e envie o `_token` que vem no HTML.
- A API de parceiros está em outra branch. Aqui as compras são feitas pela vitrine. Consultas ao banco: `docker compose exec db psql -U catraca -d catraca -c "..."`.
- Cartões: `4000000000000001` aprova e `4000000000000002` recusa, rápidos. `4000000000000003` aprova e `4000000000000004` recusa, em 30 a 40 segundos.

## Itens

| Item | Como verificar | Resultado esperado |
|---|---|---|
| C01 | Como dono, cancelar um evento publicado pela página de gestão | O evento fica cancelado, e a página mostra "Evento cancelado" |
| C02 | Tentar cancelar um rascunho por requisição direta | É recusado com mensagem, e o evento continua rascunho |
| C03 | Em um evento cancelado, abrir a gestão e tentar editar, publicar e cancelar de novo por requisição direta | A página não oferece essas ações. As requisições não mudam nada no evento nem nos ingressos |
| C04 | Abrir a vitrine e a página pública do evento antes e depois do cancelamento, e tentar comprar depois | Antes, o evento aparece. Depois, não aparece, a página responde 404, a compra responde 404 e nenhum ingresso é criado |
| C05 | Em um evento com um ingresso confirmado, um pendente (final 0003) e um recusado, cancelar e consultar os três em "Meus ingressos" e no banco | Em até 10 segundos, o confirmado fica estornado e o pendente, cancelado. O recusado não muda |
| C06 | Continuar o C05 até passarem 45 segundos da compra com final 0003. Repetir com um evento novo e final 0004 | Os ingressos continuam cancelados depois da resposta do gateway |
| C07 | Consultar as vagas do evento cancelado: `docker compose exec app php artisan tinker --execute="echo App\Models\Evento::find('...')->vagasDisponiveis();"` | O resultado é 0 |
| C08 | Preencher `utilizado_em` de um ingresso confirmado no banco e cancelar o evento | O ingresso fica estornado e `utilizado_em` não muda |
| C09 | Enviar o cancelamento junto com várias compras simultâneas, em 5 rodadas com eventos novos. Esperar 10 segundos | Nenhum ingresso fica pendente ou confirmado, e nenhuma resposta é 500 |
| C10 | Fazer 10 compras com final 0001 e cancelar perto do momento da resposta do gateway, em 5 rodadas com eventos novos. Esperar 10 segundos | Todos os ingressos ficam estornados ou cancelados |
| C11 | Tentar cancelar o evento do A como organizador B, como participante e sem login | B recebe 404, participante recebe 403 e visitante vai para `/entrar`. O evento não muda |
| C12 | Com dois eventos com ingressos, cancelar só um | O outro evento e os ingressos dele não mudam |
| C13 | Rodar `./bin/gates` | Termina com código 0 e a saída mostra testes executados |

## Critérios do PRD

| Critério | Itens |
|---|---|
| F05-1 | C01, C02, C11 |
| F05-2 | C03 |
| F05-3 | C05, C08, C09, C10, C12 |
| F05-4 | C07 |
| X10 | C03, C04 |
| X11 | C05, C06, C10 |
