# Catraca

Venda de ingressos para eventos pequenos. Leia este arquivo antes de mexer no projeto e depois consulte o [estado atual](docs/estado.json).

## Comandos

| Comando | Para quê |
|---|---|
| `./bin/subir` | sobe tudo, com a seed, em http://localhost:8600 |
| `./bin/derrubar` | derruba tudo que a subida iniciou |
| `./bin/gates` | confere a formatação e roda os testes |

Não instale PHP nem Composer na máquina, tudo roda em container.

Para trabalhar em duas branches ao mesmo tempo, use uma worktree para cada e defina `CATRACA_PROJETO` e `CATRACA_PORTA` diferentes antes dos comandos.

## Onde está cada coisa

| Artefato | Caminho |
|---|---|
| PRD | `docs/PRD.md` |
| Spec, plano e contrato | `docs/features/<feature>/` |
| Relatórios de avaliação | `docs/features/<feature>/relatorios/` |
| Estado do projeto | `docs/estado.json` |
| Agentes que implementam e avaliam | `.claude/agents/` |

## Regras

- As regras do produto estão no PRD, de R01 a R13. Mensagens e nomes de campos da API são usados exatamente como estão lá.
- Siga a ordem das waves. Uma feature só começa quando as que ela usa estiverem aprovadas.
- Trabalhe em uma branch por feature e só peça integração com `./bin/gates` passando.
- Quem implementa não avalia. A avaliação é feita por outro agente, sem acesso à conversa da implementação.
- Relatório commitado não muda. Uma nova avaliação gera um arquivo novo.
- Atualize `docs/estado.json` sempre que o status de uma feature mudar.
- Dinheiro é guardado em centavos, como inteiro.
- Quem muda um ingresso trava primeiro o evento e depois o ingresso, sempre nessa ordem. Isso evita que duas operações fiquem esperando uma pela outra.
- As vagas são calculadas só em `Evento::vagasOcupadas()` e `Evento::vagasDisponiveis()`, e toda compra passa por `ComprarIngresso`.
- Os textos são escritos em português simples e direto.
