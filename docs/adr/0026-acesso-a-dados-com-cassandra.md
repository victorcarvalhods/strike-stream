# ADR 0026: Acesso a dados com Cassandra

- **Status:** Aceita
- **Data:** 2026-12-20

Substitui a [ADR 0025](0025-query-builder-e-sql-em-migrations.md) e a [ADR 0011](0011-transacoes.md). Altera o armazenamento definido nas [ADR 0006](0006-identificadores-uuidv7.md) e [ADR 0012](0012-datas-em-utc.md).

## Contexto

O banco passou a ser Cassandra 5.0, acessado pela extensão PHP `he4rt/scylladb-php-driver` na versão `v1.5.1`, com o backend `cassandra`, que é o driver da DataStax. O query builder de `Hyperf\DbConnection\Db` não atende Cassandra, e o MySQL foi removido do projeto.

Testes de prova de conceito mostraram:

- `execute()` bloqueia o worker inteiro; `executeAsync()->get()` suspende só a corrotina.
- `connectAsync()` persistente, com várias corrotinas no primeiro acesso, trava para sempre. `connect()` persistente bloqueia cerca de 60 ms no primeiro acesso de cada worker e depois é imediato.
- A sessão persistente se reconecta sozinha quando o Cassandra volta.
- Iterar um `Cassandra\Rows` percorre só a primeira página.
- `Cassandra\Timestamp` recebe microssegundos no segundo argumento, e o banco guarda milissegundos.

## Decisão

- **CQL em `app/Infrastructure/Persistence`.** Os repositórios escrevem CQL fixo e passam os valores por binding (`?`), nunca por concatenação. Esta decisão substitui a regra de raw SQL da ADR 0025: o CQL não é um query builder e não há alternativa no projeto.
- **Uma sessão por worker.** `CassandraConnection::execute()` chama `Cluster::connect($keyspace)` a cada consulta. A extensão reaproveita a sessão persistente do worker, então a classe não guarda estado mutável ([ADR 0005](0005-estado-e-corrotinas.md)).
- **Não abrir a sessão em construtor nem no processo master.** Com o banco fora, isso faria `/health` responder 500 em vez de 503.
- **Consultas só por `executeAsync()->get()`.** `execute()` bloqueia o worker.
- **Uma página por consulta.** A `Infrastructure` lê só a primeira página de `Rows`. Consulta que pode devolver mais de uma página exige nova ADR.
- **Timeouts de 2 s** para conexão e requisição (`config/autoload/cassandra.php`). O limite de descritores do container de `app` é 65535 (`ulimits.nofile`), porque cada requisição simultânea usa uma conexão.
- **Um aggregate por partição.** Cassandra não tem transação entre partições; uma linha é gravada de forma atômica. Um caso de uso que grave em duas partições precisa de nova ADR, e a ADR 0011 deixa de valer.
- **Ids em `uuid`, datas em `timestamp`, com milissegundos.** A API também devolve milissegundos. Microssegundos recebidos são truncados pelo banco.
- **Consulta por chave de partição.** `strikes` tem `id` como chave de partição. Consultas por data ou região exigem outras tabelas, desenhadas por consulta.
- **Unicidade com `IF NOT EXISTS` só quando necessária.** O custo é uma operação de consenso por escrita, então a regra precisa ser justificada.
- **Testes.** Os repositórios são testados com `CassandraConnection` simulado por Mockery. O driver não permite simular `Session` nem o futuro de `executeAsync`, porque `Cassandra\FutureRows` e `Cassandra\Rows` são `final`. Por isso, o caminho de sucesso da consulta real é coberto só pela integração, com Cassandra de verdade.
- **Logs.** `CassandraConnection` registra CQL e tempo em `debug`, no canal `sql`.

## Alternativas

- **Manter MySQL e acrescentar Cassandra só para o histórico de strikes:** dois bancos para um mesmo domínio, sem ganho claro.
- **ScyllaDB:** o mesmo driver fala com ele, mas o projeto ainda não tem necessidade de Scylla. A troca não muda o código.
- **Driver de biblioteca PHP pura:** não há driver maduro para o protocolo nativo do Cassandra com Swoole.

## Consequências

- O CQL fica na `Infrastructure`, sem query builder. O mapeamento é manual, como antes.
- Não há transação entre aggregates nem entre partições. A consistência é eventual, como já dizia a ADR 0011 para aggregates.
- Consultas livres não existem: cada consulta nova pede uma tabela própria, desenhada antes do código.
- Milissegundos são o limite do armazenamento. Precisão maior exige nova ADR.
- Uma migration aplicada em ambiente compartilhado não é editada, como antes ([ADR 0027](0027-flyway-com-cassandra.md)).

## Pendente

- O timeout de requisição (`withRequestTimeout`) não foi verificado com uma consulta lenta.
- Autenticação, TLS e cluster com mais de um nó não foram testados.
