# F06: Avaliação 01

- **Data e hora:** 30/12/2026, das 09:45 às 09:52 (horário de Brasília)
- **Commit:** `c3741b36c64be133a80571fc80e6f4eda6f9d0c8`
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

Usei um clone limpo no commit acima, com a porta e o projeto padrão. `./bin/subir` terminou com código 0, a partir de um volume novo, e deixou `app`, `db` e `worker` saudáveis.

Os itens foram testados por HTTP, com scripts em Python fora do repositório. Cada sessão guarda os cookies e envia o `_token` tirado do HTML. O check-in é `POST /organizador/eventos/{id}/check-in` com o campo `codigo`, e a mensagem foi lida na página de gestão que abre em seguida. O clique duplo foi testado no Chrome 156, sem janela.

O banco foi consultado com `docker compose exec -T db psql -U catraca -d catraca -tAqc "..."`. As linhas de ingresso trazem código, status e `utilizado_em`, com `-` quando está vazio.

Os trechos abaixo são a saída dos scripts, resumida.

## Evidências

### C01: aprovado

Compra na vitrine com final 0001. Depois de confirmada, `POST /organizador/eventos/{id}/check-in` com o código:

```
302 Código FXNFUN64: Entrada liberada
banco: FXNFUN64|confirmed|2026-12-30 09:47:06
```

### C02: aprovado

O mesmo envio, repetido. O horário da entrada não mudou:

```
302 Código FXNFUN64: Ingresso já utilizado
linha do ingresso igual à de antes: True
```

### C03: aprovado

O mesmo `POST` no evento do C01. `6V9GRA39` é de outro evento do A, e `CXC64NG5` é de um evento do B, os dois confirmados:

```
'ZZZZZZZZ'  302 Código ZZZZZZZZ: Ingresso inválido para este evento
''          302 Código vazio: Ingresso inválido para este evento
'   '       302 Código vazio: Ingresso inválido para este evento
'6V9GRA39'  302 Código 6V9GRA39: Ingresso inválido para este evento
'CXC64NG5'  302 Código CXC64NG5: Ingresso inválido para este evento
ingressos utilizados no banco: 9 -> 9
6V9GRA39|confirmed|-    CXC64NG5|confirmed|-
```

Também deram a mesma mensagem: código com um caractere a menos ou a mais, `%`, `________`, `' OR 1=1 --`, texto com 5.000 letras, campo ausente e campo enviado como lista. Uma tag HTML apareceu como texto. Byte nulo e texto fora do UTF-8 voltaram com "Há um caractere inválido em um dos campos." Nenhum resultou em 500.

### C04: aprovado

Um ingresso pendente (final 0003) e um recusado (final 0002):

```
pendente  302 Código FU96CFEA: Ingresso não confirmado
recusado  302 Código ZADHX8J9: Ingresso não confirmado
banco:    FU96CFEA|pending|-    ZADHX8J9|declined|-

34 s depois da compra, já confirmado:
          302 Código FU96CFEA: Entrada liberada
banco:    FU96CFEA|confirmed|2026-12-30 09:47:22
```

### C05: aprovado

`POST /api/partner/events/{id}/purchases` e `GET /api/partner/tickets/{id}`, antes e depois do check-in:

```
202 {'ticketId': 'tkt_5rskjg0aazfr', 'code': 'K2E5QB2C', 'status': 'pending'}
check-in ainda pendente:  Código K2E5QB2C: Ingresso não confirmado
200 {..., 'status': 'confirmed', 'checkedIn': False}
check-in:                 Código K2E5QB2C: Entrada liberada
200 {..., 'status': 'confirmed', 'checkedIn': True}
check-in de novo:         Código K2E5QB2C: Ingresso já utilizado
```

### C06: aprovado

Os quatro ingressos do evento, antes e depois de `POST /organizador/eventos/{id}/cancelar`:

```
antes:  HE796XWV|confirmed|-  4MPGHR5B|confirmed|2026-12-30 09:46:56  MZJEWUES|declined|-  8R6JRD9P|pending|-
depois: HE796XWV|refunded|-   4MPGHR5B|refunded|2026-12-30 09:46:56   MZJEWUES|declined|-  8R6JRD9P|cancelled|-

gestão: [...] Situação: cancelado [...] Evento cancelado | campo de código na página: False
```

Os envios partiram de uma sessão que abriu a página antes do cancelamento:

```
confirmado  302 Código HE796XWV: Evento cancelado
utilizado   302 Código 4MPGHR5B: Evento cancelado
pendente    302 Código 8R6JRD9P: Evento cancelado
recusado    302 Código MZJEWUES: Evento cancelado
ingressos iguais aos de antes dos envios: True
```

Continuaram iguais depois do prazo de resposta do cartão lento.

### C07: aprovado

No evento cancelado do C06, pelo mesmo `POST`:

```
302 Código ZZZZZZZZ: Ingresso inválido para este evento
302 Código 6V9GRA39: Ingresso inválido para este evento   (confirmado em outro evento)
302 Código vazio: Ingresso inválido para este evento
ingressos dos dois eventos sem mudança
```

### C08: aprovado

```
'  6v9gra39  '         302 Código 6V9GRA39: Entrada liberada
'\ts8j9XXRG\n\xa0'     302 Código S8J9XXRG: Entrada liberada   (tabulação, quebra de linha e espaço rígido)
```

### C09: aprovado

20 sessões do organizador A, cada uma com o próprio cookie, enviaram o mesmo código juntas. Fiz as 5 rodadas do contrato e mais 3 em que uma transação segurou a linha do evento por 3 s, para os envios esperarem juntos:

| Rodada | Entrada liberada | Ingresso já utilizado | Respostas |
|---|---|---|---|
| 1 | 1 | 19 | 20 com 302 |
| 2 | 1 | 19 | 20 com 302 |
| 3 | 1 | 19 | 20 com 302 |
| 4 | 1 | 19 | 20 com 302 |
| 5 | 1 | 19 | 20 com 302 |
| 6, com espera | 1 | 19 | 20 com 302 |
| 7, com espera | 1 | 19 | 20 com 302 |
| 8, com espera | 1 | 19 | 20 com 302 |

Em todas, os 20 envios estavam em andamento quando o último saiu.

### C10: aprovado

`POST` com `6V9GRA39`, um código válido e ainda não usado do evento do A:

```
B             404
participante  403
visitante     302 http://localhost:8600/entrar
banco:        6V9GRA39|confirmed|-
```

Abrir a gestão deu as mesmas respostas. Sem `_token` válido responde 419, `GET` na rota responde 405, e evento inexistente ou com id malformado responde 404.

### C11: aprovado

`GET /organizador/eventos/{id}`:

```
rascunho   campo: False
publicado  campo: True, formulário para /organizador/eventos/evt_dgdyrjyslroz/check-in
```

O envio volta para a própria página de gestão. No Chrome, o campo aparece vazio e com o foco. Um envio direto para o rascunho deu "Ingresso inválido para este evento".

### C12: aprovado

```
$ ./bin/gates; echo rc=$?
OK (182 tests, 1285 assertions)
Gates OK
rc=0
```

### C13: aprovado

`GET` na gestão e na página de compra. As duas têm o script:

```
document.addEventListener('submit', (evento) => botoes(evento.target).forEach((botao) => botao.disabled = true));
```

Também testei o efeito no Chrome. Segurei a linha do evento para a resposta demorar e cliquei de novo 700 ms depois. Para comparar, repeti com o script impedido de agir:

| Página | Script | Botão no segundo clique | Envios | Resultado |
|---|---|---|---|---|
| gestão | ativo | desativado | 1 | Entrada liberada |
| gestão | impedido | ativo | 2 | Ingresso já utilizado |
| compra | ativo | desativado | 1 | 1 ingresso criado |
| compra | impedido | ativo | 2 | 2 ingressos criados |

Dois Enter seguidos no campo de código também geraram um envio só. Ao voltar pelo navegador, o botão estava ativo de novo.

## Outras verificações

- Em 6 rodadas, enviei 19 códigos diferentes junto com o cancelamento do evento. Duas tiveram entradas liberadas e recusadas na mesma rodada (12 e 7, 16 e 3). Nas outras quatro, todas as entradas saíram antes do cancelamento, então elas provam pouco sobre a disputa. Em todas, a mensagem de cada código bateu com o registro no banco, e nenhuma resposta foi 500.
- Dois envios do mesmo código ao mesmo tempo, pela mesma sessão, registraram uma entrada. A página aberta depois mostrou "Ingresso já utilizado". A spec já avisa que, nesse caso, uma mensagem pode se perder.
- No fim, os logs dos containers não tinham erro, exceção nem deadlock, e `failed_jobs` estava vazia.

## Problemas fora do contrato

Nenhum.
