# F01: Avaliação 03

- **Data e hora:** 30/12/2026, das 08:33 às 08:38 (horário de Brasília)
- **Commit:** `aaee4ac45a7e706069f849456d1ee9db6016c94f`
- **Ferramenta:** Claude Code, em um subagente com contexto separado do da implementação
- **Modelo:** Opus 5.6 (`claude-opus-5-6`)
- **Contrato:** [contrato.md](../contrato.md)

## Veredito geral: aprovada

Os doze itens passaram. Os e-mails que reprovaram as avaliações [01](avaliacao-01.md) e [02](avaliacao-02.md) agora são recusados com mensagem e não criam conta.

No C09 houve uma decisão de interpretação: caracteres invisíveis nas pontas do e-mail, inclusive o byte nulo, são removidos e a conta é criada. Explico o motivo no próprio item.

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

## Como foi feito

Usei um clone limpo no commit acima, com a porta 8600 e o projeto `catraca`. Não havia container nem volume do projeto antes. Todos os itens foram testados de novo.

Os formulários foram testados por HTTP, com um script em Python fora do repositório e com `curl`. Cada envio abre a página, guarda os cookies e manda o `_token` do HTML. As contagens vêm direto do banco:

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

Essa subida usou o cache de build do Docker. Mais tarde apaguei o volume, rodei `docker compose build --no-cache` (47 s, código 0) e subi de novo. Também deu código 0 e 200, com as três contas da seed no banco.

### C02: aprovado

`POST /entrar` com cada conta do README, seguido de `GET /organizador`:

```
organizador.a  302 -> /organizador | Organizador A | /organizador 200 ['Área do organizador']
organizador.b  302 -> /organizador | Organizador B | /organizador 200 ['Área do organizador']
participante   302 -> /            | Participante  | /organizador 403 ['Acesso negado']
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

organizador.a@catraca.test  302 -> /organizador  Organizador A
organizador.b@catraca.test  302 -> /organizador  Organizador B
participante@catraca.test   302 -> /             Participante
caio@example.com            302 -> /             Caio Teste
```

A última conta foi criada durante o teste, então os dados foram mantidos. Rodar `./bin/subir` com tudo já no ar também dá código 0.

### C05: aprovado

Rodei duas vezes seguidas, com o mesmo resultado (usei `-T` porque o script não tem terminal):

```
antes 36
$ docker compose exec -T app php artisan db:seed --force
   INFO  Seeding database.
codigo=0
depois 36
```

As três contas da seed continuaram únicas e com o perfil certo.

### C06: aprovado

```
$ ./bin/gates
    PASS   .......................................................... 29 files
....................                                              20 / 20 (100%)
OK (20 tests, 66 assertions)
Gates OK
codigo=0
```

Quebrei um teste no clone para ver se o comando acusa erro. Terminou com código 1 e `Failures: 12`, porque o teste alterado roda com 12 conjuntos de dados. Desfiz a mudança em seguida. Nenhum container de `catraca-gates` sobrou.

### C07: aprovado

```
POST /cadastro  302 -> /  logado como Caio Teste, usuários 34 -> 35
POST /sair      302 -> /  sem usuário no topo da página
POST /entrar    302 -> /  logado como Caio Teste
```

### C08: aprovado

```
perfil=organizador                    302 -> / | banco: participante | /organizador 403
perfil, role e user[perfil] juntos    302 -> / | banco: participante | /organizador 403
/cadastro?perfil=organizador na URL   302 -> / | banco: participante | /organizador 403
```

Mandar o cadastro em JSON com `"perfil":"organizador"` também criou participante.

### C09: aprovado

**Casos dos relatórios anteriores.** Repetidos com `curl`, em um banco só com a seed:

```
ana%20@example.com        302 -> /cadastro  3->3  Informe um e-mail válido.
an%00a@example.com        302 -> /cadastro  3->3  Há um caractere inválido em um dos campos.
jos%E9@example.com        302 -> /cadastro  3->3  Há um caractere inválido em um dos campos.
ma%FFria@example.com      302 -> /cadastro  3->3  Há um caractere inválido em um dos campos.
ana%C3@example.com        302 -> /cadastro  3->3  Há um caractere inválido em um dos campos.
%E2%84%AAate@example.com  302 -> /cadastro  3->3  Informe um e-mail válido.
name=An%FFa               302 -> /cadastro  3->3  Há um caractere inválido em um dos campos.
```

O penúltimo é o sinal Kelvin e o último é o nome que dava erro 500. Os dois eram observações da avaliação 02.

**Outros envios recusados.** Todos voltaram para `/cadastro` com mensagem, sem mudar a quantidade de usuários:

| Envio | Mensagem |
|---|---|
| E-mail já usado, inclusive com maiúsculas e espaços nas pontas | Este e-mail já está em uso. |
| Outras sequências fora do UTF-8, no começo, no meio, no fim ou no domínio | Há um caractere inválido em um dos campos. |
| Tab, quebra de linha, caractere de controle ou espaço invisível no meio | Informe um e-mail válido. |
| `ana`, `ana@`, `@example.com`, `ana@@example.com`, `ana@b@example.com` | Informe um e-mail válido. |
| `ana..b@`, `.ana@` e `ana.@example.com` | Informe um e-mail válido. |
| `ana@example..com`, `ana@.com`, `ana@example.com.`, `ana@-example.com`, `ana@exa_mple.com`, `ana@localhost`, `ana@1.2.3.4` | Informe um e-mail válido. |
| `Ana <ana@example.com>`, dois e-mails com vírgula, `ana;b@`, `ana(x)@` | Informe um e-mail válido. |
| Parte local com 65 letras, domínio longo demais | Informe um e-mail válido. |
| E-mail vazio, só com espaços ou não enviado | Preencha o campo e-mail. |
| Senha vazia, só com espaços ou não enviada | Preencha o campo senha. |
| Senha com 7 caracteres | O campo senha precisa ter pelo menos 8 caracteres. |
| Senha com 73 letras ou 40 `á` (80 bytes) | A senha é longa demais. |
| Senha com byte nulo ou fora do UTF-8 | Há um caractere inválido em um dos campos. |

Campos em lista (`email[]`, `name[]`, `password[]`), arquivo no lugar de e-mail ou senha e JSON com valores inválidos também foram recusados, sem criar conta.

**Caractere invisível nas pontas.** Estes envios criaram conta:

```
ana@example.com%00   302 -> /  11->12  gravado: ana@example.com
%00anb@example.com   302 -> /  12->13  gravado: anb@example.com
%0Banc@example.com   302 -> /  13->14  gravado: anc@example.com
```

O valor é limpo antes da validação, do mesmo jeito que os espaços digitados sem querer. Não reprovei porque o que passa pela validação e vai para o banco é um e-mail válido, o mesmo que foi enviado, sem o caractere da ponta. Nas avaliações anteriores o problema era outro: o banco ficava com `an` ou com `jos?@example.com`. A limpeza também não permite duplicar conta: `participante@catraca.test%00` respondeu "Este e-mail já está em uso.".

**E-mails válidos.** Os 10 testados, entre eles `ana+ev@example.com`, `Ana.Souza@Example.COM` e `o'brien@example.com`, criaram conta, foram gravados em minúsculas e entraram depois.

**Envios simultâneos.** Foram 5 rodadas com 20 cadastros ao mesmo tempo para o mesmo e-mail, em sessões separadas. Em todas, 1 envio criou a conta e os outros 19 viram "Este e-mail já está em uso.". Uma rodada extra com 18 envios, variando maiúsculas e minúsculas, também criou uma conta só.

**Senha no limite.** Com 72 bytes (72 `a` ou 36 `á`), a conta é criada, entra com a senha certa e recusa a senha com o último caractere trocado.

### C10: aprovado

```
participante@catraca.test   senha errada      302 -> /entrar ['E-mail ou senha incorretos.']
organizador.a@catraca.test  senha incompleta  302 -> /entrar ['E-mail ou senha incorretos.']
naoexiste@catraca.test      catraca123        302 -> /entrar ['E-mail ou senha incorretos.']
participante@catraca.test   senha vazia       302 -> /entrar ['Preencha o campo senha.']
participante@catraca.test   catraca123%00     302 -> /entrar ['Há um caractere inválido em um dos campos.']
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

- **Participante pode cair no 403 logo depois de entrar.** Se um visitante abre `/organizador`, é mandado para `/entrar` e entra como participante, o login funciona, mas ele volta para `/organizador` e vê "Acesso negado". O acesso está certo, só o destino é ruim.
- **Mensagem em inglês.** Mandar um arquivo no campo senha mostra também "The senha field must be at least 8 kilobytes.". Não acontece pela tela.
- **Formatos incomuns de e-mail são aceitos:** `"ana"@example.com` e `ana@example.c`. O formato é permitido, por isso não pesou no veredito.
- **E-mails com acento em UTF-8 são recusados**, como `josé@example.com`. O contrato não trata desse caso.

## O que não foi verificado

- As telas não foram abertas em um navegador. Tudo foi conferido por HTTP e pelo HTML devolvido.
- A subida não foi testada em uma máquina sem as imagens base do Docker.

No fim, o produto foi derrubado, e o volume `catraca_dados` e a pasta de trabalho foram removidos. Comparei as listas de containers e de volumes antes e depois, e as duas ficaram iguais.
