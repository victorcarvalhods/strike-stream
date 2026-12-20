# ADR 0003: Acesso a dados com Db, sem models

- **Status:** Substituída por [ADR 0025](0025-query-builder-e-sql-em-migrations.md)
- **Data:** 2026-12-20

## Contexto

Models Active Record misturam dados, persistência e regra de negócio, o que conflita com os aggregates do domínio.

## Decisão

Usar somente `Hyperf\DbConnection\Db`, dentro de `app/Infrastructure/Persistence`. Não criar models nem usar `gen:model`.

- O `Db` é recebido pelo construtor, não chamado de forma estática.
- Pode-se usar o query builder ou SQL. Valores externos vão sempre por binding, nunca concatenados.
- O repositório converte as linhas em objetos do domínio, pelas factories, ou em arrays. Nenhum `stdClass` ou `Collection` sai dele.
- O esquema muda apenas por migrations. Uma migration já aplicada em ambiente compartilhado não é editada: cria-se outra.

## Consequências

- As consultas ficam explícitas e o domínio não conhece o banco.
- O mapeamento é manual, sem relações, casts ou timestamps automáticos.
