# Catraca: PRD do MVP

## O que é

A Catraca vende ingressos para eventos pequenos, como shows em bar, workshops e meetups. O organizador cria o evento e publica, o público compra pela vitrine e sistemas parceiros vendem pela nossa API. No dia, o organizador confere os códigos na entrada.

Já houve uma primeira versão, que foi descartada. Cada parte funcionava sozinha, mas evento cancelado deixava gente entrar, o painel somava estorno como receita e um show de 100 lugares vendeu 112 ingressos. Por isso este documento dá bastante atenção aos pontos em que uma feature depende da outra.

As regras do brief (R01 a R13) aparecem entre parênteses nos critérios que as verificam.

## Quem usa

- **Visitante:** vê os eventos à venda, sem login.
- **Participante:** cria conta, compra e consulta os próprios ingressos.
- **Organizador:** cria e cuida dos próprios eventos. A conta vem da seed, não há cadastro na tela.
- **Parceiro:** sistema externo que vende pela API, usando uma chave.

## Status do ingresso

| Na tela | Na API | Quando |
|---|---|---|
| pendente | `pending` | a compra foi criada e o gateway ainda não respondeu |
| confirmado | `confirmed` | o gateway aprovou |
| recusado | `declined` | o gateway recusou |
| cancelado | `cancelled` | estava pendente quando o evento foi cancelado |
| estornado | `refunded` | estava confirmado quando o evento foi cancelado |

O check-in não é um status. Ele fica registrado à parte e sai na API como `checkedIn`.

## Features

### F01: Ambiente e contas

Sobe o projeto e cuida de cadastro, login e perfis.

- **Entrega:** comandos de subir, derrubar e rodar os testes; seed; sessão do usuário; separação entre participante e organizador.
- **Usa:** nada de outras features.

Critérios:

- **F01-1:** em um clone limpo, um único comando sobe o produto com a seed carregada.
- **F01-2:** um comando derruba tudo. Depois disso, nenhuma porta responde e nenhum container do projeto continua rodando.
- **F01-3:** subir de novo funciona, e rodar a seed outra vez não dá erro nem duplica contas.
- **F01-4:** um comando roda as verificações do projeto, com os testes automatizados.
- **F01-5:** a seed cria dois organizadores e um participante, e os três conseguem entrar.
- **F01-6:** uma pessoa cria conta com nome, e-mail e senha, entra e sai. A conta criada é sempre de participante.
- **F01-7:** visitante e participante não acessam a área de organizador (R13).

### F02: Eventos

Criação, edição e publicação dos eventos, além da vitrine.

- **Entrega:** cadastro de eventos; situação do evento (rascunho, publicado ou cancelado); consulta única de eventos à venda; vitrine; página de gestão.
- **Usa:** sessão e perfis da F01.

Critérios:

- **F02-1:** o organizador cria um evento com nome, início, local, lotação e preço. Lotação menor que 1, preço zerado ou data no passado são rejeitados (R01).
- **F02-2:** a edição segue as mesmas validações da criação (R01).
- **F02-3:** o evento nasce como rascunho e não aparece na vitrine. Depois de publicado, aparece (R02).
- **F02-4:** cada evento tem uma página de gestão com URL própria, na qual o organizador edita e publica (R04).

### F03: Compra e pagamento

Venda pela vitrine, resposta do gateway e a tela "Meus ingressos".

- **Entrega:** uma única operação de compra, usada por qualquer canal; cálculo de vagas; ingresso com código, status e preço pago; resposta do gateway.
- **Usa:** conta do participante da F01; eventos à venda e formulário de edição da F02.

O gateway é simulado e olha o final do cartão:

| Final | Resultado | Tempo |
|---|---|---|
| 0001 | aprovado | 2 a 5 s |
| 0002 | recusado | 2 a 5 s |
| 0003 | aprovado | 30 a 40 s |
| 0004 | recusado | 30 a 40 s |
| outros | recusado | 2 a 5 s |

Critérios:

- **F03-1:** a compra é de um ingresso, nasce pendente e responde sem esperar o gateway (R06).
- **F03-2:** cartão que não tenha 16 dígitos é rejeitado e nenhum ingresso é criado.
- **F03-3:** com final 0001, o ingresso fica confirmado em até 5 segundos. Com final 0002, fica recusado e a vaga volta (R08).
- **F03-4:** pendentes e confirmados ocupam vaga. As vagas disponíveis são a lotação menos esses dois (R05).
- **F03-5:** sem vaga, a vitrine mostra "Ingressos esgotados" (R07).
- **F03-6:** 30 compras simultâneas em um evento de 5 lugares criam exatamente 5 ingressos. O teste é repetido várias vezes, sempre com evento novo (R07).
- **F03-7:** "Meus ingressos" mostra evento, status e código de cada compra do participante, e só dele. Os códigos não se repetem (R09).
- **F03-8:** uma compra com cartão lento não atrasa a resposta das demais.

### F04: API de parceiros

As três rotas usadas por quem vende de fora, com o contrato fixado no brief.

- **Entrega:** listagem de eventos, compra e consulta de ingresso.
- **Usa:** eventos à venda da F02; compra, vagas e ingressos da F03.

Critérios:

- **F04-1:** sem chave ou com chave errada, as três rotas respondem 401 com `unauthorized`.
- **F04-2:** `GET /api/partner/events` devolve `id`, `name`, `startsAt`, `priceCents` e `availableSeats`.
- **F04-3:** `POST /api/partner/events/{eventId}/purchases` responde 202 com `ticketId`, `code` e `status` igual a `pending` (R06).
- **F04-4:** os erros da compra são verificados nesta ordem: 422 `invalid_request`, 404 `event_not_available` e 409 `sold_out` (R07).
- **F04-5:** `GET /api/partner/tickets/{ticketId}` devolve `ticketId`, `code`, `eventId`, `status` e `checkedIn`. Ingresso inexistente responde 404 com `ticket_not_found`.

### F05: Cancelamento de evento

- **Entrega:** cancelamento do evento e mudança de status dos ingressos.
- **Usa:** evento, consulta de eventos à venda e página de gestão da F02; ingressos e resposta do gateway da F03.

Critérios:

- **F05-1:** o organizador cancela um evento publicado. Rascunho não pode ser cancelado (R11).
- **F05-2:** o cancelamento não tem volta: o evento não pode mais ser editado nem publicado (R11).
- **F05-3:** em até 10 segundos, os confirmados ficam estornados e os pendentes ficam cancelados (R11).
- **F05-4:** as vagas disponíveis de um evento cancelado são zero (R05).

### F06: Check-in

- **Entrega:** conferência do código na entrada e registro de quem entrou.
- **Usa:** página de gestão da F02; código e status da F03; ingressos vendidos pela F04; evento cancelado da F05.

O sistema mostra a mensagem da primeira situação verdadeira, nesta ordem (R10):

1. código inexistente ou de outro evento: "Ingresso inválido para este evento"
2. evento cancelado: "Evento cancelado"
3. ingresso não confirmado: "Ingresso não confirmado"
4. ingresso que já entrou: "Ingresso já utilizado"
5. nenhuma das anteriores: "Entrada liberada"

Critérios:

- **F06-1:** um código confirmado libera a entrada na primeira vez e aparece como já utilizado na segunda (R10).
- **F06-2:** um código inexistente ou de outro evento é inválido (R10).
- **F06-3:** se o mesmo código for enviado duas vezes ao mesmo tempo, só uma entrada é liberada (R10).

### F07: Painel do evento

- **Entrega:** os números do evento na página de gestão.
- **Usa:** página de gestão da F02; ingressos, preço pago e vagas da F03; vendas da F04; estornos da F05; check-ins da F06.

Critérios:

- **F07-1:** o painel mostra Confirmados, Pendentes, Check-ins, Vagas disponíveis, Receita e Estornados (R12).
- **F07-2:** quem já entrou continua contando em Confirmados (R12).
- **F07-3:** um evento sem vendas mostra tudo zerado, com as vagas iguais à lotação (R12).

## Dependências e ordem de entrega

```mermaid
graph LR
  F01 --> F02
  F01 --> F03
  F02 --> F03
  F02 --> F04
  F03 --> F04
  F02 --> F05
  F03 --> F05
  F02 --> F06
  F03 --> F06
  F04 --> F06
  F05 --> F06
  F02 --> F07
  F03 --> F07
  F04 --> F07
  F05 --> F07
  F06 --> F07
```

| Wave | Features | Observação |
|---|---|---|
| 1 | F01 | |
| 2 | F02 | |
| 3 | F03 | |
| 4 | F04 e F05 | feitas ao mesmo tempo, cada uma em sua branch e com seu PR |
| 5 | F06 | |
| 6 | F07 | |

## Critérios entre features

Cada dependência do grafo tem pelo menos um critério aqui.

| ID | Dependência | O que precisa acontecer |
|---|---|---|
| X01 | F01 → F02 | O organizador B não vê evento do A na lista nem abrindo a URL de gestão. Participante e visitante também não veem nada (R13). |
| X02 | F01 → F03 | Uma conta recém-criada compra e encontra o ingresso em "Meus ingressos". Visitante precisa entrar para comprar (R06, R09). |
| X03 | F02 → F03 | Só dá para comprar evento publicado (R02). |
| X04 | F02 → F03 | Com 2 vagas ocupadas, baixar a lotação para 1 é rejeitado e subir para 3 é aceito (R03). |
| X05 | F02 → F03 | Depois de uma mudança de preço, os ingressos antigos mantêm o valor pago e os novos usam o preço atual (R03). |
| X06 | F02 → F04 | Rascunho não aparece na listagem da API e a compra responde 404. Publicado, aparece com preço correto (R02). |
| X07 | F03 → F04 | Uma compra pendente pela API reduz `availableSeats` e, se for a última vaga, a vitrine mostra "Ingressos esgotados". Se for recusada, a vaga volta (R05, R07, R08). |
| X08 | F03 → F04 | 30 compras simultâneas pela API em um evento de 5 lugares dão 5 respostas 202 e 25 respostas 409, em pelo menos duas rodadas (R07). |
| X09 | F03 → F04 | Um ingresso comprado na vitrine pode ser consultado pela API (R09). |
| X10 | F02 → F05 | O evento cancelado sai da vitrine, e a página de gestão deixa de permitir edição (R02, R11). |
| X11 | F03 → F05 | Um ingresso pendente é cancelado junto com o evento. Quando o gateway responde, ele continua cancelado (R11). |
| X12 | F02 → F06 | O check-in fica na página de gestão e só o dono do evento consegue usar (R04, R13). |
| X13 | F03 → F06 | Ingresso pendente ou recusado resulta em "Ingresso não confirmado" (R10). |
| X14 | F04 → F06 | Um código vendido pela API libera a entrada, e a consulta passa a trazer `checkedIn` verdadeiro (R10). |
| X15 | F05 → F06 | Em evento cancelado, um ingresso que estava confirmado não entra, e a mensagem é "Evento cancelado" (R10, R11). |
| X16 | F02 → F07 | O painel aparece na página de gestão, só para o dono do evento (R04, R13). |
| X17 | F03 → F07 | Com duas vendas a R$ 100,00 e uma a R$ 150,00, a receita é R$ 350,00 (R03, R12). |
| X18 | F04 → F07 | Vendas da vitrine e da API entram na mesma conta (R12). |
| X19 | F05 → F07 | Após o cancelamento de um evento com um ingresso confirmado e um pendente, vendidos pela API, o painel mostra Estornados 1 e o resto zerado, inclusive a receita. A API mostra um `refunded` e um `cancelled`, não lista mais o evento e responde 404 a novas compras (R05, R11, R12). |
| X20 | F06 → F07 | Depois de uma entrada liberada, Check-ins sobe para 1 e Confirmados não muda (R12). |

## Decisões que o brief deixou em aberto

- O brief não limita a venda depois do início do evento. Enquanto ele estiver publicado, continua vendendo.
- Se alguém já entrou e o evento é cancelado, o ingresso vira estornado como os demais. O registro da entrada é mantido, mas o painel mostra zero check-ins, porque só conta ingressos confirmados.
- No check-in, espaços nas pontas e letras minúsculas são aceitos.
- Datas usam o horário de Brasília.

## Fora de escopo

- Publicação em servidor ou qualquer ambiente além do local.
- Pagamento real, e-mail e notificações.
- Aplicativo mobile e acabamento visual.
- Cadastro de organizador pela tela.
- Mais de um ingresso por compra e mapa de assentos.
- Cancelamento ou transferência de ingresso pelo participante.
- Atualização em tempo real. Para ver o status novo, basta recarregar a página.
