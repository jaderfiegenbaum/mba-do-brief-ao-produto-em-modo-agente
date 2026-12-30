# F02: Eventos (contrato)

## Antes de começar

- Docker com Compose, Git e `curl`.
- Um clone limpo do commit avaliado, com o produto no ar por `./bin/subir`, em `http://localhost:8600`.
- Credenciais da seed no [README](../../../README.md).
- Os formulários têm proteção CSRF. Com `curl`, abra a página antes, guarde os cookies e envie o `_token` que vem no HTML. A edição é um `PUT`, enviado por formulário com `_method=PUT`.
- As rotas estão na [spec](spec.md).
- O cancelamento ainda não tem tela. Para testar um evento cancelado, mude a situação direto no banco: `docker compose exec db psql -U catraca -d catraca -c "update eventos set situacao = 'cancelado' where id = '...'"`.

## Itens

| Item | Como verificar | Resultado esperado |
|---|---|---|
| C01 | Como organizador A, criar um evento válido, com lotação 2, preço `100,00` e data no mês seguinte | O evento é criado como rascunho e a página de gestão mostra os dados informados |
| C02 | Tentar criar com data de ontem, lotação 0, lotação quebrada, preço 0, preço negativo, preço com texto e cada campo vazio | Tudo é rejeitado com mensagem, e nenhum evento é criado |
| C03 | Criar eventos com preço `100`, `100,00`, `100.00` e `1.000,00` | Os três primeiros valem R$ 100,00 e o último, R$ 1.000,00 |
| C04 | Repetir as tentativas inválidas do C02 na edição de um evento | Tudo é rejeitado com mensagem, e o evento continua como estava |
| C05 | Abrir a vitrine sem login, com um evento em rascunho, e depois publicar | O rascunho não aparece, e a página pública dele responde 404. Depois de publicado, aparece com nome, data, local e preço, e a página abre |
| C06 | Abrir a página de gestão pela URL, editar todos os campos e recarregar | Cada evento tem a própria URL, e os dados novos aparecem na gestão e na vitrine |
| C07 | Marcar um evento como cancelado no banco e tentar editar e publicar por requisição direta | As duas ações são recusadas, o evento não muda e não aparece na vitrine |
| C08 | Como organizador B, ver a lista e abrir, editar e publicar um evento do A pela URL | O evento não aparece na lista. As três tentativas respondem 404, sem nenhum dado do evento, e nada muda |
| C09 | Como participante e depois sem login, abrir a lista, o formulário de criação e a gestão de um evento, e tentar criar e editar | Participante recebe 403 e visitante vai para `/entrar`. Nenhum dado do evento aparece e nada muda |
| C10 | Criar um evento mandando também `situacao=publicado` e o `organizador_id` do B | O evento nasce como rascunho e pertence ao A |
| C11 | Rodar `./bin/gates` | Termina com código 0 e a saída mostra testes executados |

## Critérios do PRD

| Critério | Itens |
|---|---|
| F02-1 | C01, C02, C03 |
| F02-2 | C04 |
| F02-3 | C05, C10 |
| F02-4 | C05, C06, C07 |
| X01 | C08, C09 |
