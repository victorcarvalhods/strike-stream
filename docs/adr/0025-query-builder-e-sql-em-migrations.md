# ADR 0025: Acesso a dados com query builder e SQL nas migrations

- **Status:** Substituída pela [ADR 0026](0026-acesso-a-dados-com-cassandra.md)
- **Data:** 2026-12-20

Substitui a [ADR 0020](0020-query-builder-sem-raw-sql.md). Mantém o conteúdo dela, com a mudança indicada abaixo.

## Contexto

Models Active Record misturam dados, persistência e regra de negócio, o que conflita com os aggregates do domínio. Por isso a aplicação acessa o banco só pelo query builder. O esquema, porém, passou a ser escrito em SQL nas migrations do Flyway ([ADR 0024](0024-migrations-com-flyway.md)), onde o query builder não se aplica.

## Decisão

Usar somente o query builder de `Hyperf\DbConnection\Db`, dentro de `app/Infrastructure/Persistence`. Não criar models nem usar `gen:model`.

- **Em `app/`, não usar raw SQL, a menos que o usuário peça explicitamente.** Isso inclui `Db::select('...')`, `statement`, `unprepared`, `Db::raw`, `selectRaw`, `whereRaw` e similares.
- Em `database/migrations/` e `database/reverts/`, o esquema é escrito em SQL, por ser o formato do Flyway.
- Exceção autorizada pelo usuário: `DbDatabaseRepository` verifica a conexão com `select('SELECT 1')`, sem valores externos. Nenhum outro raw SQL é permitido em `app/`.
- Se o query builder não atender ou o ganho de desempenho for relevante, o agente explica o motivo e pergunta antes de escrever SQL.
- No raw SQL autorizado, valores externos vão sempre por binding, nunca concatenados.
- O `Db` é recebido pelo construtor, não chamado de forma estática.
- O repositório converte as linhas em objetos do domínio, pelas factories, ou em arrays. Nenhum `stdClass` ou `Collection` sai dele.
- O esquema muda apenas por migrations do Flyway. Uma migration já aplicada em ambiente compartilhado não é editada: cria-se outra.

## Consequências

- As consultas têm um estilo único e usam binding por padrão.
- O mapeamento é manual, sem relações, casts ou timestamps automáticos.
- Consultas avançadas do MySQL exigem autorização.
