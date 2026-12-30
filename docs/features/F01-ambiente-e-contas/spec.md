# F01: Ambiente e contas (spec)

Atende os critérios F01-1 a F01-7 do [PRD](../../PRD.md). É a base das outras features: ambiente, login e separação de perfis.

## Stack

Laravel 13 com PHP 8.4, PostgreSQL 17 e telas em Blade, sem build de JavaScript. O PHP roda no FrankenPHP, que já traz o servidor web e atende várias requisições ao mesmo tempo. Tudo fica em containers, porque a máquina de quem corrige não tem PHP.

O PostgreSQL foi escolhido pensando na F03: a trava de linha dele é o que vai impedir a venda acima da lotação.

## Ambiente

| Comando | O que faz |
|---|---|
| `./bin/subir` | constrói a imagem, sobe os containers e só termina quando o produto responde |
| `./bin/derrubar` | remove os containers e a rede, mas mantém os dados no volume |
| `./bin/gates` | confere a formatação do código e roda os testes em um banco separado e descartável |

- São scripts de shell, e não Makefile, porque o `make` pode não estar instalado.
- O produto fica em `http://localhost:8600`. O banco não abre porta na máquina.
- As migrations e a seed rodam na subida do container, antes de o servidor aceitar requisições.
- A `APP_KEY` está no Compose. Ela serve só para o ambiente local e evita um passo manual depois do clone.
- `CATRACA_PROJETO` e `CATRACA_PORTA` permitem subir duas cópias ao mesmo tempo. Vamos precisar disso na wave paralela.

## Contas

A tabela `users` ganha a coluna `perfil`, com os valores `participante` ou `organizador`. O banco recusa qualquer outro valor.

O cadastro sempre cria participante. O campo `perfil` não pode ser preenchido pelo formulário, então mandar `perfil=organizador` na requisição não tem efeito.

| Rota | Quem acessa |
|---|---|
| `GET /` | todos |
| `GET` e `POST /cadastro` | visitante |
| `GET` e `POST /entrar` | visitante |
| `POST /sair` | quem está logado |
| `GET /organizador` | organizador |

Toda rota da área de organizador passa pelo middleware `organizador`. Visitante vai para o login e participante recebe 403.

O e-mail é gravado em minúsculas. Assim, `Ana@x.com` e `ana@x.com` são a mesma conta. E-mail com acento não é aceito.

O middleware `RecusaTextoInvalido` vale para todos os formulários. Ele devolve o usuário à página com uma mensagem quando algum campo tem byte nulo ou texto fora do UTF-8.

## Seed

Cria os organizadores A e B e um participante. Procura cada conta pelo e-mail antes de gravar, então pode rodar quantas vezes for preciso.

## O que as próximas features usam daqui

- `auth()->user()` e `User::ehOrganizador()`
- o middleware `organizador`
- o layout `layouts.app`
- os três comandos da pasta `bin`
