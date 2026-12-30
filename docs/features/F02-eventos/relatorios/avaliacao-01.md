# F02: Avaliação 01

- **Data e hora:** 30/12/2026, das 08:45 às 08:49 (horário de Brasília)
- **Commit:** `0b7560c663e745f76f434d8a671915f477ae0ac7`
- **Ferramenta:** Claude Code, em um subagente com contexto separado do da implementação
- **Modelo:** Opus 5.6 (`claude-opus-5-6`)
- **Contrato:** [contrato.md](../contrato.md)

## Veredito geral: aprovada

Os onze itens passaram. Há uma observação fora do contrato: um rascunho cuja data já passou ainda pode ser publicado.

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

## Como foi feito

Usei um clone limpo no commit acima, com a porta 8600 e o projeto `catraca`. Não havia container nem volume do projeto antes. `./bin/subir` terminou com código 0, usando o cache de build do Docker.

Os itens foram testados por HTTP, com um script em Python fora do repositório. Cada sessão guarda os cookies e envia o `_token` tirado do HTML. A edição é um `POST` com `_method=PUT`. Depois de cada tentativa, o evento ou a contagem foi conferido no banco:

```bash
docker compose exec -T db psql -U catraca -d catraca -tAqc 'select count(*) from eventos'
```

Rodei o script duas vezes. Na primeira, ele acusou falha nos campos vazios porque a minha checagem não reconhecia a mensagem "Preencha o campo ...". O produto já respondia certo. Corrigi a checagem e repeti tudo: nenhuma falha.

Os trechos abaixo vêm da saída da primeira rodada, resumidos. Cada linha traz o caso, o código HTTP e a mensagem da tela. As linhas com `|` são do banco, nesta ordem: nome, início, local, lotação, preço em centavos, situação e organizador.

## Evidências

### C01: aprovado

`POST /organizador/eventos` como organizador A, com lotação 2, preço `100,00` e início em 30/01/2027:

```
302 -> /organizador/eventos/evt_hfgjpshkxxv7
Evento criado como rascunho. Show Alfa Situação: rascunho Início: 30/01/2027 08:46 Local: Bar Um Lotação: 2 Preço: R$ 100,00
Show Alfa|2027-01-30 08:46:00|Bar Um|2|10000|rascunho|1
```

### C02: aprovado

Os mesmos dados, com um campo inválido por vez. A contagem de eventos não mudou em nenhum caso.

```
ontem 302 | O campo início precisa ser uma data no futuro.
minuto atual 302 | O campo início precisa ser uma data no futuro.
lotacao '0' 302 | O campo lotação precisa ficar entre 1 e 100000.
lotacao '1.5' 302 | O campo lotação precisa ser um número inteiro.
lotacao '1,5' 302 | O campo lotação precisa ser um número inteiro.
preco '0' 302 | O preço precisa ficar entre R$ 0,01 e R$ 1.000.000,00.
preco '-10' 302 | Informe um preço válido, como 100,00.
preco 'abc' 302 | Informe um preço válido, como 100,00.
nome vazio 302 | Preencha o campo nome.
inicio vazio 302 | Preencha o campo início.
local vazio 302 | Preencha o campo local.
lotacao vazio 302 | Preencha o campo lotação.
preco vazio 302 | Preencha o campo preço.
```

Também foram recusados com mensagem: 30 de fevereiro, data em texto, lotação `-1`, `1e2` e `100001`, preços `0,00`, `10,5`, `10,999`, `1.000`, `1,000.00`, `1000000,01` e `R$ 100`, campos só com espaços, ausentes ou enviados como lista, nome e local com 151 caracteres e nome com byte nulo. O formulário voltou com o que foi digitado.

### C03: aprovado

Valor enviado, centavos no banco e preço na gestão:

```
'100' 10000 R$ 100,00
'100,00' 10000 R$ 100,00
'100.00' 10000 R$ 100,00
'1.000,00' 100000 R$ 1.000,00
'0,01' 1 R$ 0,01
'19,99' 1999 R$ 19,99
'1.000.000,00' 100000000 R$ 1.000.000,00
```

### C04: aprovado

Repeti todos os casos do C02 com `PUT /organizador/eventos/{id}`, em um rascunho e em um evento publicado. As mensagens foram as mesmas, e a linha do evento no banco ficou igual depois de cada tentativa.

```
rascunho, ontem 302 | O campo início precisa ser uma data no futuro.
rascunho, lotacao '0' 302 | O campo lotação precisa ficar entre 1 e 100000.
publicado, preco '0' 302 | O preço precisa ficar entre R$ 0,01 e R$ 1.000.000,00.
publicado, local vazio 302 | Preencha o campo local.
```

### C05: aprovado

Sem login, com o evento em rascunho: `GET /` não traz o nome, e `GET /eventos/{id}` responde 404. Depois de `POST /organizador/eventos/{id}/publicar`:

```
302 -> gestão: "Evento publicado."
GET /              Vitrine Cinco 30/01/2027 08:46, Clube Cinco R$ 77,50
GET /eventos/{id}  200, com os mesmos dados
```

Publicar de novo mostrou "Este evento já estava publicado." e não mudou nada.

### C06: aprovado

`PUT` com os cinco campos novos no evento publicado, seguido de nova leitura da gestão, da vitrine e da página pública. As três mostraram os dados novos, sem o nome antigo.

```
Nome Novo <script>x</script>|2027-02-28 08:46:00|Local Novo & Cia|55|123456|publicado|1
links de gestão diferentes na lista: 18, para 18 eventos no banco
```

O HTML do nome aparece como texto e não é executado. `situacao` e `organizador_id` enviados na edição foram ignorados. Os outros eventos não mudaram.

### C07: aprovado

Testei um evento que estava publicado e um que era rascunho, com `situacao` alterada para `cancelado` no banco:

```
editar 302 | Evento cancelado não pode ser editado.
publicar 302 | Evento cancelado não pode ser publicado.
```

A linha no banco não mudou. O evento saiu da vitrine, a página pública responde 404 e a gestão não mostra mais os formulários.

Testei também a corrida: uma transação no banco cancelou o evento e segurou a linha por 3 s, enquanto chegava a edição ou a publicação. Nos dois casos a requisição esperou e foi recusada:

```
editar durante cancelamento 302 esperou 2.1s Trava|2027-01-30 08:46:00|Bar Um|2|10000|cancelado|1
publicar durante cancelamento 302 esperou 2.1s Trava|2027-01-30 08:46:00|Bar Um|2|10000|cancelado|1
```

### C08: aprovado

Como organizador B, `GET /organizador` responde 200 sem nenhum evento do A. Nas tentativas pela URL, com um rascunho e um publicado do A:

```
abrir rascunho 404 igual ao inexistente=True
editar rascunho 404 igual ao inexistente=True
publicar rascunho 404 igual ao inexistente=True
abrir publicado 404 igual ao inexistente=True
editar publicado 404 igual ao inexistente=True
publicar publicado 404 igual ao inexistente=True
```

"Igual ao inexistente" quer dizer que o corpo da resposta é o mesmo de um id que não existe. Nada mudou no banco.

### C09: aprovado

```
participante lista 403
participante novo 403
participante gestao 403
participante criar 403
participante editar 403
visitante lista 302 http://localhost:8600/entrar
visitante novo 302 http://localhost:8600/entrar
visitante gestao 302 http://localhost:8600/entrar
visitante criar 302 http://localhost:8600/entrar
visitante editar 302 http://localhost:8600/entrar
```

As requisições de escrita foram com `_token` válido, para o bloqueio não vir do CSRF. Publicar também foi recusado nos dois casos. Nenhuma resposta trouxe dados do evento, e nada mudou no banco.

### C10: aprovado

Criação como A (id 1), mandando também `situacao=publicado`, `organizador_id=2` (o B), `id` e `preco_centavos=1`:

```
Injetado|2027-01-30 08:46:00|Bar Um|2|10000|rascunho|1
```

O evento não apareceu na lista do B nem na vitrine.

### C11: aprovado

```
$ ./bin/gates
PASS   36 files
OK (83 tests, 438 assertions)
Gates OK
codigo=0
```

## Outros testes simultâneos

- 20 criações ao mesmo tempo geraram 20 eventos, com ids diferentes.
- 10 publicações ao mesmo tempo do mesmo evento: publicado, e uma única vez na vitrine.
- 10 edições ao mesmo tempo do mesmo evento: ficou uma edição inteira, sem mistura de campos.

## Fora do contrato

- **Rascunho com data passada pode ser publicado.** Mudei no banco o início de um rascunho para o dia anterior e publiquei pela tela. Ele foi publicado e apareceu na vitrine. Isso acontece se o organizador cria o evento e só publica depois da data. O PRD exige data futura na criação e na edição, e não fala da publicação. Vale decidir se é o desejado.
- **Evento que já começou não pode ser editado sem trocar a data.** Mesmo para corrigir só o nome, a resposta é "O campo início precisa ser uma data no futuro.". Segue o que o PRD e a spec pedem, mas o organizador pode estranhar.

## O que não foi verificado

- As páginas foram conferidas pelo HTML, sem abrir em um navegador.
- A subida usou o cache de build. Não refiz a imagem do zero nesta avaliação.
