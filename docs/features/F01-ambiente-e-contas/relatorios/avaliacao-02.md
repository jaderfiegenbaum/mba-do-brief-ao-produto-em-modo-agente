# F01: Avaliação 02

- **Data e hora:** 30/12/2026, das 08:28 às 08:32 (horário de Brasília)
- **Commit:** `426ab495801c905f4267b71d29e17d969e77c271`
- **Ferramenta:** Claude Code, em um subagente com contexto separado do da implementação
- **Modelo:** Opus 5.6 (`claude-opus-5-6`)
- **Contrato:** [contrato.md](../contrato.md)

## Veredito geral: reprovada

Onze itens passaram e um falhou. Os dois e-mails que reprovaram a [avaliação 01](avaliacao-01.md) agora são recusados, mas ainda existe um tipo de e-mail inválido que cria conta: o que traz bytes fora do UTF-8.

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

Usei um clone limpo no commit acima, com a porta 8600 e o projeto `catraca`. Não havia container nem volume do projeto antes. Todos os itens foram testados de novo, sem aproveitar resultados da avaliação 01.

Os formulários foram testados por HTTP, com um script em Python fora do repositório e com `curl`. Para cada envio, abri a página, guardei os cookies e mandei o `_token` do HTML. Cada pessoa usa uma sessão nova. As contagens vêm direto do banco:

```bash
docker compose exec -T db psql -U catraca -d catraca -tAc 'select count(*) from users'
```

Os trechos abaixo foram resumidos da saída real. A seta depois do código HTTP mostra para onde a resposta redireciona.

## Evidências

### C01: aprovado

```
$ ./bin/subir
Catraca no ar em http://localhost:8600
codigo=0

$ curl -s -o /dev/null -w '%{http_code}\n' http://localhost:8600
200
```

Essa subida usou o cache de build do Docker. Mais tarde apaguei o volume, rodei `docker compose build --no-cache` (54 s, código 0) e subi de novo. Também deu código 0 e 200, com as três contas da seed no banco.

### C02: aprovado

`POST /entrar` com cada conta do README, seguido de `GET /organizador`:

```
organizador.a  POST 302 -> /organizador | nome: Organizador A | /organizador 200 ['Área do organizador']
organizador.b  POST 302 -> /organizador | nome: Organizador B | /organizador 200 ['Área do organizador']
participante   POST 302 -> /            | nome: Participante  | /organizador 403 ['Acesso negado']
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
organizador.b@catraca.test  POST /entrar 302 -> /organizador  Organizador B
participante@catraca.test   POST /entrar 302 -> /             Participante
bia@example.com             POST /entrar 302 -> /             Bia Avaliação
```

A última conta foi criada durante o teste, então os dados foram mantidos. Rodar `./bin/subir` com tudo já no ar também dá código 0.

### C05: aprovado

Rodei duas vezes seguidas, com o mesmo resultado:

```
antes 36
$ docker compose exec app php artisan db:seed --force
   INFO  Seeding database.
codigo=0
depois 36
```

As três contas da seed continuaram únicas e com o perfil certo.

### C06: aprovado

```
$ ./bin/gates
    PASS   .......................................................... 28 files
.................                                                 17 / 17 (100%)
OK (17 tests, 57 assertions)
Gates OK
codigo=0
```

Para saber se o comando acusa erro, quebrei um teste no clone e rodei de novo. Terminou com código 1 e `Failures: 1`. Desfiz a mudança em seguida. Nenhum container de `catraca-gates` sobrou.

### C07: aprovado

```
POST /cadastro  302 -> /  logada como Bia Avaliação, usuários 3 -> 4
POST /sair      302 -> /  sem usuário no topo da página
POST /entrar    302 -> /  logada como Bia Avaliação
```

### C08: aprovado

```
perfil=organizador                    302 -> / | banco: participante | /organizador 403
perfil, role e user[perfil] juntos    302 -> / | banco: participante | /organizador 403
/cadastro?perfil=organizador na URL   302 -> / | banco: participante | /organizador 403
```

### C09: reprovado

**A falha.** Repeti com `curl`, em um banco só com a seed, os dois casos da avaliação 01 e o caso novo:

```
ana%20@example.com  302 -> /cadastro  usuários 3->3  Informe um e-mail válido.
an%00a@example.com  302 -> /cadastro  usuários 3->3  Informe um e-mail válido.
jos%E9@example.com  302 -> /          usuários 3->4

$ select id, '['||email||']', perfil from users where id>3
4|[jos?@example.com]|participante
```

`%E9` é o "é" em ISO-8859-1. Sozinho, esse byte não é UTF-8 válido. O e-mail deveria ser recusado, mas a conta é criada com outro endereço, `jos?@example.com`, sem nenhum aviso.

Com `%FF` acontece o mesmo: `ma%FFria@example.com` vira `ma?ria@example.com`. Endereços diferentes também podem virar o mesmo. Depois de cadastrar `ana%FF@example.com`, o envio de `ana%C3@example.com` respondeu "Este e-mail já está em uso.".

Lendo o código depois do teste, a causa provável é a ordem das operações em `ContaController`. O método `normalizar` passa o e-mail para minúsculas antes da validação, e essa conversão troca o byte inválido por `?`. Como `?` é aceito antes do `@`, a regra `email:filter` já recebe um endereço válido.

Para reproduzir, com a página já aberta e o token na variável `T`:

```bash
curl -i -b cookies -c cookies http://localhost:8600/cadastro --data-urlencode "_token=$T" \
  -d 'name=Teste&email=jos%E9@example.com&password=segredo-t1'
```

O impacto no uso normal é pequeno, porque a página é UTF-8 e o navegador não manda esses bytes. Reprovei porque o item pede que o servidor recuse e-mail inválido sem criar conta, e aqui ele cria. É o mesmo critério usado para o byte nulo na avaliação 01.

**O que foi recusado.** Todos abaixo voltaram para `/cadastro` com mensagem, sem mudar a quantidade de usuários:

| Envio | Mensagem |
|---|---|
| E-mail já usado, inclusive com maiúsculas e espaços nas pontas | Este e-mail já está em uso. |
| Espaço, tab, quebra de linha ou byte nulo no meio | Informe um e-mail válido. |
| `ana`, `ana@`, `@example.com`, `ana@@example.com`, `ana@b@example.com` | Informe um e-mail válido. |
| `ana..b@`, `.ana@` e `ana.@example.com` | Informe um e-mail válido. |
| `ana@example..com`, `ana@.com`, `ana@example.com.`, `ana@-example.com`, `ana@example-.com`, `ana@exa_mple.com`, `ana@localhost` | Informe um e-mail válido. |
| `Ana <ana@example.com>`, dois e-mails com vírgula, `ana;b@`, `ana(x)@`, `ana[x]@` | Informe um e-mail válido. |
| Parte local com 65 letras, domínio longo demais | Informe um e-mail válido. |
| E-mail vazio, só com espaços ou não enviado | Preencha o campo e-mail. |
| Senha vazia, só com espaços ou não enviada | Preencha o campo senha. |
| Senha com 7 caracteres | O campo senha precisa ter pelo menos 8 caracteres. |
| Senha com 73 letras ou 40 `á` (80 bytes) | A senha é longa demais. |
| Senha ou nome com byte nulo | O campo senha (ou nome) tem um caractere inválido. |

Mandar `name[]`, `email[]` ou `password[]` também é recusado com mensagem, e a página continua abrindo com 200.

**E-mails válidos.** Os 16 testados criaram conta, foram gravados certos (em minúsculas) e entraram depois. Alguns deles:

```
ana.maria@example.com     302 -> /  9->10   gravado certo, entra
ana+eventos@example.com   302 -> /  10->11  gravado certo, entra
ana@mail.example.com.br   302 -> /  11->12  gravado certo, entra
Ana.Souza@Example.COM     302 -> /  12->13  gravado certo, entra
ana@meu-site.com.br       302 -> /  17->18  gravado certo, entra
o'brien@example.com       302 -> /  18->19  gravado certo, entra
```

**Envios simultâneos.** Foram 5 rodadas com 20 cadastros ao mesmo tempo para o mesmo e-mail, em sessões separadas. Em todas, 1 envio criou a conta e os outros 19 viram "Este e-mail já está em uso.".

**Senha no limite.** Com 72 bytes (72 `a` ou 36 `á`), a conta é criada, entra com a senha certa e recusa a senha com o último caractere trocado.

### C10: aprovado

```
participante@catraca.test   senha errada      302 -> /entrar ['E-mail ou senha incorretos.']
organizador.a@catraca.test  senha incompleta  302 -> /entrar ['E-mail ou senha incorretos.']
naoexiste@example.com       catraca123        302 -> /entrar ['E-mail ou senha incorretos.']
participante@catraca.test   senha vazia       302 -> /entrar ['Preencha o campo senha.']
```

Depois de cada tentativa, `/organizador` continuou redirecionando para `/entrar`.

### C11: aprovado

```
GET /organizador sem login: 302 -> /entrar
```

### C12: aprovado

```
GET /organizador como participante@catraca.test: 403 ['Acesso negado']
```

## Observações fora do contrato

- **Nome com byte fora do UTF-8 dá erro 500.** Mandar `name=An%FFa` passa na validação e quebra no banco (`invalid byte sequence for encoding "UTF8"`). Nenhuma conta é criada.
- **O sinal Kelvin vira "k".** Um e-mail com o caractere `U+212A` (parecido com K) é gravado com a letra `k` comum. Também vem da conversão para minúsculas antes da validação.
- **E-mails com acento são recusados:** `josé@example.com` e `ana@café.com.br`, em UTF-8. A mensagem aparece e nada é gravado. O contrato não trata desse caso. O domínio na forma `xn--` é aceito.
- **E-mail com IP é aceito:** `ana@[127.0.0.1]`. A norma permite, por isso não pesou no veredito.
- Os problemas de byte nulo em nome e senha anotados na avaliação 01 foram corrigidos.

## O que não foi verificado

- As telas não foram abertas em um navegador. Tudo foi conferido por HTTP e pelo HTML devolvido.
- A subida não foi testada em uma máquina sem as imagens base do Docker.

No fim, o produto foi derrubado, e o volume `catraca_dados` e a pasta de trabalho foram removidos. Comparei a lista de containers antes e depois, e os dos outros projetos continuaram iguais.
