---
name: persistencia-db
description: Persistência no strike-stream com Cassandra, por CQL em app/Infrastructure/Persistence, valores por binding e migrations .cql do Flyway. Use ao criar ou alterar repositórios, consultas CQL, migrations, colunas uuid ou timestamp, ou o modelo de partições.
---

# Persistência no strike-stream

Motivos nas ADRs 0004 (estado), 0005 (UUIDv7), 0010 (UTC), 0020 (Cassandra) e 0021 (Flyway).

## Regras

- O banco é Cassandra. O acesso é por `CassandraConnection::execute(string $cql, array $arguments = [])`, recebido pelo construtor do repositório.
- CQL só em `app/Infrastructure/Persistence`. O CQL é fixo, e os valores vão por binding (`?`). Nunca concatene valor no texto da consulta.
- Sem models e sem query builder do Hyperf.
- **Uma página por consulta.** `execute()` lê só a primeira página do resultado. Consulta que pode passar de uma página exige rever a ADR 0020.
- **Um aggregate por partição.** Não há transação entre partições. Uma linha é gravada de forma atômica.
- **Modele a tabela pela consulta.** Cada consulta nova pede uma tabela própria, com acesso pela chave de partição. A exceção são os índices SAI de `strikes`, sempre com intervalo em `occurred_at`. `ALLOW FILTERING` não existe no projeto.
- O repositório devolve objetos do domínio, pelas factories, ou arrays. Nenhum tipo do driver (`Cassandra\Uuid`, `Cassandra\Timestamp`, `Cassandra\Rows`) sai da `Infrastructure`.

## Tipos

| Domínio | Cassandra | Conversão |
|---|---|---|
| id UUIDv7 (`Uuid`) | `uuid` | `new Cassandra\Uuid($id->value)`; leitura com `(string) $uuid` |
| `DateTimeImmutable` | `timestamp` (milissegundos) | `new Cassandra\Timestamp((int) $d->format('U'), (int) $d->format('u'))` |
| `float` | `double` | direto |

O segundo argumento de `Cassandra\Timestamp` é em **microssegundos**. O banco guarda só milissegundos, então o restante é truncado.

## Repositório

```php
final class CassandraStrikeRepository implements StrikeRepositoryInterface
{
    public function __construct(private readonly CassandraConnection $connection)
    {
    }

    public function save(Strike $strike): void
    {
        $this->connection->execute(
            'INSERT INTO strikes (id, latitude, longitude, occurred_at) VALUES (?, ?, ?, ?)',
            [
                new Uuid($strike->id->value),
                $strike->latitude,
                $strike->longitude,
                new Timestamp((int) $strike->occurredAt->format('U'), (int) $strike->occurredAt->format('u')),
            ],
        );
    }
}
```

Registre o repositório em `config/autoload/dependencies.php`.

## Migrations

Migrations são CQL, em `database/migrations/`, com nome `V<data-hora UTC>__<descrição>.cql`. A reversão fica em `database/reverts/`, com o mesmo nome trocando `V` por `U`.

```sql
CREATE TABLE strikes (
    id uuid PRIMARY KEY,
    latitude double,
    longitude double,
    occurred_at timestamp
);
```

```sql
DROP TABLE strikes;
```

```bash
docker compose run --rm flyway migrate
docker compose run --rm flyway-revert
docker compose run --rm flyway-reset
docker compose run --rm flyway-test
```

- Uma alteração de esquema por arquivo. Migration aplicada em ambiente compartilhado não é editada: crie outra.
- Não use `gen:migration` nem `bin/hyperf.php migrate`. Veja a [ADR 0021](../../../docs/adr/0021-flyway-com-cassandra.md).
- Os keyspaces `strike_stream` e `strike_stream_test` são criados pelo serviço `cassandra-init`. Não os crie em migration.

## Testes

- **Unitário**, em `test/Cases/Unit/Infrastructure`: simule `CassandraConnection` com Mockery e verifique o CQL, os tipos dos valores (`Uuid`, `Timestamp`) e o tratamento de falhas. O driver não pode ser simulado: `Session`, `FutureRows` e `Rows` devolvem tipos `final`.
- **Integração**, em `test/Cases/Integration`: leia a linha de volta com `CassandraConnection` e confira os valores, incluindo os milissegundos. Use o keyspace `strike_stream_test`.
