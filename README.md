# Catraca

Venda de ingressos para eventos pequenos: vitrine, compra, check-in, painel do evento e API para parceiros.

O projeto foi construído com agentes de código (Claude Code), a partir de um PRD revisado por uma pessoa.

## Como rodar

Você precisa de Docker com Compose e Git.

```bash
./bin/subir      # sobe tudo, com a seed
./bin/derrubar   # derruba tudo
./bin/gates      # formatação e testes
```

Se a porta 8600 estiver ocupada, use `CATRACA_PORTA=8700 ./bin/subir`.

## Endereços

- Produto (`$WEB`): http://localhost:8600
- API de parceiros (`$API`): http://localhost:8600, com as rotas em `/api/partner`

## Credenciais

| Conta | E-mail | Senha |
|---|---|---|
| Organizador A | organizador.a@catraca.test | catraca123 |
| Organizador B | organizador.b@catraca.test | catraca123 |
| Participante | participante@catraca.test | catraca123 |

Chave de parceiro: `catraca-parceiro-local`. Para usar outra, defina `PARCEIRO_API_KEY` antes de subir.

## API de parceiros

Toda chamada leva a chave no cabeçalho `X-Api-Key`.

| Rota | O que faz |
|---|---|
| `GET /api/partner/events` | lista os eventos à venda |
| `POST /api/partner/events/{eventId}/purchases` | compra um ingresso |
| `GET /api/partner/tickets/{ticketId}` | consulta um ingresso |

```bash
curl -H 'X-Api-Key: catraca-parceiro-local' http://localhost:8600/api/partner/events

# troque ID_DO_EVENTO por um id da lista
curl -H 'X-Api-Key: catraca-parceiro-local' -H 'Content-Type: application/json' \
  -d '{"buyerEmail":"cliente@example.com","cardNumber":"4000000000000001"}' \
  http://localhost:8600/api/partner/events/ID_DO_EVENTO/purchases
```

A compra responde na hora, com o ingresso pendente. Para saber se o pagamento foi aprovado, consulte o ingresso alguns segundos depois.

## Mapa dos artefatos

- [PRD](docs/PRD.md)
- Features, cada pasta com spec, plano, contrato e relatórios:
  - [F01: ambiente e contas](docs/features/F01-ambiente-e-contas)
  - [F02: eventos](docs/features/F02-eventos)
  - [F03: compra e pagamento](docs/features/F03-compra-e-pagamento)
  - [F04: API de parceiros](docs/features/F04-api-de-parceiros)
  - [F05: cancelamento de evento](docs/features/F05-cancelamento-de-evento)
  - [F06: check-in](docs/features/F06-check-in)
  - [F07: painel do evento](docs/features/F07-painel-do-evento)
- [Estado do projeto](docs/estado.json)
- [AGENTS.md](AGENTS.md)
- [Agentes usados](.claude/agents): instruções do [implementador](.claude/agents/implementador.md) e do [avaliador](.claude/agents/avaliador.md)

PRs da wave paralela, feitos ao mesmo tempo em branches separadas:

- [PR #4](https://github.com/jaderfiegenbaum/mba-do-brief-ao-produto-em-modo-agente/pull/4): F04, API de parceiros
- [PR #5](https://github.com/jaderfiegenbaum/mba-do-brief-ao-produto-em-modo-agente/pull/5): F05, cancelamento de evento

## Decisões

### Stack

Laravel com PHP 8.4, PostgreSQL e telas em Blade, tudo em containers. O Laravel já traz sessão, validação e fila, que o produto usa bastante. O PostgreSQL oferece a trava de linha que protege a lotação e também guarda a fila, então não é preciso outro serviço.

### Avaliação separada da implementação

Quem implementa uma feature não avalia. O avaliador é um subagente do Claude Code que começa com o contexto vazio: ele recebe o contrato e o hash do commit, mas não vê a conversa da implementação. Ele testa em um clone limpo, não corrige código e cria um relatório novo a cada avaliação. Se algum item reprova, a feature é corrigida e outro avaliador começa do zero.

A F01 foi feita antes de existirem os arquivos em `.claude/agents`. Ela foi implementada na sessão principal, e os avaliadores receberam as instruções por mensagem. O `avaliador.md` nasceu dessas instruções.

### Como a lotação é garantida

Cada compra trava a linha do evento no PostgreSQL antes de contar as vagas. Se 30 pessoas compram ao mesmo tempo, as compras daquele evento passam uma de cada vez, e cada uma já conta o ingresso da anterior. Compras de eventos diferentes não esperam umas pelas outras.

Só existe uma operação de compra, em `app/Actions/ComprarIngresso.php`. Os testes fazem 30 compras simultâneas em um evento de 5 lugares, com processos separados, em 5 rodadas. Sem a trava, esse teste falha.

### Como funciona a resposta do gateway

O gateway é simulado e não precisa de chave. A compra grava o ingresso como pendente e agenda a resposta em uma fila no próprio PostgreSQL, na mesma transação. Assim não existe ingresso sem cobrança, nem cobrança sem ingresso.

O serviço `worker` entrega cada resposta na hora marcada. Um cartão lento só fica agendado, sem ocupar o worker, então não atrasa os outros. Se o worker parar, as respostas ficam guardadas e são entregues quando ele voltar.

O número do cartão não é gravado em lugar nenhum.
