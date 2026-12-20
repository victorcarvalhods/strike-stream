# strike-stream

API em [Hyperf](https://github.com/hyperf/hyperf) (PHP 8.4 + Swoole). Roda inteiramente em Docker: não é preciso ter PHP, Composer, MySQL ou Redis na máquina.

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

Migrations, com o Flyway:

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

`composer test:unit` roda sem banco e falha se a cobertura de `app/` ficar abaixo de 80%. `composer test:integration` usa MySQL e Redis. O CI, em `.github/workflows/ci.yml`, roda os mesmos comandos em containers.

## Banco de dados

O esquema muda só por migrations do Flyway, em `database/migrations/`, com SQL e nome `V<data-hora UTC>__<descrição>.sql`. Cada reversão fica em `database/reverts/`, com `U` no lugar de `V`:

```sql
CREATE TABLE exemplos (
    id BINARY(16) NOT NULL PRIMARY KEY
);
```

- `flyway-revert` desfaz a última migration aplicada. Serve para desenvolvimento e não recupera dados.
- `flyway-reset` apaga o banco de desenvolvimento e reaplica tudo. `flyway-test` faz o mesmo no `strike_stream_test`.
- Os comandos do Flyway ficam em serviços com perfil `tools`, fora do `docker compose up`.
- Não use `php bin/hyperf.php migrate` nem `gen:migration`: o projeto usa só o Flyway. Veja a [ADR 0024](docs/adr/0024-migrations-com-flyway.md).

O projeto **não usa models**. O acesso é feito pelo `Hyperf\DbConnection\Db`, dentro dos repositórios em `app/Infrastructure/Persistence`:

```php
$rows = $this->db->table('exemplo')->where('id', $id)->get();
```

## Arquitetura

DDD + Hexagonal sobre a estrutura padrão do Hyperf. As regras estão em [CLAUDE.md](CLAUDE.md) e nas skills em `.claude/skills`.

As decisões e seus motivos estão em [docs/adr](docs/adr/README.md).
