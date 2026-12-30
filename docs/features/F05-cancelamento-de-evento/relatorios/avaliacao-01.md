# F05: Avaliação 01

- **Data e hora:** 30/12/2026, das 09:25 às 09:32 (horário de Brasília)
- **Commit:** `31490620d980093d8022068149d22fd481f5a1e7`
- **Ferramenta:** Claude Code, em um subagente com contexto separado do da implementação
- **Modelo:** Opus 5.6 (`claude-opus-5-6`)
- **Contrato:** [contrato.md](../contrato.md)

## Veredito geral: aprovada

Os 13 itens passaram. Não encontrei problemas fora do contrato.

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

Usei um clone limpo no commit acima, com `CATRACA_PROJETO=catraca-aval-f05` e `CATRACA_PORTA=8615`, porque outra avaliação rodava na mesma máquina. `./bin/subir` terminou com código 0 e deixou `app`, `db` e `worker` saudáveis.

Os itens foram testados por HTTP, com scripts em Python fora do repositório. Cada sessão guarda os cookies e envia o `_token` tirado do HTML. O cancelamento é `POST /organizador/eventos/{id}/cancelar` e a compra é `POST /eventos/{id}/comprar` com o campo `cartao`. O banco foi consultado com `docker compose exec -T db psql -U catraca -d catraca -tAqc "..."`.

Não usei navegador. A caixa de confirmação foi conferida só no HTML, onde ela vem com `required`.

Os trechos abaixo são a saída dos scripts, resumida. As linhas de ingresso trazem id, código, status, preço, `utilizado_em`, criação e última mudança.

## Evidências

### C01: aprovado

A página do evento publicado tem o aviso, a caixa e o botão. Depois do `POST /organizador/eventos/{id}/cancelar`:

```
302 http://localhost:8615/organizador/eventos/evt_1osdgabiouvw
O evento foi cancelado e os ingressos confirmados foram estornados. C01 Show Situação: cancelado [...] Evento cancelado
banco: evt_1osdgabiouvw|1|C01 Show|2027-06-01 20:00:00|Bar|50|10000|cancelado|...
```

### C02: aprovado

`POST /organizador/eventos/{id}/cancelar` em um rascunho. A tela dele também não mostra o formulário de cancelar.

```
302 http://localhost:8615/organizador/eventos/evt_nchqixtxbtjn
Só um evento publicado pode ser cancelado. C02 Rascunho Situação: rascunho
linha do evento no banco igual à de antes: True
```

O rascunho pôde ser publicado normalmente depois da recusa.

### C03: aprovado

O evento tinha dois ingressos estornados, um cancelado e um recusado. O único formulário na página é o de sair. Requisições diretas, comparando as linhas do banco antes e depois:

```
PUT  /organizador/eventos/{id}                 302 Evento cancelado não pode ser editado.  | evento igual True | ingressos iguais True
PUT  com campos vazios                         302 Evento cancelado não pode ser editado.  | evento igual True | ingressos iguais True
PUT  com situacao=publicado                    302 Evento cancelado não pode ser editado.  | evento igual True | ingressos iguais True
POST /organizador/eventos/{id}/publicar        302 Evento cancelado não pode ser publicado. | evento igual True | ingressos iguais True
POST /organizador/eventos/{id}/cancelar        302 Este evento já estava cancelado.        | evento igual True | ingressos iguais True
10 cancelamentos repetidos ao mesmo tempo      dez respostas 302                           | evento igual True | ingressos iguais True
```

### C04: aprovado

`GET /`, `GET /eventos/{id}` e `POST /eventos/{id}/comprar`, como visitante e como participante:

```
antes:  na vitrine True,  página 200 (visitante e participante); compra 302 /meus-ingressos
depois: na vitrine False, página 404 (visitante e participante)
compra depois com final 0001: 404
compra depois com final 0003: 404
ingressos do evento 1 -> 1, total no banco 9 -> 9
```

### C05: aprovado

Três compras no mesmo evento (0001, 0002 e 0003) e cancelamento com a última ainda pendente. A tela "Meus ingressos" já mostrava os status novos 0,10 s depois do início do cancelamento:

```
antes:  0003 pendente,  0002 recusado, 0001 confirmado
depois: 0003 cancelado, 0002 recusado, 0001 estornado

tkt_tdbttqkzgcc1|834Y5MZT|refunded|10000|-|09:27:04.530811|09:27:09.910854
tkt_aheavaabwkyf|XUSQP25K|declined|10000|-|09:27:04.576397|09:27:07.083949
tkt_vwujxelx1oyx|T2N5JSFV|cancelled|10000|-|09:27:09.622333|09:27:09.911436
```

### C06: aprovado

As respostas dos dois cartões lentos continuavam agendadas depois do cancelamento, para dali a 34 e 35 segundos. A consulta foi repetida 47 s depois das compras:

```
Meus ingressos: 0004 cancelado, 0003 cancelado, 0002 recusado, 0001 estornado
tkt_vwujxelx1oyx|T2N5JSFV|cancelled|10000|-|09:27:09.622333|09:27:09.911436   (0003)
tkt_rggqtctpugf4|ZKJB3Y49|cancelled|10000|-|09:27:09.737529|09:27:09.940776   (0004)
linhas iguais às de logo após o cancelamento: True
```

No fim da avaliação, a fila estava vazia e `failed_jobs` também.

### C07: aprovado

Com o comando `tinker` do contrato:

```
lotação 5, um 0001 e um 0003 comprados: antes 3, depois 0
lotação 5, sem vendas: depois 0
lotação 1, com a vaga ocupada: antes 0, depois 0
```

### C08: aprovado

Dois ingressos confirmados, um deles com `utilizado_em` preenchido por `update` no banco:

```
antes:  tkt_ymjcot1obucm|9SEB5QFS|confirmed|10000|2026-12-30 09:00:00|...
        tkt_eiyyjuqfakpp|ZVJR9JNR|confirmed|10000|-|...
depois: tkt_ymjcot1obucm|9SEB5QFS|refunded|10000|2026-12-30 09:00:00|...
        tkt_eiyyjuqfakpp|ZVJR9JNR|refunded|10000|-|...
```

### C09: aprovado

Fiz 24 rodadas, cada uma com evento novo e 30 compras simultâneas de 30 participantes, com os quatro finais de cartão. Só houve respostas 302 e 404, nenhuma 500.

Nas 12 primeiras, o cancelamento saiu depois das compras, com atraso de 0 a 220 ms, e o servidor atendeu todas as compras antes dele. **Nenhuma pegou a mistura.** Os 30 ingressos de cada uma terminaram cancelados, mas elas provam pouco sobre a disputa.

Nas outras 12, coloquei o cancelamento no meio da rajada. **11 das 12 tiveram compras dos dois lados:**

| Rodada | Compras aceitas | Compras com 404 | Em andamento junto com o cancelamento | Ingressos após 10 s |
|---|---|---|---|---|
| 1 | 0 | 30 | 22 | nenhum |
| 2 | 3 | 27 | 30 | 3 cancelados |
| 3 | 8 | 22 | 30 | 8 cancelados |
| 4 | 4 | 26 | 30 | 4 cancelados |
| 5 | 17 | 13 | 30 | 17 cancelados |
| 6 | 20 | 10 | 30 | 20 cancelados |
| 7 | 7 | 23 | 13 | 7 cancelados |
| 8 | 11 | 19 | 8 | 11 cancelados |
| 9 | 17 | 13 | 5 | 17 cancelados |
| 10 | 19 | 11 | 17 | 19 cancelados |
| 11 | 12 | 18 | 4 | 12 cancelados |
| 12 | 17 | 13 | 30 | 17 cancelados |

```
select count(*) from ingressos where status in('pending','confirmed') and evento_id='...'
0 nas 24 rodadas, 10 s depois
```

O número de ingressos sempre foi igual ao de compras aceitas. Nas 12 rodadas da tabela, consultei de novo depois de 45 s, já com as respostas dos cartões lentos, e nada mudou.

### C10: aprovado

Fiz 12 rodadas, cada uma com evento novo e 10 compras com final 0001. O cancelamento saía quando a tela mostrava a primeira compra confirmada, um pouco depois disso ou em um tempo fixo. **7 das 12 pegaram a mistura**, com respostas do gateway antes e depois do cancelamento:

| Rodada | Cancelou após | Estornados | Cancelados | Mistura |
|---|---|---|---|---|
| 1 | 3,10 s | 6 | 4 | sim |
| 2 | 2,55 s | 10 | 0 | não |
| 3 | 2,95 s | 7 | 3 | sim |
| 4 | 2,94 s | 4 | 6 | sim |
| 5 | 3,39 s | 3 | 7 | sim |
| 6 | 2,04 s | 0 | 10 | não |
| 7 | 2,34 s | 0 | 10 | não |
| 8 | 2,63 s | 0 | 10 | não |
| 9 | 2,40 s | 6 | 4 | sim |
| 10 | 3,02 s | 9 | 1 | sim |
| 11 | 3,00 s | 10 | 0 | não |
| 12 | 2,86 s | 6 | 4 | sim |

As contagens foram as mesmas logo após o cancelamento e 10 s depois, sem nenhum ingresso pendente ou confirmado.

### C11: aprovado

`POST /organizador/eventos/{id}/cancelar` em um evento publicado do A, com um ingresso confirmado:

```
B            404                                evento igual True, ingressos iguais True
participante 403                                evento igual True, ingressos iguais True
visitante    302 http://localhost:8615/entrar   evento igual True, ingressos iguais True
```

Outros casos: sem `_token` válido responde 419, `GET` na rota de cancelar responde 405 e id inexistente ou malformado responde 404.

### C12: aprovado

Dois eventos do A e um do B, cada um com um ingresso confirmado, um recusado e um pendente. Só o primeiro foi cancelado:

```
Um:   confirmed=1 declined=1 pending=1  ->  cancelled=1 declined=1 refunded=1
Dois: confirmed=1 declined=1 pending=1  ->  confirmed=1 declined=1 pending=1
Do B: confirmed=1 declined=1 pending=1  ->  confirmed=1 declined=1 pending=1
linhas do Dois e do B iguais às de antes: True
```

Depois de 40 s, os pendentes do Dois e do B foram confirmados pelo gateway, como deveriam, e o Dois continuou vendendo.

### C13: aprovado

```
$ ./bin/gates; echo rc=$?
OK (131 tests, 829 assertions)
Gates OK
rc=0
```

## Outras verificações

- Em 6 rodadas, enviei juntos uma edição, uma publicação, dois cancelamentos e uma compra do mesmo evento. Nenhuma resposta foi 500, e o evento sempre terminou cancelado, sem ingresso pendente ou confirmado.
- No fim, os logs de `app` e `worker` não tinham erro nem exceção, e o do banco não tinha erro nem deadlock.

## Problemas fora do contrato

Nenhum.
