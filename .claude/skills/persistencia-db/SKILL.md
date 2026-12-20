---
name: persistencia-db
description: Persistência no strike-stream com o query builder do Hyperf\DbConnection\Db, sem models e sem raw SQL. Use ao criar ou alterar repositórios em app/Infrastructure/Persistence, migrations, consultas, transações, colunas de UUID ou de data.
---

# Persistência no strike-stream

Motivos nas ADRs 0006 (UUIDv7), 0011 (transações), 0012 (UTC), 0024 (Flyway) e 0025 (query builder e SQL nas migrations).

## Regras

- Use só o query builder do `Hyperf\DbConnection\Db`, recebido pelo construtor. Sem models.
- **Em `app/`, raw SQL só com pedido explícito do usuário.** Inclui `select('...')`, `statement`, `unprepared`, `raw`, `selectRaw` e `whereRaw`. Se o query builder não atender, explique e pergunte. A exceção é `select('SELECT 1')` no `DbDatabaseRepository`, autorizada na ADR 0025.
- O repositório devolve objetos do domínio, montados por `reconstitute()` da factory, ou arrays. Nunca `stdClass` ou `Collection`.
- Diferenças entre tabela e domínio se resolvem no repositório, sem alterar o domínio.

## Repositório

```php
final class DbStrikeRepository implements StrikeRepositoryInterface
{
    public function __construct(
        private readonly Db $db,
        private readonly StrikeFactory $factory,
    ) {
    }

    public function save(Strike $strike): void
    {
        $this->db->table('strikes')->updateOrInsert(
            ['id' => hex2bin(str_replace('-', '', $strike->id))],
            [
                'latitude' => $strike->latitude,
                'longitude' => $strike->longitude,
                'occurred_at' => $strike->occurredAt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s.u'),
            ],
        );
    }

    public function find(string $id): ?Strike
    {
        $row = $this->db->table('strikes')->where('id', hex2bin(str_replace('-', '', $id)))->first();

        if ($row === null) {
            return null;
        }

        return $this->factory->reconstitute(
            implode('-', sscanf(bin2hex($row->id), '%8s%4s%4s%4s%12s')),
            (float) $row->latitude,
            (float) $row->longitude,
            new DateTimeImmutable($row->occurred_at, new DateTimeZone('UTC')),
        );
    }
}
```

Registre em `config/autoload/dependencies.php`.

## Transações

- Só são necessárias quando o aggregate ocupa mais de uma tabela: `$this->db->transaction(function () use ($strike): void { ... })`.
- Ficam no repositório, uma por aggregate, nunca no caso de uso.
- Dentro delas não há HTTP, eventos nem novas corrotinas: a conexão pertence à corrotina, e uma filha gravaria fora da transação.

## Migrations

Migrations são arquivos SQL do Flyway, em `database/migrations/`, com nome `V<data-hora UTC>__<descrição>.sql`. A reversão fica em `database/reverts/`, com o mesmo nome trocando `V` por `U`.

```sql
CREATE TABLE strikes (
    id BINARY(16) NOT NULL PRIMARY KEY,
    latitude DECIMAL(9, 6) NOT NULL,
    longitude DECIMAL(9, 6) NOT NULL,
    occurred_at DATETIME(6) NOT NULL,
    INDEX strikes_occurred_at_index (occurred_at)
);
```

```sql
DROP TABLE strikes;
```

```bash
docker compose run --rm flyway migrate
docker compose run --rm flyway-revert
```

- **UUID:** `BINARY(16)`. Não use `BLOB` nem `CHAR(36)`.
- **Datas:** `DATETIME(6)`, sempre em UTC.
- Tabelas e colunas em inglês, `snake_case`, com tabelas no plural.
- Unicidade e existência são garantidas por constraint.
- Uma alteração de esquema por arquivo. Uma migration já aplicada em ambiente compartilhado não é editada: crie outra.
- Não use `gen:migration` nem `bin/hyperf.php migrate`. Veja a [ADR 0024](../../../docs/adr/0024-migrations-com-flyway.md).

## Testes

- **Unitário**, em `test/Cases/Unit/Infrastructure`, com `Db` simulado por Mockery: conversão dos dados e tratamento de falhas. Conta para os 80% de cobertura (ADR 0023).
- **Integração**, em `test/Cases/Integration`, com o banco `strike_stream_test`: prova que cada consulta funciona. Não repita o que o unitário já cobre.
