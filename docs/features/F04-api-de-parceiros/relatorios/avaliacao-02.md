# F04: Avaliação 02

- **Data e hora:** 30/12/2026, das 09:31 às 09:36 (horário de Brasília)
- **Commit:** `38ab677dabc68308ff16f2860e798f6d2f7531c9`
- **Ferramenta:** Claude Code, em um subagente com contexto separado do da implementação
- **Modelo:** Opus 5.6 (`claude-opus-5-6`)
- **Contrato:** [contrato.md](../contrato.md)

## Veredito geral: aprovada

Os 13 itens passaram, incluindo C07 e C12, reprovados na [avaliação 01](avaliacao-01.md). O corpo acima de 8 MB, que respondia 200, agora recebe erro.

Esse resultado considera o contrato atual, que depois da avaliação 01 deixou de fora os endereços recusados pelo servidor web. Eles continuam recebendo 400 em texto. **A limitação é maior do que a spec afirma**, como mostra a seção [Limitação dos endereços](#limitação-dos-endereços).

| Item | Veredito |
|---|---|
| C01 | aprovado |
| C02 | aprovado |
| C03 | aprovado |
| C04 | aprovado |
| C05 | aprovado |
| C06 | aprovado |
| C07 | aprovado |
| C08 | aprovado |
| C09 | aprovado |
| C10 | aprovado |
| C11 | aprovado |
| C12 | aprovado |
| C13 | aprovado |

## Como foi feito

Usei um clone limpo no commit acima, com `CATRACA_PROJETO=catraca-aval-f04` e `CATRACA_PORTA=8614`, porque outra feature estava em avaliação na mesma máquina. `./bin/subir` terminou com código 0 e deixou `app`, `db` e `worker` saudáveis.

Testei todos os itens de novo, por HTTP, com scripts em Python e `curl`. Os eventos foram criados e publicados pela área do organizador. O banco só foi alterado em C04 e C11, e consultado para contar ingressos e achar ids. Os trechos são a saída real, resumida. Nos comandos, `$API` é `http://localhost:8614` e `$K` é `X-Api-Key: catraca-parceiro-local`.

## Evidências

### C01: aprovado

Foram 78 chamadas: as três rotas, com ids comuns, vazios e `%FF`, e compras com corpo válido e quebrado. Cada uma foi feita sem chave, com chave vazia, errada, em maiúsculas, com um caractere a menos e com um a mais. Todas responderam 401.

```
sem GET /events 401 {"error":"unauthorized"}
vazia GET /tickets/%FF 401 {"error":"unauthorized"}
errada POST /events//purchases { 401 {"error":"unauthorized"}
chamadas 78 erradas 0; ingressos criados 0
```

A chave enviada na URL também é recusada.

### C02: aprovado

`curl -H "$K" $API/api/partner/events`

```
200 {"id": "evt_im89faadhdvw", "name": "C02 Ação \"ç\"", "startsAt": "2027-12-05T21:00:00-03:00", "priceCents": 10000, "availableSeats": 2}
```

O evento foi criado para 05/12/2027 às 21:00. Sem eventos, a resposta é `[]`. A ordem é a do início, e um evento de R$ 0,01 sai com `priceCents` 1.

### C03: aprovado

```
rascunho fora da lista; compra 404 {"error":"event_not_available"}; criados 0
publicado {'name': 'C03', 'priceCents': 10000, 'availableSeats': 2}; compra 202
```

### C04: aprovado

Usei `update eventos set situacao='cancelado' where id='...'`.

```
antes, aparece; cancelado fora da lista
compra 404 {"error":"event_not_available"}; corpo ruim 422 {"error":"invalid_request"}; criados 0
```

### C05: aprovado

```
202 {"ticketId":"tkt_zvqcnxzq3uk4","code":"F37N5ZK7","status":"pending"} 0.025s, confirmed em 2.64s
202 {"ticketId":"tkt_66fiqug7zlc7","code":"MXAH483S","status":"pending"} 0.036s, confirmed em 3.06s
```

Foram 5 compras, confirmadas de 2,64 s a 3,06 s depois. A consulta logo após cada uma mostrou `pending`. Com final 0002, o ingresso ficou `declined`.

### C06: aprovado

Foram 34 corpos inválidos, com todos os casos do contrato, e todos responderam 422 sem criar ingresso.

```
sem corpo 422 {"error":"invalid_request"}
quebrado 422 {"error":"invalid_request"}
sem email 422 {"error":"invalid_request"}
cartao '40000000000000011' 422 {"error":"invalid_request"}
cartao 4000000000000001 422 {"error":"invalid_request"}
```

Além do contrato, testei campos nulos, vazios e de outro tipo, cartão de 15 dígitos, com espaços, com sinal e com algarismos de largura dupla, e-mail longo demais e com byte nulo, e corpos `null`, `[]`, número, texto e fora do UTF-8. Dados enviados como formulário ou na URL também dão 422.

### C07: aprovado

```
corpo inválido, evt_aaaaaaaaaaaa  422 {"error":"invalid_request"}
corpo inválido, evento esgotado   422 {"error":"invalid_request"}
corpo válido, evento esgotado     409 {"error":"sold_out"}
```

Os casos que reprovaram na avaliação 01 agora passam:

| Id | Corpo válido | Corpo inválido |
|---|---|---|
| `evt_aaaaaaaaaaaa` e `abc` | 404 `event_not_available` | 422 `invalid_request` |
| vazio (`/events//purchases`) | 404 `event_not_available` | 422 `invalid_request` |
| `%FF` e `abc%C3` | 404 `event_not_available` | 422 `invalid_request` |

Também passaram um id real seguido de `%FF` ou `%00`, `a%2Fb`, `%FF%2Fa`, `%C0%AF`, acento, emoji, `a.php`, `.env`, 3.000 caracteres e `.` ou `..` escritos sem codificação. Nenhum criou ingresso. As exceções estão em [Limitação dos endereços](#limitação-dos-endereços).

### C08: aprovado

```
202 {"ticketId":"tkt_all8pwtyabou","code":"PDXDNVCY","status":"pending"} 0.032s
pendente: vagas 0; compra 409 {"error":"sold_out"}
página do evento e inicial mostram "Ingressos esgotados"
aos 27s: pending, 0 vagas; gateway respondeu em 31.8s
aos 45s: declined, 1 vaga, vitrine sem "Ingressos esgotados"; nova compra 202
```

### C09: aprovado

30 threads liberadas ao mesmo tempo, em um evento novo por rodada. Os 409 trazem `{"error":"sold_out"}`.

```
rodada 1 202=5 409=25 {'confirmed': 5} vagas 0 banco 5
rodada 2 202=5 409=25 {'confirmed': 5} vagas 0 banco 5
rodada 3 202=5 409=25 {'confirmed': 5} vagas 0 banco 5
rodada 4 202=5 409=25 {'confirmed': 5} vagas 0 banco 5
rodada 5 202=5 409=25 {'confirmed': 5} vagas 0 banco 5
```

A resposta mais lenta levou 0,16 s. Com 15 compras pela API e 5 pela vitrine ao mesmo tempo, em outro evento de 5 lugares, o banco também ficou com 5 ingressos.

### C10: aprovado

```
vitrine 200 {"ticketId":"tkt_ypiedilh0puu","code":"GKRJ7EBJ","eventId":"evt_piqaice5f3kg","status":"confirmed","checkedIn":false}
código GKRJ7EBJ em Meus ingressos: True
api 200 {"ticketId":"tkt_fgojf3jbu4dh","code":"8RZSQK46","eventId":"evt_piqaice5f3kg","status":"confirmed","checkedIn":false}
```

O código do ingresso da API é o mesmo devolvido na compra.

### C11: aprovado

Usei `update ingressos set utilizado_em=now() where id='...'` no ingresso da vitrine.

```
200 {"ticketId":"tkt_ypiedilh0puu","code":"GKRJ7EBJ","eventId":"evt_piqaice5f3kg","status":"confirmed","checkedIn":true}
```

O outro ingresso do mesmo evento continuou com `checkedIn` falso.

### C12: aprovado

`curl -H "$K" $API/api/partner/tickets/<id>`

```
tkt_aaaaaaaaaaaa  404 {"error":"ticket_not_found"}
abc               404 {"error":"ticket_not_found"}
vazio             404 {"error":"ticket_not_found"}
%FF               404 {"error":"ticket_not_found"}
abc%C3            404 {"error":"ticket_not_found"}
```

Um ingresso real seguido de `%FF` ou `%00` também não é encontrado, como deve ser.

### C13: aprovado

`./bin/gates`

```
PASS   .......................................................... 60 files
OK (145 tests, 882 assertions)
Gates OK
rc=0
```

## Limitação dos endereços

O que a spec descreve acontece de fato. Os endereços com partes codificadas que formam `//`, `.` ou `..` respondem `400 invalid request path`, em texto, com ou sem chave:

| Id | Compra | Consulta |
|---|---|---|
| `%2F`, `%2Fa`, `a%2F%2Fb` | 400 | 400 |
| `%2e`, `%2e%2e`, `.%2e`, `..%2f..`, `a%2F..%2Fb` | 400 | 400 |
| `a%2F` | 400 | 404 `ticket_not_found` |

O `a%2F` só falha na compra porque ali a barra decodificada encontra a barra de `/purchases`. Isso cabe no texto da spec.

A limitação é maior do que o texto em três pontos:

1. **`%` mal formado.** Ids como `%`, `100%`, `%zz`, `%F` e `a%u0041` também recebem 400 em texto antes do PHP, com ou sem chave. A mensagem é outra, `400 Bad Request`. A spec não cita esse caso. Ele acontece quando alguém põe um texto com `%` no endereço sem codificar.
2. **Endereço enorme.** Um id de 2 milhões de caracteres responde `431 Request Header Fields Too Large`, em texto. Com 9.000 caracteres, o erro da API sai certo. Não medi o limite exato.
3. **Não vale só para o id.** O mesmo 400 aparece em outras partes do endereço, como `/api/partner%2F%2Fevents`, e na vitrine, como `/eventos/%2F`. Depois do `?`, `%2F%2F` e `%zz` não causam problema.

```
curl -i -H "$K" $API/api/partner/tickets/%zz

HTTP/1.1 400 Bad Request
Content-Type: text/plain; charset=utf-8
Connection: close

400 Bad Request
```

Isso não reprova C07 e C12: o contrato deixa de fora os endereços que o servidor web recusa antes do PHP, e os exemplos que ele exige passaram. O motivo dado na spec também vale para esses casos, porque um id recebido da API nunca tem `%`. Só falta a spec citar o `%` mal formado e o endereço enorme.

## Corpo acima de 8 MB

Na API, o problema da avaliação 01 foi resolvido. Nenhuma das respostas de erro criou ingresso.

| Tamanho | Chave certa | Chave errada ou sem chave |
|---|---|---|
| 7.000.000 e 8.388.608 bytes (o limite) | 202 | 401 `unauthorized` |
| 8.388.609, 9.000.000 e 30.000.000 bytes | 422 `invalid_request` | 401 `unauthorized` |

Com 9 MB e id inexistente, vazio ou `%FF`, a ordem se mantém: 401 sem chave e 422 com chave.

Nos formulários da vitrine (compra, cadastro e login) e no de criar evento, 9 MB respondem 413, sem aviso do PHP na página. A compra com 8.388.609 bytes também dá 413, e com 7 MB funciona. A sessão continua valendo depois do erro. O aviso do PHP agora só aparece no log.

## README

Rodei os comandos `curl` do README, trocando só a porta: a listagem respondeu 200, a compra 202, e a consulta 5 segundos depois mostrou `confirmed`. Com `PARCEIRO_API_KEY=outra-chave`, a chave nova respondeu 200 e a padrão 401.

## Problemas fora do contrato

Nenhum impede o uso da API.

- **Corpo grande sem tamanho declarado é aceito.** Uma compra válida de 9 MB enviada com `Transfer-Encoding: chunked` responde 202 e cria o ingresso, em vez de 422. A compra é válida, então não há dado errado, mas o limite de 8 MB não vale nesse caso.
- **Página de 413 em inglês.** O formulário grande demais mostra "Oops! An Error Occurred", a página padrão do Laravel, enquanto o resto do produto está em português. Uma pessoa dificilmente chega nela.
- **Rotas que não existem usam o formato do Laravel.** `GET /api/partner/events/abc/purchases` responde 405 com `message`, e não com `error`. A spec diz que todas as respostas de erro têm só `error`, mas trata das três rotas.

## O que não foi verificado

- A porta padrão 8600 não foi usada. Todos os testes foram na 8614.
- O cancelamento foi simulado no banco, como o contrato pede, porque a F05 está em outra branch.
- O tamanho exato em que o endereço passa a receber 431.

## Limpeza

Containers, redes, volumes, imagens e a pasta temporária desta avaliação foram removidos. Os outros projetos da máquina não foram tocados.
