# Catraca

Venda de ingressos para eventos pequenos: vitrine, compra, check-in e API para parceiros.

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

- Produto: http://localhost:8600

## Credenciais

| Conta | E-mail | Senha |
|---|---|---|
| Organizador A | organizador.a@catraca.test | catraca123 |
| Organizador B | organizador.b@catraca.test | catraca123 |
| Participante | participante@catraca.test | catraca123 |

## Mapa dos artefatos

- [PRD](docs/PRD.md)
- [Features](docs/features): spec, plano, contrato e relatórios de cada uma
- [Estado do projeto](docs/estado.json)
- [AGENTS.md](AGENTS.md)
