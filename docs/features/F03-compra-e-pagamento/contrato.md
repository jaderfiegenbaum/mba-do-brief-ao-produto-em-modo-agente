# F03: Compra e pagamento (contrato)

## Antes de começar

- Docker com Compose, Git e `curl`.
- Um clone limpo do commit avaliado, com o produto no ar por `./bin/subir`, em `http://localhost:8600`, no modo padrão.
- Credenciais da seed no [README](../../../README.md).
- Os formulários têm proteção CSRF. Com `curl`, abra a página antes, guarde os cookies e envie o `_token` que vem no HTML.
- As rotas e o nome das colunas estão na [spec](spec.md). Para consultar o banco: `docker compose exec db psql -U catraca -d catraca -c "..."`.
- Cartões: `4000000000000001` aprova e `4000000000000002` recusa, rápidos. `4000000000000003` aprova e `4000000000000004` recusa, lentos.
- A API de parceiros e o cancelamento ainda não existem. Os itens daqui usam a vitrine e o banco.

## Itens

| Item | Como verificar | Resultado esperado |
|---|---|---|
| C01 | Criar uma conta nova, comprar um evento publicado com final 0001 e abrir "Meus ingressos" | A resposta vem em menos de 1 segundo. O ingresso aparece pendente, com evento e código, e fica confirmado entre 2 e 5 segundos após a compra |
| C02 | Comprar com final 0002 e com um final não listado, como 1234 | O ingresso fica recusado entre 2 e 5 segundos após a compra, e a vaga volta |
| C03 | Comprar com finais 0003 e 0004 | Ficam pendentes, ocupando vaga, e recebem a resposta entre 30 e 40 segundos após a compra: 0003 confirmado e 0004 recusado |
| C04 | Tentar comprar com cartão vazio, com 15 e 17 dígitos, com letras e com espaços no meio | Tudo é rejeitado com mensagem, e nenhum ingresso é criado |
| C05 | Com lotação 2, fazer uma compra confirmada e uma pendente. Abrir a vitrine e a página do evento e tentar comprar por requisição direta | As vagas caem a cada compra. As páginas e a tentativa mostram "Ingressos esgotados", e nenhum ingresso é criado |
| C06 | Em um evento de lotação 5, enviar 30 compras simultâneas, com sessões já abertas. Fazer 5 rodadas, cada uma com um evento novo | Cada rodada cria exatamente 5 ingressos, e as outras 25 tentativas recebem "Ingressos esgotados". Nenhuma responde 500 |
| C07 | Com dois participantes, cada um com compras, comparar os "Meus ingressos" | Cada um vê só os próprios, com evento, status e código. Nenhum código se repete no banco |
| C08 | Fazer uma compra com final 0003 e, logo depois, outra com 0001 | A segunda é confirmada em até 5 segundos, com a primeira ainda pendente |
| C09 | Comprar com 0001 e parar o worker antes da resposta. Esperar 10 segundos e ligar o worker | O ingresso fica pendente enquanto o worker está parado e é confirmado depois que ele volta |
| C10 | Fazer uma compra com final 0003, mudar o status para `cancelled` no banco e esperar a resposta do gateway | O ingresso continua cancelado |
| C11 | Procurar o número completo do cartão nas tabelas `ingressos`, `jobs`, `failed_jobs` e `sessions` e nos logs, depois de compras válidas e de uma tentativa rejeitada. As sessões ficam em base64 | O número não aparece |
| C12 | Sem login, abrir a página do evento, tentar comprar e abrir "Meus ingressos". Repetir como organizador | Visitante é levado a entrar. Organizador recebe 403 na compra e em "Meus ingressos". Nenhum ingresso é criado |
| C13 | Tentar comprar um evento em rascunho, um inexistente e um marcado como cancelado no banco | Os três respondem 404 e nenhum ingresso é criado |
| C14 | Com 2 vagas ocupadas, editar a lotação para 1, para 2 e para 3 | 1 é rejeitado com mensagem e o evento não muda. 2 e 3 são aceitos |
| C15 | Comprar a R$ 100,00, mudar o preço para R$ 150,00 e comprar de novo | O primeiro ingresso continua com R$ 100,00 e o segundo tem R$ 150,00 |
| C16 | Rodar `./bin/gates` | Termina com código 0, e os testes incluem o de compras simultâneas |
| C17 | Rodar `./bin/derrubar` e listar os containers do projeto | Nenhum aparece, nem o worker |

## Critérios do PRD

| Critério | Itens |
|---|---|
| F03-1 | C01, C08 |
| F03-2 | C04, C11 |
| F03-3 | C01, C02, C03, C10 |
| F03-4 | C02, C03, C05 |
| F03-5 | C05 |
| F03-6 | C06, C16 |
| F03-7 | C01, C07 |
| F03-8 | C08, C09 |
| X02 | C01, C12 |
| X03 | C13 |
| X04 | C14 |
| X05 | C15 |

O C17 confirma que o critério F01-2 continua valendo com o worker.
