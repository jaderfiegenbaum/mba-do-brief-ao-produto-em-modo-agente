# F02: Eventos (spec)

Atende os critérios F02-1 a F02-4 e X01 do [PRD](../../PRD.md). Cuida da criação, edição e publicação dos eventos e da vitrine.

Usa da [F01](../F01-ambiente-e-contas/spec.md) o login, o middleware `organizador` e o layout.

## Tabela `eventos`

| Coluna | Tipo | Observação |
|---|---|---|
| `id` | texto, chave primária | `evt_` mais 12 letras minúsculas ou números, sorteados |
| `organizador_id` | referência a `users` | |
| `nome` | texto, até 150 | |
| `inicio` | data e hora | no horário de Brasília, que é o fuso da aplicação |
| `local` | texto, até 150 | |
| `lotacao` | inteiro | de 1 a 100.000 |
| `preco_centavos` | inteiro | de 1 a 100.000.000 |
| `situacao` | `rascunho`, `publicado` ou `cancelado` | nasce como `rascunho` |

O banco também confere a lotação mínima, o preço mínimo e a situação. O id é texto porque aparece na API de parceiros, e um número em sequência mostraria quantos eventos existem.

`organizador_id` e `situacao` não podem ser preenchidos pelo formulário.

## Eventos à venda

`Evento::aVenda()` é a única consulta que define o que está à venda: publicado e não cancelado. A vitrine usa essa consulta agora, e a compra e a API vão usar depois. Ninguém deve repetir essa condição em outro lugar.

## Formulário

Criação e edição usam a mesma validação:

- todos os campos são obrigatórios;
- o início precisa estar no futuro;
- a lotação é um número inteiro, sem casas decimais;
- o preço aceita `100`, `100,00`, `100.00` e `1.000,00`. Qualquer outra coisa é rejeitada, inclusive mais de duas casas decimais. A conversão para centavos é feita com texto e inteiros, sem `float`.

Quando há erro, o formulário volta com a mensagem e com o que foi digitado.

## Páginas

| Rota | Quem acessa | O que faz |
|---|---|---|
| `GET /` | todos | vitrine, com os eventos à venda por ordem de início |
| `GET /eventos/{id}` | todos | página pública do evento; responde 404 se ele não estiver à venda |
| `GET /organizador` | organizador | lista os próprios eventos, com a situação de cada um |
| `GET /organizador/eventos/novo` | organizador | formulário de criação |
| `POST /organizador/eventos` | organizador | cria e leva para a página de gestão |
| `GET /organizador/eventos/{id}` | dono do evento | página de gestão |
| `PUT /organizador/eventos/{id}` | dono do evento | salva a edição |
| `POST /organizador/eventos/{id}/publicar` | dono do evento | publica |

O evento sempre é buscado a partir do organizador logado (`auth()->user()->eventos()`). Se for de outra pessoa, a resposta é 404, igual à de um evento que não existe. Assim a página não confirma nem a existência do evento.

A vitrine e a página pública mostram nome, início, local e preço. As vagas entram com a F03.

## Edição e publicação

- Só rascunho pode ser publicado. Publicar de novo não muda nada e mostra um aviso.
- Evento publicado pode ser editado.
- Evento cancelado não pode ser editado nem publicado. O cancelamento em si é da F05, mas a recusa já fica pronta aqui.
- Editar e publicar acontecem em uma transação que trava a linha do evento (`lockForUpdate`) antes de conferir a situação. A compra (F03) e o cancelamento (F05) vão travar a mesma linha, para que nenhum deles decida com base em um dado antigo.

## Página de gestão

A página é montada com partes separadas, em `resources/views/organizador/evento/`. Aqui entram a edição e a publicação. Cancelamento, check-in e painel vão ser arquivos novos, o que reduz conflito na wave paralela.

## O que as próximas features usam daqui

- `Evento`, `Evento::aVenda()` e `User::eventos()`
- a página pública do evento, onde entra a compra
- a página de gestão e a rota dela
- a trava da linha do evento na edição, onde a F03 vai conferir a lotação
- `EventoFactory`, com os estados publicado e cancelado
