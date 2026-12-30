# F03: Compra e pagamento (spec)

Atende os critérios F03-1 a F03-8 e X02 a X05 do [PRD](../../PRD.md). Cuida da venda pela vitrine, do controle de vagas, da resposta do gateway e da tela "Meus ingressos".

Usa o login da [F01](../F01-ambiente-e-contas/spec.md) e, da [F02](../F02-eventos/spec.md), os eventos à venda, a página pública do evento e a trava da edição.

## Tabela `ingressos`

| Coluna | Tipo | Observação |
|---|---|---|
| `id` | texto, chave primária | `tkt_` mais 12 letras minúsculas ou números, sorteados |
| `evento_id` | referência a `eventos` | |
| `comprador_id` | referência a `users`, opcional | vazio nas vendas pela API de parceiros |
| `comprador_email` | texto | |
| `codigo` | texto, único | 8 letras maiúsculas ou números, sem 0, O, 1, I e L, que se confundem |
| `status` | `pending`, `confirmed`, `declined`, `cancelled` ou `refunded` | nasce como `pending` |
| `preco_centavos` | inteiro | preço do evento na hora da compra |
| `utilizado_em` | data e hora, opcional | preenchido no check-in, que é da F06 |

O status é guardado com o valor da API. O enum `StatusIngresso` tem esse valor e o rótulo que aparece na tela, para que os dois não sejam escritos à mão em vários lugares.

O número do cartão não é gravado em lugar nenhum: nem no ingresso, nem na fila, nem no log, nem na sessão quando o formulário volta com erro.

## Vagas

- `Evento::vagasOcupadas()` conta os ingressos pendentes e confirmados.
- `Evento::vagasDisponiveis()` é a lotação menos as ocupadas. Em evento cancelado, é zero.

São as únicas contas de vagas do projeto. Em listas, a contagem vem junto na consulta dos eventos, para não fazer uma consulta por evento.

## Compra

Uma única ação, `ComprarIngresso`, atende a vitrine agora e a API na F04. Ela recebe o id do evento, o cartão, o e-mail e, se houver, o participante. Dentro de uma transação:

1. busca o evento em `Evento::aVenda()` e trava a linha dele (`lockForUpdate`);
2. se não encontrar, falha com `EventoIndisponivel`;
3. conta as vagas ocupadas em uma consulta separada, depois da trava;
4. se não houver vaga, falha com `IngressosEsgotados`;
5. cria o ingresso pendente, com o preço atual do evento;
6. entrega a cobrança ao gateway.

### Por que a lotação não estoura

Duas compras do mesmo evento não passam juntas pelo passo 1. A segunda espera a primeira terminar, e só então conta as vagas, já com o ingresso da primeira gravado. A contagem precisa vir depois da trava: se viesse antes ou na mesma consulta, poderia usar um número antigo. Compras de eventos diferentes não esperam umas pelas outras.

### Ordem das travas

Quem muda ingresso trava primeiro o evento e depois o ingresso, sempre nessa ordem. Vale para a compra, a resposta do gateway, a edição, o cancelamento (F05) e o check-in (F06). Com todos na mesma ordem, não há risco de um travar o outro.

## Gateway

`Gateway` é uma interface com um método, `cobrar`. A implementação padrão é `GatewaySimulado`, que não precisa de chave nenhuma. Ela olha o final do cartão, decide o resultado e agenda o job `ReceberRespostaDoGateway` com atraso. O job leva só o id do ingresso e o resultado.

A fila fica no próprio PostgreSQL, e o job é gravado na mesma transação da compra. Assim não existe ingresso sem cobrança agendada, nem cobrança de ingresso que não foi criado. O job não usa `sleep`: ele só fica disponível na hora certa, então um cartão lento não ocupa o worker.

| Final | Resultado | Atraso agendado |
|---|---|---|
| 0001 | aprovado | 3 s |
| 0002 e os não listados | recusado | 3 s |
| 0003 | aprovado | de 32 a 37 s |
| 0004 | recusado | de 32 a 37 s |

A fila guarda o horário em segundos inteiros, então o atraso real pode ser até 1 segundo menor que o agendado. O worker procura jobs a cada meio segundo. Com esses valores, a resposta fica dentro dos prazos do brief (2 a 5 s e 30 a 40 s). Os atrasos ficam em `config/gateway.php` e podem mudar por variável de ambiente, para testes. O padrão é o da tabela.

Quando o job roda, ele trava o evento e depois o ingresso, e só muda o status se o ingresso ainda estiver pendente. Resposta repetida ou atrasada não tem efeito. Se houver uma falha passageira, o job tenta de novo.

## Worker

O Compose ganha o serviço `worker`, com a mesma imagem do `app`. Ele sobe depois que o `app` está pronto, porque precisa das tabelas. Se o worker cair, os jobs continuam no banco e são processados quando ele voltar.

## Telas

| Rota | Quem acessa | O que faz |
|---|---|---|
| `GET /eventos/{id}` | todos | mostra as vagas e o formulário de compra |
| `POST /eventos/{id}/comprar` | participante | compra e leva para "Meus ingressos" |
| `GET /meus-ingressos` | participante | lista os próprios ingressos, do mais novo para o mais antigo |

- Visitante vê um link para entrar no lugar do formulário e, se tentar comprar, vai para `/entrar`. Organizador recebe 403 nas duas rotas de participante.
- Sem vaga, "Ingressos esgotados" aparece no lugar do formulário e também na vitrine. Quem estava com a página aberta e tenta comprar recebe a mesma mensagem.
- Evento fora de venda responde 404.
- O cartão precisa ter 16 dígitos. Fora disso, o formulário volta com uma mensagem.
- "Meus ingressos" mostra evento, data, status, código e valor pago. O menu ganha um link para ela.

## Mudança na edição do evento (F02)

Depois de travar o evento, a edição recusa uma lotação menor que as vagas ocupadas. A mudança de preço não altera os ingressos já vendidos.

## Teste de concorrência

O teste usa processos de verdade, cada um com a própria conexão, porque uma transação de teste compartilhada esconderia o problema. São várias rodadas, cada uma com um evento novo. Ele precisa falhar se a trava for retirada; isso deve ser conferido uma vez durante a implementação.

## O que as próximas features usam daqui

- `ComprarIngresso`, `EventoIndisponivel` e `IngressosEsgotados`
- `Evento::vagasOcupadas()` e `Evento::vagasDisponiveis()`
- `Ingresso`, `StatusIngresso`, `Evento::ingressos()` e `IngressoFactory`
- a regra de validação do cartão
- a ordem das travas
