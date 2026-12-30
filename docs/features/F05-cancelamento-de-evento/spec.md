# F05: Cancelamento de evento (spec)

Atende os critérios F05-1 a F05-4, X10 e X11 do [PRD](../../PRD.md).

Usa o evento, a página de gestão e a consulta de eventos à venda da [F02](../F02-eventos/spec.md), e os ingressos, as vagas e a resposta do gateway da [F03](../F03-compra-e-pagamento/spec.md).

## Cancelar

A ação `CancelarEvento` faz tudo em uma transação:

1. trava a linha do evento, buscando a partir do organizador logado;
2. confere se ele está publicado;
3. muda a situação para `cancelado`;
4. passa os ingressos `confirmed` para `refunded` e os `pending` para `cancelled`.

O brief dá até 10 segundos para os ingressos mudarem. Aqui eles mudam junto com o evento, sem fila, então não existe um momento em que o evento está cancelado e os ingressos ainda valem.

Ingressos recusados não mudam. O registro do check-in (`utilizado_em`) é mantido.

### O que acontece se algo chegar ao mesmo tempo

Compra, edição e resposta do gateway travam a mesma linha do evento. Por isso, cada uma acontece inteira antes ou inteira depois do cancelamento:

- **antes:** o ingresso criado ou confirmado entra na mudança de status;
- **depois:** a compra encontra um evento fora de venda, a edição é recusada e a resposta do gateway encontra um ingresso que não está mais pendente, então não muda nada.

Os jobs do gateway já agendados continuam na fila e terminam sem efeito.

## Quando não dá para cancelar

| Situação | Resposta |
|---|---|
| Rascunho | recusa, com a mensagem "Só um evento publicado pode ser cancelado." |
| Já cancelado | não muda nada e avisa que o evento já estava cancelado |
| Evento de outro organizador ou inexistente | 404 |

## Tela

A rota é `POST /organizador/eventos/{id}/cancelar`. A parte de cancelamento é um arquivo novo em `resources/views/organizador/evento/`, incluído na página de gestão.

- Em evento publicado, há um aviso de que o cancelamento não tem volta e de que os ingressos confirmados serão estornados. O botão só é enviado depois de marcar uma caixa de confirmação. A caixa é só uma proteção da tela, não uma regra do servidor.
- Em evento cancelado, a página mostra "Evento cancelado", sem formulário de edição e sem os botões de publicar e cancelar.

A recusa de editar e publicar um evento cancelado já existe na F02, e a lista da área do organizador continua mostrando o evento, com a situação.

## O que as próximas features usam daqui

- evento cancelado de verdade, que o check-in (F06) precisa recusar
- ingressos estornados, que o painel (F07) conta
