# F07: Avaliação 01

- **Data e hora:** 30/12/2026, das 13:30 às 13:33 (horário de Brasília)
- **Commit:** `185aeb24c6021cfe9c1dfe2de1e924a989640cfb`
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

Usei um clone limpo no commit acima e um projeto próprio do Compose, na porta 8600. `./bin/subir` terminou com código 0, a partir de um volume novo, e deixou `app`, `db` e `worker` saudáveis.

Os itens foram testados por HTTP, com scripts em Python fora do repositório. Cada sessão guarda os cookies e envia o `_token` tirado do HTML. Os números foram lidos no HTML de `GET /organizador/eventos/{id}`, com a página aberta de novo a cada leitura. Não abri a tela em um navegador.

Os trechos abaixo são a saída dos scripts, resumida.

## Evidências

### C01: aprovado

`POST /organizador/eventos` com lotação 4, `GET` na gestão, `POST .../publicar` e `GET` de novo:

```
rascunho  Confirmados 0 | Pendentes 0 | Check-ins 0 | Vagas disponíveis 4 | Receita R$ 0,00 | Estornados 0
publicado Confirmados 0 | Pendentes 0 | Check-ins 0 | Vagas disponíveis 4 | Receita R$ 0,00 | Estornados 0
```

### C02: aprovado

Uma compra em `POST /eventos/{id}/comprar` e uma em `POST /api/partner/events/{id}/purchases`, a R$ 100,00. Depois, `PUT /organizador/eventos/{id}` com preço 150,00 e mais uma compra pela API:

```
antes da mudança Confirmados 2 | Pendentes 0 | Check-ins 0 | Vagas disponíveis 2 | Receita R$ 200,00 | Estornados 0
após mudar preço Confirmados 2 | Pendentes 0 | Check-ins 0 | Vagas disponíveis 2 | Receita R$ 200,00 | Estornados 0
final            Confirmados 3 | Pendentes 0 | Check-ins 0 | Vagas disponíveis 1 | Receita R$ 350,00 | Estornados 0
```

### C03: aprovado

Compra pela API com final 0004, no evento do C02. A recusa chegou 37 s depois:

```
antes  Confirmados 3 | Pendentes 1 | Check-ins 0 | Vagas disponíveis 0 | Receita R$ 350,00 | Estornados 0
depois Confirmados 3 | Pendentes 0 | Check-ins 0 | Vagas disponíveis 1 | Receita R$ 350,00 | Estornados 0
```

Enquanto estava pendente, outra compra recebeu 409.

### C04: aprovado

Compra pela API com final 0002, no mesmo evento:

```
durante Confirmados 3 | Pendentes 1 | Check-ins 0 | Vagas disponíveis 0 | Receita R$ 350,00 | Estornados 0
depois  Confirmados 3 | Pendentes 0 | Check-ins 0 | Vagas disponíveis 1 | Receita R$ 350,00 | Estornados 0
```

### C05: aprovado

`POST /organizador/eventos/{id}/check-in` duas vezes com o mesmo código:

```
Código UTBF7A9S: Entrada liberada
Confirmados 3 | Pendentes 0 | Check-ins 1 | Vagas disponíveis 1 | Receita R$ 350,00 | Estornados 0
Código UTBF7A9S: Ingresso já utilizado
Confirmados 3 | Pendentes 0 | Check-ins 1 | Vagas disponíveis 1 | Receita R$ 350,00 | Estornados 0
```

Um código inexistente também não mudou nenhum número.

### C06: aprovado

`GET /api/partner/events`, no evento do C02:

```
{'id': 'evt_kvxum315dtlb', 'name': 'Aval C02', 'startsAt': '2027-06-01T20:00:00-03:00', 'priceCents': 15000, 'availableSeats': 1}
```

O painel mostrava 1 vaga. Com a compra pendente do C03, os dois mostraram 0. Depois da recusa do C04, os dois voltaram a 1.

### C07: aprovado

Compra com final 0003 e, em seguida, com final 0001. Com a segunda confirmada, `POST /organizador/eventos/{id}/cancelar`:

```
antes: Confirmados 1 | Pendentes 1 | Check-ins 0 | Vagas disponíveis 8 | Receita R$ 80,00 | Estornados 0

0,1 s após cancelar, 3,2 s após a compra pendente:
Confirmados 0 | Pendentes 0 | Check-ins 0 | Vagas disponíveis 0 | Receita R$ 0,00 | Estornados 1
final 0001: 'status': 'refunded'   final 0003: 'status': 'cancelled'
na lista: None | nova compra 404 {"error":"event_not_available"}

43,0 s após cancelar, 46,1 s após a compra pendente:
Confirmados 0 | Pendentes 0 | Check-ins 0 | Vagas disponíveis 0 | Receita R$ 0,00 | Estornados 1
final 0001: 'status': 'refunded'   final 0003: 'status': 'cancelled'
na lista: None | nova compra 404 {"error":"event_not_available"}
```

### C08: aprovado

`POST /organizador/eventos/{id}/cancelar` no evento do C02, com uma entrada liberada:

```
Confirmados 0 | Pendentes 0 | Check-ins 0 | Vagas disponíveis 0 | Receita R$ 0,00 | Estornados 3
```

### C09: aprovado

30 compras simultâneas pela API, com lotação 5, enquanto 6 sessões do organizador A recarregavam a gestão sem parar. O contrato pede uma rodada e fiz 4, sempre com evento novo:

| Rodada | 202 | 409 | Leituras do painel | Leituras com soma 5 |
|---|---|---|---|---|
| 1 | 5 | 25 | 502 | 502 |
| 2 | 5 | 25 | 485 | 485 |
| 3 | 5 | 25 | 442 | 442 |
| 4 | 5 | 25 | 367 | 367 |

As leituras pegaram estados intermediários. Na rodada 2, em ordem de confirmados, pendentes e vagas:

```
('0','0','5'): 6, ('0','2','3'): 1, ('0','3','2'): 1, ('0','4','1'): 1, ('0','5','0'): 416,
('1','4','0'): 5, ('2','3','0'): 4, ('3','2','0'): 2, ('4','1','0'): 6, ('5','0','0'): 43
```

No fim das quatro:

```
Confirmados 5 | Pendentes 0 | Check-ins 0 | Vagas disponíveis 0 | Receita R$ 50,00 | Estornados 0
```

### C10: aprovado

Dois eventos do organizador A. No X, lotação 10 e duas vendas a R$ 20,00. No Y, lotação 7, uma venda a R$ 35,50 e uma entrada:

```
X Confirmados 2 | Pendentes 0 | Check-ins 0 | Vagas disponíveis 8 | Receita R$ 40,00 | Estornados 0
Y Confirmados 1 | Pendentes 0 | Check-ins 1 | Vagas disponíveis 6 | Receita R$ 35,50 | Estornados 0
```

Cancelar o Y não mudou nenhum número do X.

### C11: aprovado

`GET /organizador/eventos/{id}`, com os eventos do C10, um publicado e um cancelado. As respostas foram iguais para os dois:

```
B             404  Página não encontrada
participante  403  Acesso negado
visitante     302  http://localhost:8600/entrar
```

Procurei no corpo o nome do evento, os seis nomes do painel e a receita do X. Nada apareceu.

### C12: aprovado

Vendas confirmadas pela API:

```
3 x 450,00       -> Receita R$ 1.350,00
3 x 333,35       -> Receita R$ 1.000,05
1 x 999,99       -> Receita R$ 999,99
2 x 500,00       -> Receita R$ 1.000,00
1 x 0,01         -> Receita R$ 0,01
2 x 1000000,00   -> Receita R$ 2.000.000,00
30 x 1000000,00  -> Receita R$ 30.000.000,00
```

### C13: aprovado

```
$ ./bin/gates; echo rc=$?
OK (195 tests, 1360 assertions)
Gates OK
rc=0
```

## Outras verificações

- Com uma vaga ocupada, baixei a lotação para 1 e subi para 6. As vagas do painel foram para 0 e 5, iguais a `availableSeats`. A tentativa de lotação 0 não mudou nada.
- Compra com outro final de cartão, recusada, e compra com cartão inválido, 422, não mudaram os números.
- O mesmo código enviado por duas sessões ao mesmo tempo somou um check-in só.
- Li o painel 138 vezes durante 5 check-ins e o cancelamento de um evento com 20 confirmados. Toda leitura mostrou o estado de antes ou o de depois do cancelamento, nunca uma mistura dos dois.
- No fim, os logs dos containers não tinham erro, exceção nem deadlock, e `failed_jobs` estava vazia.

## Problemas fora do contrato

Nenhum.
