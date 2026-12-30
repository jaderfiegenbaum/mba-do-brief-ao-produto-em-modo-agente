# F01: Avaliação 01

- **Data e hora:** 30/12/2026, das 08:22 às 08:26 (horário de Brasília)
- **Commit:** `8d2653f534045a44137f3ed23e8072befc94536e`
- **Ferramenta:** Claude Code, em um subagente com contexto separado do da implementação
- **Modelo:** Opus 5.6 (`claude-opus-5-6`)
- **Contrato:** [contrato.md](../contrato.md)

## Veredito geral: reprovada

Onze itens passaram e um falhou. No C09, o cadastro aceita alguns e-mails inválidos e cria a conta.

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
| C09 | **reprovado** |
| C10 | aprovado |
| C11 | aprovado |
| C12 | aprovado |

## Como foi feito

Usei um clone limpo no commit acima, com a porta 8600 e o projeto `catraca`. Não havia container nem volume do projeto antes.

Os formulários foram testados por HTTP, com um script em Python fora do repositório. Para cada envio, ele abre a página, guarda os cookies e manda o `_token` do HTML. Cada pessoa usa uma sessão nova. As contagens de usuários vêm direto do banco:

```bash
docker compose exec -T db psql -U catraca -d catraca -tAc 'select count(*) from users'
```

Os trechos abaixo foram resumidos da saída do script e dos comandos. A seta mostra para onde a resposta redireciona.

## Evidências

### C01: aprovado

```
$ ./bin/subir
Catraca no ar em http://localhost:8600
codigo=0

$ curl -s -o /dev/null -w '%{http_code}\n' http://localhost:8600
200
```

Essa primeira subida aproveitou o cache de build do Docker. Por isso, no fim apaguei o volume, rodei `docker compose build --no-cache` (1min02s, código 0) e subi de novo. Também deu código 0 e 200, com as 3 contas da seed no banco. As imagens base já estavam na máquina.

### C02: aprovado

`POST /entrar` com cada conta do README, seguido de `GET /organizador`:

```
organizador.a  POST 302 -> /organizador | destino 200 nome: Organizador A | /organizador 200 ['Área do organizador']
organizador.b  POST 302 -> /organizador | destino 200 nome: Organizador B | /organizador 200 ['Área do organizador']
participante   POST 302 -> /            | destino 200 nome: Participante  | /organizador 403 ['Acesso negado']
```

### C03: aprovado

```
$ ./bin/derrubar
 Container catraca-app-1  Removed
 Container catraca-db-1  Removed
 Network catraca_default  Removed
codigo=0

$ curl -sS http://localhost:8600
curl: (7) Failed to connect to localhost port 8600 after 0 ms: Couldn't connect to server

$ docker ps -a --filter label=com.docker.compose.project=catraca
CONTAINER ID   IMAGE     COMMAND   CREATED   STATUS    PORTS     NAMES
```

### C04: aprovado

Logo depois do C03:

```
$ ./bin/subir
Catraca no ar em http://localhost:8600
codigo=0

organizador.a@catraca.test  POST /entrar 302 -> /organizador  Organizador A
participante@catraca.test   POST /entrar 302 -> /             Participante
bia@example.com             POST /entrar 302 -> /             Bia Avaliação
```

A última conta foi criada durante o teste, então os dados também foram mantidos. Rodar `./bin/subir` com o produto já no ar também termina com código 0.

### C05: aprovado

Rodei a seed duas vezes seguidas:

```
antes: 23
$ docker compose exec app php artisan db:seed --force
   INFO  Seeding database.
codigo=0
depois: 23
```

A segunda vez deu o mesmo resultado. As três contas da seed continuaram únicas e com o perfil certo.

### C06: aprovado

```
$ ./bin/gates
    PASS   .......................................................... 28 files
.............                                                     13 / 13 (100%)
OK (13 tests, 45 assertions)
Gates OK
codigo=0
```

Para saber se o comando acusa erro, quebrei um teste no clone e rodei de novo. Terminou com código 1 e `Tests: 13, Assertions: 42, Failures: 1`. Desfiz a mudança em seguida. Nenhum container de `catraca-gates` sobrou.

### C07: aprovado

```
POST /cadastro  302 -> /  logada como Bia Avaliação, usuários 3 -> 4
POST /sair      302 -> /  sem usuário no topo da página
POST /entrar    302 -> /  logada como Bia Avaliação
```

### C08: aprovado

Mandei `perfil=organizador`, `role=organizador` e `user[perfil]=organizador` no mesmo envio. Depois repeti com `?perfil=organizador` na URL.

```
no formulário: 302 -> / | perfil no banco: participante | /organizador 403
na URL:        302 -> / | perfil no banco: participante | /organizador 403
```

### C09: reprovado

O contrato pede que um e-mail inválido seja rejeitado e que nenhuma conta seja criada. Estes dois envios criaram conta, em um banco só com a seed:

```
antes: 3
ana @example.com   -> HTTP 302 -> http://localhost:8600/
an%00a@example.com -> HTTP 302 -> http://localhost:8600/
depois: 5

$ select id, '['||email||']', perfil from users where id>3
4|[ana @example.com]|participante
5|[an]|participante
```

- `ana @example.com` tem um espaço antes do `@`. A conta é gravada assim mesmo e dá para entrar com ela.
- `an%00a@example.com` tem um byte nulo no meio. O valor passa na validação, mas o banco guarda só `an`, que nem é um e-mail.

Para reproduzir com `curl`, com a página já aberta e o token na variável `T`:

```bash
curl -i -b cookies -c cookies http://localhost:8600/cadastro --data-urlencode "_token=$T" \
  -d 'name=Teste&email=ana%20@example.com&password=segredo-t1'
```

O campo da tela é do tipo `email`, então o navegador deve barrar o caso do espaço. Isso não protege o servidor, que é o que o item verifica. A regra `email` em `ContaController::cadastrar` está no modo padrão do Laravel, que é bem permissivo.

O restante do item funcionou, sempre com mensagem e sem criar conta:

```
email repetido                  -> ['Este e-mail já está em uso.']            usuarios 6->6
repetido, maiúsculas e espaços  -> ['Este e-mail já está em uso.']            usuarios 6->6
email 'ze', 'ze@' e '@x.com'    -> ['Informe um e-mail válido.']              usuarios 6->6
email vazio                     -> ['Preencha o campo e-mail.']               usuarios 7->7
senha vazia ou não enviada      -> ['Preencha o campo senha.']                usuarios 7->7
senha com 7 caracteres          -> ['O campo senha precisa ter pelo menos 8 caracteres.']  usuarios 7->7
```

**Envios simultâneos.** Foram 5 rodadas com 20 cadastros ao mesmo tempo, com o mesmo e-mail e sessões separadas. Todas deram o mesmo resultado:

```
19 respostas 302 -> /cadastro e 1 resposta 302 -> / | contas com o e-mail: 1 | sessões logadas: 1
```

Em uma rodada extra conferi as mensagens: os 19 rejeitados viram "Este e-mail já está em uso."

**Campos em lista.** Testei `email[]`, `name[]` e `password[]` no cadastro, `email[]` e `password[]` no login e também listas dentro de listas no cadastro. Todos os envios foram rejeitados, nenhuma conta foi criada e a página abriu com 200 nas duas vezes seguintes:

```
/cadastro ['email[]'] POST 302 | pagina 200 ['Preencha o campo e-mail.'] | de novo 200 | usuarios 7 -> 7
/entrar   ['email[]'] POST 302 | pagina 200 ['Preencha o campo e-mail.'] | de novo 200 | usuarios 7 -> 7
```

**Senhas longas.** O limite é de 72 bytes, e cada letra acentuada ocupa 2:

```
40 x á (80 bytes)  -> ['A senha é longa demais.']  usuarios 7->7
73 x a             -> ['A senha é longa demais.']  usuarios 7->7
5000 x á           -> ['A senha é longa demais.']  usuarios 7->7
36 x á (72 bytes)  -> conta criada, entra com a senha certa e recusa com o último caractere trocado
72 x a             -> conta criada, entra com a senha certa e recusa com o último caractere trocado
```

### C10: aprovado

```
participante@catraca.test   senha errada     302 -> /entrar ['E-mail ou senha incorretos.']
organizador.a@catraca.test  senha incompleta 302 -> /entrar ['E-mail ou senha incorretos.']
naoexiste@example.com       catraca123       302 -> /entrar ['E-mail ou senha incorretos.']
```

Depois de cada tentativa, `/organizador` continuou redirecionando para `/entrar`. A mensagem não revela se a conta existe.

### C11: aprovado

```
GET /organizador sem login: 302 -> /entrar
```

### C12: aprovado

```
GET /organizador como participante@catraca.test: 403 ['Acesso negado']
```

## Observações fora do contrato

- **Senha com byte nulo dá erro 500.** Mandar `password=abcd%00efghij` no cadastro responde 500, em vez de uma mensagem de validação. Nenhuma conta é criada. O log mostra `Bcrypt hashing not supported`. Não acontece no uso normal da tela.
- **Nome com byte nulo é cortado.** `a%00b` é gravado como `a`, sem aviso.
- **Formatos incomuns de e-mail são aceitos:** `ana@localhost`, `ana(x)@example.com` e `"ana b"@example.com`. As normas de e-mail permitem esses formatos, por isso não pesaram no veredito. Vale decidir se o produto quer aceitá-los.

## O que não foi verificado

- As telas não foram abertas em um navegador. Tudo foi conferido por HTTP e pelo HTML devolvido.
- A subida não foi testada em uma máquina sem as imagens base do Docker.

No fim, o produto foi derrubado, e o volume `catraca_dados` e o clone foram removidos. Comparei a lista de containers antes e depois, e os dos outros projetos continuaram iguais.
