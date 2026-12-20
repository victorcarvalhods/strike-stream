# ADR 0012: Datas em UTC

- **Status:** Aceita, com o armazenamento alterado pela [ADR 0026](0026-acesso-a-dados-com-cassandra.md)
- **Data:** 2026-12-20

## Contexto

A aplicação roda em `America/Sao_Paulo`, mas depender do fuso do processo gera erros quando servidor, banco e cliente divergem.

## Decisão

Todo instante é tratado em UTC, com o fuso explícito no código.

- O código usa `DateTimeImmutable`, nunca `DateTime` nem strings de data.
- O banco guarda `timestamp` do Cassandra, em UTC e com milissegundos. O repositório converte na ida e na volta.
- A API recebe e devolve ISO 8601 com fuso e milissegundos, por exemplo `2026-12-20T17:13:51.222Z`.
- O domínio recebe o instante atual por parâmetro quando ele influencia uma regra, para ser testável.
- O fuso `America/Sao_Paulo` do container afeta apenas logs e agendamentos.

## Consequências

- Os dados não mudam de significado se o fuso do servidor mudar.
- Quem apresenta a data converte para o fuso do usuário.
- O banco guarda só milissegundos. Precisão maior exige nova ADR.
