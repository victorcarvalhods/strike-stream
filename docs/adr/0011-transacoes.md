# ADR 0011: Transações

- **Status:** Substituída pela [ADR 0026](0026-acesso-a-dados-com-cassandra.md)
- **Data:** 2026-12-20

## Contexto

Gravar um aggregate pode envolver várias tabelas, mas a `Application` não pode conhecer o banco.

## Decisão

Uma transação grava um aggregate e é aberta dentro do repositório, com `$this->db->transaction(...)`.

- O repositório grava o aggregate inteiro, incluindo suas entidades internas.
- Casos de uso não abrem transações. Se uma operação parecer exigir dois aggregates na mesma transação, primeiro se revê o limite entre eles.
- Dentro da transação não há chamada HTTP, publicação de evento nem criação de corrotinas. No Hyperf a conexão pertence à corrotina, então uma corrotina filha gravaria fora da transação.

## Consequências

- Transações curtas e `Application` sem conhecimento do banco.
- Consistência entre aggregates é eventual e, com a [ADR 0008](0008-eventos-de-dominio-sincronos.md), sem garantia de entrega. Um caso que exija atomicidade real entre aggregates precisa de uma nova ADR.
