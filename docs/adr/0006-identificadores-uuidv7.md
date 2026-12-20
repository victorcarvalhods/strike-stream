# ADR 0006: Identificadores UUIDv7

- **Status:** Aceita
- **Data:** 2026-12-20

## Contexto

Um aggregate precisa de identidade desde a criação, antes de existir no banco, inclusive para registrar eventos.

## Decisão

Aggregates e entities são identificados por UUIDv7, gerado no domínio e guardado em `BINARY(16)`.

- O value object `Uuid` e sua factory usam só PHP (`random_bytes` e o relógio), sem biblioteca no `Domain`.
- Nas migrations, a coluna é `char('id', 16)->charset('binary')`, que o MySQL cria como `BINARY(16)`. O `binary()` do Hyperf cria `BLOB`.
- O repositório converte entre o formato binário e o textual. API, logs e eventos usam o textual.

## Alternativas

- **ULID em `CHAR(26)`:** mais legível, porém maior no índice.
- **Auto-increment:** menor e mais simples, mas o id só existe depois do `INSERT`.

## Consequências

- Inserções seguem aproximadamente a ordem do índice, por causa do prefixo de tempo.
- O id revela o momento de criação do registro.
- Consultar à mão exige `UUID_TO_BIN('...')` e `BIN_TO_UUID(id)`, sem o segundo argumento, que reordena os bytes.
