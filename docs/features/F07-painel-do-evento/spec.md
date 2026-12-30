# F07: Painel do evento (spec)

Atende os critérios F07-1 a F07-3 e X16 a X20 do [PRD](../../PRD.md).

Usa a página de gestão da [F02](../F02-eventos/spec.md), os ingressos, o preço pago e o cálculo de vagas da [F03](../F03-compra-e-pagamento/spec.md), as vendas da [F04](../F04-api-de-parceiros/spec.md), os estornos da [F05](../F05-cancelamento-de-evento/spec.md) e as entradas da [F06](../F06-check-in/spec.md).

## O que o painel mostra

| Nome na tela | Conta |
|---|---|
| Confirmados | ingressos com status confirmado, inclusive os de quem já entrou |
| Pendentes | ingressos com status pendente |
| Check-ins | ingressos confirmados com `utilizado_em` preenchido |
| Vagas disponíveis | `Evento::vagasDisponiveis()`, sem repetir a conta. É zero em evento cancelado |
| Receita | soma do `preco_centavos` dos ingressos confirmados |
| Estornados | ingressos com status estornado |

A receita usa o preço gravado em cada ingresso, não o preço atual do evento. Estornados, recusados, cancelados e pendentes não entram nela. O valor aparece no formato `R$ 1.350,00`.

Ingressos recusados e cancelados não aparecem no painel, porque o brief não pede.

Quem entrou e depois teve o evento cancelado vira estornado. Por isso, o painel de um evento cancelado mostra zero check-ins, como o PRD define.

A origem da venda não importa: vitrine e API gravam na mesma tabela e contam igual.

## Consulta

Todos os números, inclusive a lotação e as vagas ocupadas, saem de uma consulta só. Com consultas separadas, uma venda feita no meio delas poderia mostrar uma soma que não fecha, como cinco confirmados e uma vaga livre em um evento de cinco lugares.

O evento já sabe trazer as vagas ocupadas junto, com `comVagas()`. O painel segue o mesmo caminho para os outros números. Nada é guardado pronto no banco, então não há contador para ficar desatualizado.

## Tela

O painel é um arquivo novo em `resources/views/organizador/evento/`, incluído na página de gestão logo depois dos dados do evento. Não há rota nova, e o acesso é o da própria página: evento de outro organizador responde 404, sem mostrar nenhum dado.

Ele aparece em rascunho, publicado e cancelado. Em um evento sem vendas, tudo é zero e as vagas são iguais à lotação.

Os números são os do momento em que a página foi aberta. Para atualizar, basta recarregar.
