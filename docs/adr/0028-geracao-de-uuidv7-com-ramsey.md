# ADR 0028: Geração de UUIDv7 com ramsey/uuid

- **Status:** Aceita
- **Data:** 2026-12-20

Substitui a regra de geração da [ADR 0006](0006-identificadores-uuidv7.md) e mantém o restante dela.

## Contexto

A ADR 0006 gerava o UUIDv7 com PHP puro, para que o `Domain` não dependesse de biblioteca. A geração manual exige controle de bits de versão e variante, que a biblioteca `ramsey/uuid` já fornece e testa. A biblioteca é externa, então, pelas regras de camadas do [CLAUDE.md](../../CLAUDE.md) e da skill `arquitetura-hyperf`, não pode ser importada pelo `Domain`.

## Decisão

- `App\Domain\Gateway\UuidGeneratorInterface` declara `generate(): string`. É a capacidade que o domínio precisa.
- `App\Infrastructure\Uuid\RamseyUuidGenerator` implementa a interface com `Ramsey\Uuid\Uuid::uuid7()`, na versão `^4.7`. É a única classe que importa `ramsey/uuid`.
- `App\Domain\Factory\UuidFactory` recebe a interface pelo construtor e envolve o resultado no value object `Uuid`.
- O registro fica em `config/autoload/dependencies.php`.

## Alternativas

- **PHP puro, como na 0006:** sem dependência, mas com código de bits que a biblioteca já resolve e testa.
- **Biblioteca importada direto no `Domain`:** rejeitada, porque viola a regra de que o domínio não depende de bibliotecas externas.

## Consequências

- O `Domain` e a `Application` não conhecem `ramsey/uuid`. Trocar a biblioteca muda só a `Infrastructure` e o registro.
- Os testes da geração (versão 7 e timestamp) ficam em `test/Cases/Unit/Infrastructure`. Os da factory usam uma implementação falsa da interface.
