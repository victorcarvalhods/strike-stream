# ADR 0020: Acesso a dados com Cassandra

- **Status:** Aceita
- **Data:** 2026-12-20

## Contexto

A carga é quase só escrita, contínua, de dados que não mudam depois de gravados. O Cassandra escreve rápido e escala adicionando nós, e o query builder do Hyperf não o atende. Models Active Record misturariam dados, persistência e regra de negócio, o que conflita com os aggregates do domínio.

Provas de conceito com a extensão PHP mostraram que `execute()` bloqueia o worker inteiro, enquanto `executeAsync()->get()` suspende só a corrotina, e que `connectAsync()` persistente, com várias corrotinas no primeiro acesso, trava para sempre.

## Decisão

- **Sem models.** Os repositórios ficam em `app/Infrastructure/Persistence`, escrevem CQL fixo e passam os valores por binding, nunca por concatenação.
- **Sessão persistente do driver.** Ela não é aberta em construtor nem no processo master, para o `/health` responder 503, e não 500, com o banco fora.
- **Consultas só assíncronas**, por `executeAsync()->get()`.
- **Uma página por consulta.** Uma consulta que possa passar de uma página exige rever esta ADR.
- **Um aggregate por partição.** Não há transação entre partições. Um caso de uso que grave em duas partições exige rever esta ADR.
- **Ids em `uuid`, datas em `timestamp`, com milissegundos.**
- **Uma tabela por consulta, com acesso pela chave de partição.** A exceção, autorizada pelo usuário, é `strikes`, consultada por data, região e estação com índices SAI. Essas consultas sempre têm intervalo de data e nunca usam `ALLOW FILTERING`.
- **`IF NOT EXISTS` só quando a regra de unicidade justificar** o custo do consenso.

## Alternativas

- **MySQL, com Cassandra só para o histórico:** dois bancos para um mesmo domínio, sem ganho claro.
- **Driver em PHP puro:** não há um maduro para o protocolo nativo com Swoole.
- **Tabela `strikes_by_hour`, no lugar dos índices:** duplicaria a escrita enquanto o volume é baixo. É o caminho quando a leitura degradar.

## Consequências

- O mapeamento é manual, sem relações nem casts.
- A consistência entre aggregates é eventual.
- A consulta pelos índices passa por todos os nós, e a latência cresce com o volume. Rever quando a consulta do dia passar do limite aceitável ou o cluster ganhar nós.

## Pendente

- O timeout de requisição não foi verificado com uma consulta lenta.
- Autenticação, TLS e cluster com mais de um nó não foram testados.
