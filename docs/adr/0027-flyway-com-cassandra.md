# ADR 0027: Migrations com Flyway e Cassandra

- **Status:** Aceita
- **Data:** 2026-12-20

Substitui a [ADR 0024](0024-migrations-com-flyway.md).

## Contexto

O esquema do Cassandra muda por CQL, e a imagem `cassandra:5.0` não executa scripts de inicialização que criem keyspaces. O Flyway precisa de um keyspace existente, e a reversão precisa ler o histórico no próprio Cassandra. A ADR 0024 descrevia o fluxo do MySQL, com `mysql` como cliente da reversão.

## Decisão

- Usar o Flyway na edição gratuita, pela imagem `flyway/flyway:13.15.0-alpine`, em versão fixa.
- Migrations em CQL, em `database/migrations/`, com o nome `V<data-hora UTC>__<descrição>.cql`. O sufixo `.cql` vem de `FLYWAY_SQL_MIGRATION_SUFFIXES`, na imagem `migrations` e nos serviços do `docker-compose.yml`.
- Uma alteração de esquema por arquivo.
- Reversões em `database/reverts/`, com o mesmo nome trocando `V` por `U`.
- Os keyspaces são criados pelo serviço `cassandra-init`, com `IF NOT EXISTS`, `SimpleStrategy` e fator de replicação 1, a partir de `docker/cassandra/init/keyspaces.cql`. O Flyway não cria keyspace e falha se ele não existir.
- A URL do Flyway é `cassandra://cassandra:9042/<keyspace>?localdatacenter=datacenter1`, com `FLYWAY_DEFAULT_SCHEMA` no mesmo keyspace.
- `docker/flyway/revert.sh` desfaz a última migration aplicada. Lê `flyway_schema_history` com `cqlsh` e roda na imagem `cassandra:5.0`. Se a consulta ao histórico falhar, o script para com erro; não há `|| true` sobre a conexão.
- Os comandos ficam em serviços do `docker-compose.yml` com `profiles: [tools]`, fora do `docker compose up`.
- `clean` fica bloqueado por `FLYWAY_CLEAN_DISABLED` e só é liberado em `flyway-reset` e `flyway-test`.
- `migrate`, `gen:migration` e os demais comandos de migration do Hyperf não são usados.

## Alternativas

- **Criar o keyspace com uma migration:** o Flyway precisa do keyspace antes de abrir a conexão, então o ciclo não fecha.
- **Migrations em Java ou em scripts próprios:** mais código para manter, sem ganho sobre CQL puro.

## Consequências

- `undo` não existe na edição gratuita. A reversão é um script próprio, que altera `flyway_schema_history` diretamente. A versão da imagem é fixa, e o script precisa ser testado a cada atualização.
- A reversão é para desenvolvimento e não recupera dados. Em ambiente compartilhado, a correção é uma migration nova.
- Uma migration que falha no meio pode deixar objetos criados. `repair` limpa o histórico, mas não desfaz esses objetos.
- O keyspace de teste é criado com o de desenvolvimento, pelo mesmo serviço.
