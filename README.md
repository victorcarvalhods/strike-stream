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
docker compose exec app php bin/hyperf.php gen:migration create_exemplo_table
docker compose exec app php bin/hyperf.php migrate
docker compose down
```

Imagem de produção:

```bash
docker build --target prod -t strike-stream .
```

## Testes e CI

`composer test:unit` roda sem banco e falha se a cobertura de `app/` ficar abaixo de 80%. `composer test:integration` usa MySQL e Redis. O CI, em `.github/workflows/ci.yml`, roda os mesmos comandos em containers.

## Banco de dados

O projeto **não usa models**. O acesso é feito pelo `Hyperf\DbConnection\Db`, dentro dos repositórios em `app/Infrastructure/Persistence`:

```php
$rows = $this->db->table('exemplo')->where('id', $id)->get();
```

## Arquitetura

DDD + Hexagonal sobre a estrutura padrão do Hyperf. As regras estão em [CLAUDE.md](CLAUDE.md) e nas skills em `.claude/skills`.

As decisões e seus motivos estão em [docs/adr](docs/adr/README.md).
