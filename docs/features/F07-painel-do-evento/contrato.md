# F07: Painel do evento (contrato)

## Antes de começar

- Docker com Compose, Git e `curl`.
- Um clone limpo do commit avaliado, com o produto no ar por `./bin/subir`, em `http://localhost:8600`, no modo padrão.
- Credenciais da seed e chave de parceiro no [README](../../../README.md).
- Os formulários têm proteção CSRF. Com `curl`, abra a página antes, guarde os cookies e envie o `_token` que vem no HTML.
- Cartões: `4000000000000001` aprova e `4000000000000002` recusa, rápidos. `4000000000000003` aprova e `4000000000000004` recusa, em 30 a 40 segundos.
- O painel fica na página de gestão. Recarregue a página antes de ler os números.
- Os nomes precisam aparecer exatamente assim: Confirmados, Pendentes, Check-ins, Vagas disponíveis, Receita e Estornados.

## Itens

| Item | Como verificar | Resultado esperado |
|---|---|---|
| C01 | Criar um evento com lotação 4 e abrir a gestão, antes e depois de publicar | Os seis nomes aparecem. Vagas disponíveis 4, Receita R$ 0,00 e o resto 0, nas duas situações |
| C02 | Com lotação 4 e preço R$ 100,00, comprar uma vez pela vitrine e uma pela API com final 0001. Mudar o preço para R$ 150,00 e comprar mais uma pela API | Confirmados 3, Pendentes 0, Check-ins 0, Vagas disponíveis 1, Receita R$ 350,00, Estornados 0 |
| C03 | No evento do C02, comprar com final 0004 e olhar antes e depois da resposta do gateway | Antes: Pendentes 1, Vagas disponíveis 0 e a mesma receita. Depois: Pendentes 0, Vagas disponíveis 1, e nenhum outro número muda |
| C04 | No evento do C02, comprar com final 0002 e esperar a recusa | Os números voltam a ser os do C02 |
| C05 | No evento do C02, liberar uma entrada e depois enviar o mesmo código de novo | Check-ins 1 depois da primeira e também depois da segunda. Confirmados continua 3, e a receita não muda |
| C06 | Comparar o painel do evento do C02 com `availableSeats` na API | Vagas disponíveis é igual a `availableSeats` |
| C07 | Em outro evento, vender pela API um ingresso com final 0003 e um com final 0001. Com o segundo confirmado e o primeiro ainda pendente, cancelar. Olhar em até 10 segundos e de novo 45 segundos depois da compra pendente | Nas duas vezes: Estornados 1, Receita R$ 0,00 e o resto 0, inclusive as vagas. Na API, um ingresso `refunded` e um `cancelled`, o evento fora da lista e 404 `event_not_available` em nova compra |
| C08 | Cancelar o evento do C02, que já tem uma entrada liberada | Estornados 3, Receita R$ 0,00 e o resto 0, inclusive os check-ins |
| C09 | Com lotação 5, fazer 30 compras simultâneas pela API com final 0001 e abrir a gestão várias vezes durante a rajada e a confirmação | 5 respostas 202 e 25 respostas 409. Em toda leitura, Confirmados + Pendentes + Vagas disponíveis é igual a 5. No fim, Confirmados 5 e Vagas disponíveis 0 |
| C10 | Vender em dois eventos do mesmo organizador | Cada painel conta só as vendas do próprio evento |
| C11 | Abrir a gestão de um evento do organizador A como organizador B, participante e visitante | B recebe 404, participante recebe 403 e visitante vai para `/entrar`. Nenhuma resposta traz o nome do evento ou os números |
| C12 | Vender ingressos que somem mais de R$ 1.000,00 | A receita aparece com ponto no milhar e vírgula nos centavos, como `R$ 1.350,00` |
| C13 | Rodar `./bin/gates` | Termina com código 0 e a saída mostra testes executados |

## Critérios do PRD

| Critério | Itens |
|---|---|
| F07-1 | C01, C02, C03, C04, C09, C10, C12 |
| F07-2 | C05 |
| F07-3 | C01 |
| X16 | C01, C11 |
| X17 | C02 |
| X18 | C02, C06 |
| X19 | C07, C08 |
| X20 | C05 |
