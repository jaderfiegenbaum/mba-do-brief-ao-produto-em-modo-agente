# F06: Check-in (spec)

Atende os critérios F06-1 a F06-3 e X12 a X15 do [PRD](../../PRD.md).

Usa a página de gestão da [F02](../F02-eventos/spec.md), o código e o status dos ingressos da [F03](../F03-compra-e-pagamento/spec.md), as vendas da [F04](../F04-api-de-parceiros/spec.md) e o evento cancelado da [F05](../F05-cancelamento-de-evento/spec.md).

## Conferência do código

A ação `FazerCheckin` recebe o organizador, o id do evento e o código, e devolve um resultado. Em uma transação:

1. trava o evento, buscando a partir do organizador logado;
2. procura o código entre os ingressos desse evento e trava o ingresso;
3. devolve a primeira situação verdadeira, nesta ordem:

| Ordem | Situação | Mensagem |
|---|---|---|
| 1 | o código não existe ou é de outro evento | Ingresso inválido para este evento |
| 2 | o evento está cancelado | Evento cancelado |
| 3 | o ingresso não está confirmado | Ingresso não confirmado |
| 4 | `utilizado_em` já está preenchido | Ingresso já utilizado |
| 5 | nenhuma das anteriores | Entrada liberada |

Só a última grava alguma coisa: preenche `utilizado_em` com a hora atual. O status do ingresso não muda.

As situações e as mensagens ficam em um enum, `ResultadoDoCheckin`. O texto não é repetido em outro lugar.

A trava segue a ordem do projeto, primeiro o evento e depois o ingresso. Com ela:

- se o mesmo código for enviado duas vezes ao mesmo tempo, a segunda conferência espera a primeira e encontra o ingresso já utilizado;
- se o evento for cancelado durante a conferência, a entrada é liberada antes do cancelamento ou recusada depois dele.

## Código digitado

Espaços nas pontas são ignorados, e letras minúsculas viram maiúsculas. Um código vazio é tratado como inexistente. Texto com caractere inválido é recusado pela proteção que já vale para todos os formulários.

O brief não limita o check-in ao dia do evento, então ele funciona a qualquer momento depois da publicação.

## Tela

A rota é `POST /organizador/eventos/{id}/check-in`. Evento de outro organizador ou inexistente responde 404.

A parte de check-in é um arquivo novo em `resources/views/organizador/evento/`, incluído na página de gestão:

- em evento publicado, há um campo para o código. Depois do envio, a página volta com o código conferido e a mensagem, e o campo fica vazio e com o foco, pronto para o próximo;
- em evento cancelado, a mensagem "Evento cancelado", que já aparece na página, fica no lugar do campo. Um envio feito por uma página aberta antes do cancelamento segue a lista acima e mostra o resultado;
- em rascunho, a parte não aparece, porque não há ingressos.

O resultado volta pela sessão, como os outros avisos do produto. Se o mesmo navegador enviar vários códigos no mesmo instante, uma página pode aparecer sem a mensagem, mas o registro de quem entrou continua certo. Para isso não acontecer com um clique duplo, os botões de todos os formulários são desativados depois do envio. Isso também evita comprar dois ingressos sem querer. Cada pessoa na entrada usa o próprio aparelho, com a própria sessão.

## O que as próximas features usam daqui

- `utilizado_em` preenchido, que o painel (F07) conta e a API já devolve como `checkedIn`
