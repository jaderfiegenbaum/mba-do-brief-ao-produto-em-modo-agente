# F04: Avaliação 01

- **Data e hora:** 30/12/2026, das 09:20 às 09:25 (horário de Brasília)
- **Commit:** `328fc2186bf5771fb46786996be1c461bf9f041f`
- **Ferramenta:** Claude Code, em um subagente com contexto separado do da implementação
- **Modelo:** Opus 5.6 (`claude-opus-5-6`)
- **Contrato:** [contrato.md](../contrato.md)

## Veredito geral: reprovada

11 dos 13 itens passaram. C07 e C12 reprovaram em ids fora do formato: um deles gera erro 500, e outros recebem uma página HTML com 400 no lugar do erro em JSON. O uso normal da API funciona, incluindo as compras simultâneas.

| Item | Veredito |
|---|---|
| C01 | aprovado |
| C02 | aprovado |
| C03 | aprovado |
| C04 | aprovado |
| C05 | aprovado |
| C06 | aprovado |
| C07 | **reprovado** |
| C08 | aprovado |
| C09 | aprovado |
| C10 | aprovado |
| C11 | aprovado |
| C12 | **reprovado** |
| C13 | aprovado |

## Como foi feito

Usei um clone limpo no commit acima, com `CATRACA_PROJETO=catraca-aval-f04` e `CATRACA_PORTA=8614`, porque outra feature estava em trabalho na mesma máquina. `./bin/subir` terminou com código 0 e deixou `app`, `db` e `worker` saudáveis.

Os itens foram testados por HTTP, com scripts em Python fora do repositório. Os eventos foram criados e publicados pela área do organizador. O banco só foi alterado em C04, C10 (status extras) e C11, e consultado para contar ingressos. Os trechos abaixo são a saída real, resumida. Nos comandos, `$API` é `http://localhost:8614` e `$K` é `X-Api-Key: catraca-parceiro-local`.

## Evidências

### C01: aprovado

Seis chamadas (listagem, consulta e quatro compras: corpo válido, corpo quebrado, evento inexistente e id fora do formato com corpo quebrado), cada uma sem chave, com chave vazia e com chave errada. Testei também a chave em maiúsculas, com um caractere a menos, com um a mais, com acento e enviada na URL.

```
sem GET /api/partner/events 401 {"error":"unauthorized"}
vazia GET /api/partner/tickets/x 401 {"error":"unauthorized"}
errada POST /api/partner/events/naoexiste/purchases corpo={ 401 {"error":"unauthorized"}
ingressos criados 0
```

Os endereços com id que não é UTF-8 respondem 400 também sem chave. Isso está descrito em C07.

### C02: aprovado

`curl -H "$K" $API/api/partner/events`

```
200 application/json
{"id":"evt_aynbpf0agazk","name":"C02 A\u00e7\u00e3o \"\u00e7\"","startsAt":"2027-12-05T21:00:00-03:00","priceCents":10000,"availableSeats":2}
```

O evento foi criado para 05/12/2027 às 21:00. A lista sem eventos responde `[]`, e a ordem é a do início.

### C03: aprovado

```
rascunho fora da lista; compra 404 {"error":"event_not_available"}; nenhum ingresso
publicado {'name': 'C03', 'priceCents': 10000, 'availableSeats': 2}; compra 202
```

### C04: aprovado

Mudei a situação com `update eventos set situacao='cancelado' where id='...'`.

```
antes, aparece; cancelado fora da lista
compra 404 {"error":"event_not_available"}; nenhum ingresso
```

### C05: aprovado

```
202 {"ticketId":"tkt_uin00a91cnls","code":"VTUNTUMN","status":"pending"} 0.030s; confirmed em 2.74s
202 {"ticketId":"tkt_7wojv94udtmv","code":"XKPTPE9Z","status":"pending"} 0.032s; confirmed em 2.84s
```

Foram 5 compras, confirmadas de 2,74 s a 2,86 s depois. A consulta logo após cada compra mostrou `pending`. Com final 0002, o ingresso ficou `declined`.

### C06: aprovado

Todos os casos do contrato responderam `422 {"error":"invalid_request"}`: sem corpo, JSON quebrado, sem cada campo, e-mail mal formado e cartão `123`, de 17 dígitos, com letras e como número. A contagem no banco não subiu com nenhum deles.

```
sem corpo 422 {"error":"invalid_request"}
json quebrado 422 {"error":"invalid_request"}
sem cartao 422 {"error":"invalid_request"}
cartao numero 422 {"error":"invalid_request"}
```

Deram o mesmo resultado: corpo `null`, `[]`, `{}`, número, texto e lista; campos nulos, vazios ou de outro tipo; e-mail longo demais, com byte nulo ou fora do UTF-8; cartão de 15 dígitos, com espaços no meio, com sinal e com algarismos de largura dupla; e dados enviados como formulário ou na URL.

Cinco casos extras foram aceitos com 202, porque o sistema remove espaços, quebras de linha e byte nulo das pontas antes de validar: e-mail com quebra de linha no fim e cartão com espaço antes, espaço depois, quebra de linha ou byte nulo no fim. Não contei como falha: o contrato não cita esses casos, a vitrine também aceita o cartão assim, e o e-mail gravado fica limpo.

### C07: reprovado

A ordem está certa para ids comuns:

```
corpo invalido, evt_aaaaaaaaaaaa: 422 {"error":"invalid_request"}
corpo invalido, evento esgotado:  422 {"error":"invalid_request"}
corpo valido, evento esgotado:    409 {"error":"sold_out"}
corpo valido, evt_aaaaaaaaaaaa:   404 {"error":"event_not_available"}
corpo valido, abc:                404 {"error":"event_not_available"}
```

Também passaram ids com barra, espaço, acento, emoji, byte nulo, aspas, maiúsculas e 3.000 caracteres. Mas estes ids falham, sempre do mesmo jeito, com corpo válido ou inválido:

| Id | Esperado | Recebido |
|---|---|---|
| vazio (`/events//purchases`) | 422 ou 404 em JSON | `500 {"message": "Server Error"}` |
| que não é UTF-8 (`%FF`, `abc%C3`) | 422 ou 404 em JSON | `400`, com uma página HTML |
| `%2F` e `..%2f..` | 422 ou 404 em JSON | `400 invalid request path`, em texto |

```bash
curl -i -H "$K" -H 'Content-Type: application/json' \
  -d '{"buyerEmail":"a@b.com","cardNumber":"4000000000000001"}' \
  $API/api/partner/events//purchases
```

```
HTTP 500
{
    "message": "Server Error"
}
```

O log do `app` mostra a causa do 500:

```
Too few arguments to function App\Http\Controllers\ParceiroController::comprar(), 2 passed [...] and exactly 3 expected
```

O id vazio é o caso mais importante, porque basta o parceiro montar o endereço com uma variável vazia. O contrato pede 404 com `event_not_available` para id fora do formato, e a spec diz que isso vale para "um id em qualquer formato". Sem chave, o id vazio responde 401, mas os outros dois tipos respondem 400.

### C08: aprovado

```
202 {"ticketId":"tkt_qlri6v6vb1wb","code":"5KAMBMTS","status":"pending"} 0.025s
pendente: availableSeats 0; compra 409 {"error":"sold_out"}
pagina do evento e inicial mostram Ingressos esgotados
aos 28s: pending, 0 vagas; respondeu em 36.3s
aos 45s {"ticketId":"tkt_qlri6v6vb1wb","code":"5KAMBMTS","eventId":"evt_3c2d9r6dncyl","status":"declined","checkedIn":false}
availableSeats 1; nova compra 202
```

### C09: aprovado

30 threads liberadas ao mesmo tempo, em um evento novo por rodada.

```
rodada 1: 202=5 409=25 status=5 confirmed vagas=0 no banco=5 mais lenta=0.20s
rodada 2: 202=5 409=25 status=5 confirmed vagas=0 no banco=5 mais lenta=0.17s
rodada 3: 202=5 409=25 status=5 confirmed vagas=0 no banco=5 mais lenta=0.16s
rodada 4: 202=5 409=25 status=5 confirmed vagas=0 no banco=5 mais lenta=0.15s
rodada 5: 202=5 409=25 status=5 confirmed vagas=0 no banco=5 mais lenta=0.18s
```

Com 5 compras pela vitrine e 15 pela API ao mesmo tempo, em outro evento de 5 lugares, o banco também ficou com 5 ingressos.

### C10: aprovado

```
vitrine 200 {"ticketId":"tkt_w3rmwgffemyv","code":"B4UP2Z4D","eventId":"evt_23my8ucssfmj","status":"confirmed","checkedIn":false}
vitrine B4UP2Z4D em Meus ingressos: True
API 200 {"ticketId":"tkt_a8bewhtygwvz","code":"RSJM5GDR","eventId":"evt_23my8ucssfmj","status":"confirmed","checkedIn":false}
```

O ingresso da API tem o mesmo código devolvido na compra e não aparece em "Meus ingressos" do participante. Com o status mudado no banco, a consulta mostrou `cancelled` e `refunded`.

### C11: aprovado

Usei `update ingressos set utilizado_em=now() where id='...'` nos dois ingressos do C10.

```
200 {"ticketId":"tkt_w3rmwgffemyv","code":"B4UP2Z4D","eventId":"evt_23my8ucssfmj","status":"confirmed","checkedIn":true}
200 {"ticketId":"tkt_a8bewhtygwvz","code":"RSJM5GDR","eventId":"evt_23my8ucssfmj","status":"confirmed","checkedIn":true}
```

### C12: reprovado

O ingresso inexistente e quase todos os ids fora do formato (`abc`, `1`, com barra, espaço, acento, emoji, byte nulo e 3.000 caracteres) respondem certo:

```
tkt_aaaaaaaaaaaa 404 {"error":"ticket_not_found"}
abc 404 {"error":"ticket_not_found"}
```

Já os ids que não são UTF-8 não recebem `ticket_not_found`:

```
curl -i -H "$K" $API/api/partner/tickets/%FF
400 text/html; charset=utf-8
<!DOCTYPE html>
<html lang="en"> [...] <title>An Error Occurred: Bad Request</title>
```

O mesmo acontece com `abc%C3`. O id `%2F` responde `400 invalid request path`, em texto. A spec diz que a resposta é 404 com `ticket_not_found` "em qualquer formato de id". É um caso raro, e um parceiro que usa os ids recebidos da API não chega nele.

### C13: aprovado

`./bin/gates` em um clone limpo:

```
PASS   .......................................................... 58 files
OK (143 tests, 828 assertions)
Gates OK
rc=0
```

## README

Rodei os dois comandos `curl` do README, trocando só a porta 8600 por 8614. A listagem respondeu 200, a compra respondeu 202, e a consulta 5 segundos depois mostrou `confirmed`. O endereço com `/api/partner` está certo. Com `PARCEIRO_API_KEY=outra-chave`, a chave nova respondeu 200 e a padrão respondeu 401. Com a variável vazia, vale a chave padrão, e a chave vazia continua recusada.

## Problemas fora do contrato

- **Corpo acima de 8 MB responde 200.** Uma compra com 9 MB devolve status 200 e uma página HTML com o aviso `PHP Request Startup: POST Content-Length of 9000068 bytes exceeds the limit`. Nenhum ingresso é criado, mas o parceiro recebe um código de sucesso. Acontece com e sem chave. Com 7 MB, a resposta é normal.

## O que não foi verificado

- A porta padrão 8600 não foi usada. Todos os testes foram na 8614.
- O cancelamento foi simulado no banco, como o contrato pede, porque a F05 está em outra branch.

## Limpeza

Containers, rede, volume, imagens e a pasta temporária desta avaliação foram removidos. Os outros projetos da máquina não foram tocados.
