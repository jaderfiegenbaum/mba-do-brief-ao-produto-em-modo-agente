# F01: Ambiente e contas (contrato)

## Antes de começar

- Docker com Compose, Git e `curl`.
- Porta 8600 livre. Se não estiver, use `CATRACA_PORTA`.
- Um clone limpo do commit avaliado, sem reaproveitar a pasta de desenvolvimento.
- Credenciais da seed no [README](../../../README.md).
- Os formulários têm proteção CSRF. Com `curl`, abra a página antes, guarde os cookies e envie o `_token` que vem no HTML.

## Itens

| Item | Como verificar | Resultado esperado |
|---|---|---|
| C01 | No clone limpo, rodar `./bin/subir` e abrir `http://localhost:8600` | O comando termina com código 0 e a página responde 200, sem nenhum outro passo |
| C02 | Entrar com cada uma das três contas da seed | As três entram. Os organizadores chegam à área de organizador |
| C03 | Rodar `./bin/derrubar`, tentar abrir a porta e listar os containers do projeto | A conexão é recusada e nenhum container do projeto aparece no `docker ps` |
| C04 | Rodar `./bin/subir` de novo e entrar com uma conta da seed | Sobe sem erro e o login funciona |
| C05 | Com o produto no ar, rodar `docker compose exec app php artisan db:seed --force` e contar os usuários antes e depois | Termina com código 0 e a quantidade não muda |
| C06 | Rodar `./bin/gates` | Termina com código 0 e a saída mostra testes executados |
| C07 | Cadastrar uma conta nova com nome, e-mail e senha, sair e entrar de novo | As três ações funcionam |
| C08 | Cadastrar uma conta mandando também `perfil=organizador` | A conta é criada como participante e recebe 403 em `/organizador` |
| C09 | Cadastrar com e-mail já usado, e-mail inválido ou senha vazia | O cadastro é rejeitado com mensagem e nenhuma conta é criada |
| C10 | Entrar com a senha errada | O login é rejeitado com mensagem |
| C11 | Abrir `/organizador` sem login | Redireciona para `/entrar` |
| C12 | Abrir `/organizador` como participante da seed | Responde 403 |

## Critérios do PRD

| Critério | Itens |
|---|---|
| F01-1 | C01, C02 |
| F01-2 | C03 |
| F01-3 | C04, C05 |
| F01-4 | C06 |
| F01-5 | C02 |
| F01-6 | C07, C08, C09, C10 |
| F01-7 | C08, C11, C12 |

Os critérios X01 e X02 também envolvem a F01, mas dependem de telas que ainda não existem. Eles ficam nos contratos da F02 e da F03.
