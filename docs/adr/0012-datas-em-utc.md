# ADR 0012: Datas em UTC

- **Status:** Aceita
- **Data:** 2026-12-20

## Contexto

A aplicação roda em `America/Sao_Paulo`, mas depender do fuso do processo gera erros quando servidor, banco e cliente divergem.

## Decisão

Todo instante é tratado em UTC, com o fuso explícito no código.

- O código usa `DateTimeImmutable`, nunca `DateTime` nem strings de data.
- O banco guarda `DATETIME(6)` em UTC. O repositório converte na ida e na volta.
- A API recebe e devolve ISO 8601 com fuso, por exemplo `2026-12-20T17:13:51.222000Z`.
- O domínio recebe o instante atual por parâmetro quando ele influencia uma regra, para ser testável.
- O fuso `America/Sao_Paulo` do container afeta apenas logs e agendamentos.

## Consequências

- Os dados não mudam de significado se o fuso do servidor mudar.
- Quem apresenta a data converte para o fuso do usuário.
- Se for preciso mais que microssegundos, a coluna deve ser `BIGINT` em nanossegundos.
