# ADR 0028: Geração de UUIDv7 com ramsey/uuid

- **Status:** Aceita
- **Data:** 2026-12-20

Substitui a regra de geração da [ADR 0006](0006-identificadores-uuidv7.md) e mantém o restante dela.

## Contexto

A ADR 0006 gerava o UUIDv7 com PHP puro, para que o `Domain` não dependesse de biblioteca. A geração manual exige bit a bit de versão e variante, e o projeto não precisa desse controle. A biblioteca `ramsey/uuid` é a implementação mais usada do UUID em PHP e já fornece `uuid7()`.

## Decisão

- A factory `App\Domain\Factory\UuidFactory` gera os ids com `Ramsey\Uuid\Uuid::uuid7()`, versão `^4.7`.
- O value object `Uuid` continua no `Domain`, só guardando a string.
- A biblioteca é usada somente na factory. Nenhuma outra classe de `Domain` ou `Application` importa `ramsey/uuid`.

## Alternativas

- **PHP puro, como na 0006:** sem dependência, mas com código de bits que a biblioteca já resolve e testa.

## Consequências

- O `Domain` depende de `ramsey/uuid`, uma exceção à regra de não usar bibliotecas no domínio, que a 0006 e o [CLAUDE.md](../../CLAUDE.md) mencionam.
- Os testes da factory continuam verificando a versão 7 e o timestamp.
