# ADR 0006: Identificadores UUIDv7

- **Status:** Aceita, com o armazenamento alterado pela [ADR 0026](0026-acesso-a-dados-com-cassandra.md) e a geração alterada pela [ADR 0028](0028-geracao-de-uuidv7-com-ramsey.md)
- **Data:** 2026-12-20

## Contexto

Um aggregate precisa de identidade desde a criação, antes de existir no banco, inclusive para registrar eventos.

## Decisão

Aggregates e entities são identificados por UUIDv7, gerado no domínio e guardado em `BINARY(16)`.

- O value object `Uuid` e sua factory não dependem de biblioteca. A geração fica atrás da interface `UuidGeneratorInterface`, do `Domain`, com implementação em `Infrastructure`. Veja a [ADR 0028](0028-geracao-de-uuidv7-com-ramsey.md).
- Nas migrations, a coluna é `uuid` do Cassandra, e o repositório converte para `Cassandra\Uuid`. Veja a [ADR 0026](0026-acesso-a-dados-com-cassandra.md).
- O repositório converte entre o tipo do driver e o textual. API, logs e eventos usam o textual.

## Alternativas

- **ULID em `CHAR(26)`:** mais legível, porém maior no índice.
- **Auto-increment:** menor e mais simples, mas o id só existe depois do `INSERT`.

## Consequências

- Inserções seguem aproximadamente a ordem do índice, por causa do prefixo de tempo.
- O id revela o momento de criação do registro.
- Consultar à mão exige a função `toString(...)` no `cqlsh`, por causa do tipo `uuid`.
