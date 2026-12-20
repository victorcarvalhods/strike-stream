# ADR 0020: Acesso a dados com query builder, sem models

- **Status:** Substituída pela [ADR 0025](0025-query-builder-e-sql-em-migrations.md)
- **Data:** 2026-12-20

Substitui a [ADR 0003](0003-acesso-a-dados-com-db.md).

## Contexto

Models Active Record misturam dados, persistência e regra de negócio, o que conflita com os aggregates do domínio. A ADR 0003 já os proibia, mas deixava livre a escolha entre query builder e SQL. SQL em texto é mais difícil de compor e revisar, e facilita injeção por concatenação.

## Decisão

Usar somente o query builder de `Hyperf\DbConnection\Db`, dentro de `app/Infrastructure/Persistence`. Não criar models nem usar `gen:model`.

- **Não usar raw SQL, a menos que o usuário peça explicitamente.** Isso inclui `Db::select('...')`, `statement`, `unprepared`, `Db::raw`, `selectRaw`, `whereRaw` e similares, também nas migrations.
- Exceção autorizada pelo usuário: `DbDatabaseRepository` verifica a conexão com `select('SELECT 1')`, sem valores externos. Nenhum outro raw SQL é permitido.
- Se o query builder não atender ou o ganho de desempenho for relevante, o agente explica o motivo e pergunta antes de escrever SQL.
- No raw SQL autorizado, valores externos vão sempre por binding, nunca concatenados.
- O `Db` é recebido pelo construtor, não chamado de forma estática.
- O repositório converte as linhas em objetos do domínio, pelas factories, ou em arrays. Nenhum `stdClass` ou `Collection` sai dele.
- O esquema muda apenas por migrations. Uma migration já aplicada em ambiente compartilhado não é editada: cria-se outra.

## Consequências

- As consultas têm um estilo único e usam binding por padrão.
- O mapeamento é manual, sem relações, casts ou timestamps automáticos.
- Consultas avançadas do MySQL exigem autorização.
