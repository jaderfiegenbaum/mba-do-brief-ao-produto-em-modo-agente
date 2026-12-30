# F03: Avaliação 01

- **Data e hora:** 30/12/2026, das 09:02 às 09:07 (horário de Brasília)
- **Commit:** `74e92dd7175759788829cccfd61d3633c492f04b`
- **Ferramenta:** Claude Code, em um subagente com contexto separado do da implementação
- **Modelo:** Opus 5.6 (`claude-opus-5-6`)
- **Contrato:** [contrato.md](../contrato.md)

## Veredito geral: aprovada

Os 17 itens passaram. Não encontrei problemas fora do contrato.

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
| C14 | aprovado |
| C15 | aprovado |
| C16 | aprovado |
| C17 | aprovado |

## Como foi feito

Usei um clone limpo no commit acima, com a porta 8600 e o projeto `catraca`. Não havia container nem volume do projeto antes. `./bin/subir` terminou com código 0 e deixou `app`, `db` e `worker` saudáveis.

Os itens foram testados por HTTP, com scripts em Python fora do repositório. Cada sessão guarda os cookies e envia o `_token` tirado do HTML. As compras são `POST /eventos/{id}/comprar` com o campo `cartao`. Os tempos são contados do envio da compra até a tela "Meus ingressos" mostrar o status novo, consultada a cada 0,1 s. O banco foi conferido assim:

```bash
docker compose exec -T db psql -U catraca -d catraca -tAqc "select count(*) from ingressos where evento_id='...'"
```

O script acusou uma falha no cartão vazio que era erro dele: ele procurava o valor enviado na tela, e um texto vazio sempre é encontrado. O produto respondeu certo, como mostra o C04.

Os trechos abaixo são a saída dos scripts, resumida.

## Evidências

### C01: aprovado

```
302 http://localhost:8600/meus-ingressos em 0.065s
{'nome': 'C01 Show', 'status': 'pendente', 'codigo': 'UFYTSZ3F', 'pago': 'R$ 100,00'}
confirmado em 3.42s
```

Em outras 25 compras espalhadas no tempo, com finais 0001, 0002 e 9999, a diferença entre `updated_at` e `created_at` no banco foi de 2,14 s a 3,26 s.

### C02: aprovado

O evento tinha 10 vagas.

```
final 0002: pendente, Vagas disponíveis: 9; recusado em 3.3s, Vagas disponíveis: 10
final 1234: pendente, Vagas disponíveis: 9; recusado em 3.2s, Vagas disponíveis: 10
```

### C03: aprovado

```
final 0003: compra 0.033s, Vagas disponíveis: 9, aos 20s pendente Vagas disponíveis: 9; confirmado em 33.0s, Vagas disponíveis: 9
final 0004: compra 0.034s, Vagas disponíveis: 9, aos 20s pendente Vagas disponíveis: 9; recusado em 35.56s, Vagas disponíveis: 10
```

As compras lentas respondidas até o fim dos testes levaram de 31,11 s a 37,46 s, segundo o banco.

### C04: aprovado

Nenhum caso criou ingresso. A contagem foi conferida depois de cada um.

```
vazio: 302 | Preencha o campo cartão.
15: 302 | O cartão precisa ter 16 dígitos, sem espaços.
17: 302 | O cartão precisa ter 16 dígitos, sem espaços.
letras: 302 | O cartão precisa ter 16 dígitos, sem espaços.
espaços: 302 | O cartão precisa ter 16 dígitos, sem espaços.
```

Também foram rejeitados com mensagem: só espaços, hífens, sinal, ponto decimal, quebra de linha, algarismos árabes e de largura dupla, byte nulo, campo ausente e campo enviado como lista. Sem o `_token`, a resposta é 419. Espaços só nas pontas são ignorados, e a compra é aceita.

### C05: aprovado

Lotação 2, uma compra com 0001 já confirmada e outra com 0003 pendente. Cada par traz a página do evento e a vitrine:

```
('Vagas disponíveis: 2', 'Vagas disponíveis: 2')
('Vagas disponíveis: 1', 'Vagas disponíveis: 1')
('Ingressos esgotados', 'Ingressos esgotados')
POST 302 -> página do evento: 'Ingressos esgotados C05 Lota ...'; ingressos 2
```

Com lotação 1 e final 0002, a vitrine foi de "Ingressos esgotados" para "Vagas disponíveis: 1" depois da recusa, e uma nova compra passou.

### C06: aprovado

30 contas com sessão e página já abertas, liberadas juntas por uma barreira. A mensagem foi lida na página para onde cada resposta levou.

```
rodada 1: ingressos 5, {(302, 'Ingressos esgotados'): 25, (302, 'Compra recebida'): 5}, 0.21s
rodada 2: ingressos 5, {(302, 'Compra recebida'): 5, (302, 'Ingressos esgotados'): 25}, 0.17s
rodada 3: ingressos 5, {(302, 'Ingressos esgotados'): 25, (302, 'Compra recebida'): 5}, 0.17s
rodada 4: ingressos 5, {(302, 'Ingressos esgotados'): 25, (302, 'Compra recebida'): 5}, 0.18s
rodada 5: ingressos 5, {(302, 'Ingressos esgotados'): 25, (302, 'Compra recebida'): 5}, 0.18s
```

Com 30 envios simultâneos da mesma sessão, também foram criados 5 ingressos.

### C07: aprovado

O participante A fez 2 compras e o B fez 4, nos mesmos dois eventos. Cada tela mostrou exatamente os códigos que o banco tem para aquele e-mail, com evento e status.

```
A: C07 Dois pendente 4MVQAP84 | C07 Um <b>x</b> pendente DX7Y5Z3Z
B: C07 Dois pendente NBBBKVBE | C07 Dois pendente KZCMBXEV | C07 Um <b>x</b> pendente DATRV276 | C07 Dois pendente 9SESG4J4
select count(*), count(distinct codigo) from ingressos  ->  121 121
```

O HTML no nome do evento aparece como texto. Em uma das compras do B enviei também `comprador_id`, `status`, `preco_centavos` e `id`, e todos foram ignorados.

### C08: aprovado

```
segunda confirmado em 3.5s, primeira pendente
com 20 compras lentas agendadas: confirmado em 3.44s
```

### C09: aprovado

`docker compose stop worker` logo após a compra, 10 segundos de espera e `docker compose start worker`:

```
após parar: pendente; 10s depois: pendente (worker exited)
confirmado 0.19s após ligar
```

Uma compra feita com o worker parado respondeu em 0,04 s e também foi confirmada quando ele voltou.

### C10: aprovado

Status mudado para `cancelled` no banco logo após a compra com 0003. Depois de 43 segundos:

```
{'nome': 'C10', 'status': 'cancelado', 'codigo': 'SJ7TCFTQ'}, banco cancelled, failed_jobs 0
```

### C11: aprovado

Usei cartões fáceis de achar, como `5123987612340001`, em compras aceitas, rejeitadas, sem vaga e sem login. Depois procurei o começo desses números e dos cartões do contrato em todo o banco (`pg_dump`), no conteúdo decodificado das 87 sessões, nos jobs, nos logs dos containers e nos arquivos do `app`. Nada foi encontrado, nem logo após as compras nem 5 segundos depois.

```
{'dump': [], 'sessoes(87)': [], 'jobs': [], 'logs(28758 bytes)': [], 'arquivos': ''}
```

O job leva só o id do ingresso e o resultado. Na sessão de um formulário que voltou com erro, `_old_input` traz só o `_token`.

### C12: aprovado

```
visitante: 'C12 ... Vagas disponíveis: 10 Entre na sua conta para comprar.'
  comprar 302 http://localhost:8600/entrar; meus-ingressos 302 http://localhost:8600/entrar
organizador: comprar 403; meus-ingressos 403; ingressos 0
```

As compras foram enviadas com `_token` válido, para o bloqueio não vir do CSRF.

### C13: aprovado

```
rascunho: POST 404, GET 404, ingressos 0
inexistente: POST 404, GET 404, ingressos 0
cancelado: POST 404, GET 404, ingressos 0
```

### C14: aprovado

Um ingresso com 0001 e outro com 0003, em um evento de lotação 3. Cada edição mandou também nome e preço novos. O banco mostra nome, lotação e preço:

```
lotação 1: 302 | A lotação não pode ser menor que as vagas já ocupadas (2). | banco C14|3|10000
lotação 2: 302 | Evento atualizado. | banco C14 mudou|2|12000
lotação 3: 302 | Evento atualizado. | banco C14 mudou|3|12000
```

### C15: aprovado

```
tela, do mais novo para o mais antigo: R$ 150,00 | R$ 100,00
banco, do mais antigo para o mais novo: 10000,15000
```

A tela mostrou os mesmos valores 6 segundos depois, já com a resposta do gateway.

### C16: aprovado

```
$ ./bin/gates
PASS   53 files
OK (114 tests, 654 assertions)
Gates OK
codigo=0
```

Para saber se o teste de compras simultâneas está nos gates e detecta o problema, retirei a trava em uma cópia descartável, com outro nome de projeto. Os gates falharam:

```
Tests\Feature\ComprasSimultaneasTest::test_trinta_compras_simultaneas_vendem_so_os_cinco_lugares
-    'comprou' => 5
+    'comprou' => 20
```

### C17: aprovado

```
$ ./bin/derrubar
 Container catraca-worker-1  Removed
 Container catraca-app-1  Removed
 Container catraca-db-1  Removed
codigo=0
$ docker ps -a --format '{{.Names}}' | grep -E '^catraca'
(nada)
```

A porta 8600 parou de responder. `./bin/subir` funcionou de novo e os ingressos continuavam no banco.

## Outros testes simultâneos

- 12 compras ao mesmo tempo que uma edição baixando a lotação de 12 para 6, em 6 rodadas. Em 4 a edição passou primeiro e foram vendidos 6. Em 2 ela foi recusada e foram vendidos 12. Nunca houve mais ingressos que lugares.
- Com a linha de um evento travada no banco por 3 segundos, a compra nele esperou 2,52 s, e a de outro evento respondeu em 0,03 s.

## Fora do contrato

Nenhum problema encontrado.

## O que não foi verificado

- As páginas foram conferidas pelo HTML, sem abrir em um navegador.
- A subida usou o cache de build do Docker. Não refiz a imagem do zero.
