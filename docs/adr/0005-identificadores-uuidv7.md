# ADR 0005: Identificadores UUIDv7

- **Status:** Aceita
- **Data:** 2026-12-20

## Contexto

Um aggregate precisa de identidade desde a criação, antes de existir no banco, inclusive para registrar eventos.

## Decisão

Aggregates e entities são identificados por UUIDv7, gerado no domínio e guardado como `uuid` no banco.

- O `Domain` não depende de biblioteca: a geração fica atrás de uma interface em `Domain/Gateway`, implementada na `Infrastructure` com `ramsey/uuid`.
- API, logs e eventos usam a forma textual. O tipo do driver não sai do repositório.

## Alternativas

- **ULID:** mais legível, mas sem tipo próprio no Cassandra.
- **Auto-increment:** o id só existiria depois da gravação, e o Cassandra não o oferece.
- **Gerar o UUIDv7 em PHP puro:** dispensa a biblioteca, mas exige controlar os bits de versão e variante, que ela já resolve e testa.
- **Importar a biblioteca no `Domain`:** viola a regra de que o domínio não depende de bibliotecas externas.

## Consequências

- Trocar a biblioteca muda só a `Infrastructure` e o registro.
- O id revela um instante, por causa do prefixo de tempo.
