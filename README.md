# strike-stream

API em [Hyperf](https://github.com/hyperf/hyperf) (PHP 8.4 + Swoole). Roda inteiramente em Docker: não é preciso ter PHP, Composer, Cassandra ou Redis na máquina.

## Subindo

```bash
cp .env.example .env
```

```bash
docker compose up -d --build
```

Verifique em http://localhost:9501/health. Alterações em `app/` e `config/` reiniciam o servidor automaticamente.

## Comandos

```bash
docker compose logs -f app
docker compose exec app composer test
docker compose exec app composer test:unit
docker compose exec app composer test:integration
docker compose exec app composer analyse
docker compose exec app composer cs-fix
docker compose exec app composer require vendor/pacote
docker compose down
```

Migrations, com o Flyway (CQL):

```bash
docker compose run --rm flyway info
docker compose run --rm flyway migrate
docker compose run --rm flyway validate
docker compose run --rm flyway repair
docker compose run --rm flyway-revert
docker compose run --rm flyway-reset
docker compose run --rm flyway-test
```

Imagem de produção:

```bash
docker build --target prod -t strike-stream .
```

## Testes e CI

`composer test:unit` roda sem banco e falha se a cobertura de `app/` ficar abaixo de 80%. `composer test:integration` usa Cassandra e Redis. O CI, em `.github/workflows/ci.yml`, roda os mesmos comandos em containers.

## Banco de dados

O banco é Cassandra 5.0. Os keyspaces `strike_stream` (desenvolvimento) e `strike_stream_test` (testes) são criados pelo serviço `cassandra-init`.

O esquema muda só por migrations CQL do Flyway, em `database/migrations/`, com nome `V<data-hora UTC>__<descrição>.cql`. Cada reversão fica em `database/reverts/`, com `U` no lugar de `V`:

```sql
CREATE TABLE exemplos (
    id uuid PRIMARY KEY
);
```

- `flyway-revert` desfaz a última migration aplicada. Serve para desenvolvimento e não recupera dados.
- `flyway-reset` apaga o keyspace de desenvolvimento e reaplica tudo. `flyway-test` faz o mesmo no `strike_stream_test`.
- Os comandos do Flyway ficam em serviços com perfil `tools`, fora do `docker compose up`.
- Não use `php bin/hyperf.php migrate` nem `gen:migration`: o projeto usa só o Flyway. Veja a [ADR 0027](docs/adr/0027-flyway-com-cassandra.md).

O projeto **não usa models**. O CQL fica em `app/Infrastructure/Persistence`, com valores por binding, e é executado por `CassandraConnection`:

```php
$rows = $this->connection->execute('SELECT id FROM strikes WHERE id = ?', [new Uuid($id)]);
```

Cada consulta lê uma página, e cada tabela é desenhada para as consultas que a usam. Veja a [ADR 0026](docs/adr/0026-acesso-a-dados-com-cassandra.md).

## Arquitetura

DDD + Hexagonal sobre a estrutura padrão do Hyperf. As regras estão em [CLAUDE.md](CLAUDE.md) e nas skills em `.claude/skills`.

As decisões e seus motivos estão em [docs/adr](docs/adr/README.md).
