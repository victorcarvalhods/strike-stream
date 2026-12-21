# ADR 0003: Ambiente somente em Docker

- **Status:** Aceita
- **Data:** 2026-12-20

## Contexto

O projeto precisa de PHP, Swoole, Cassandra e Redis em versões compatíveis, sem instalar nada disso na máquina.

## Decisão

Todo comando do projeto roda em container, por `docker compose`. O `Dockerfile` tem os alvos `dev`, com o código montado por volume, e `prod`, autocontido.

- A configuração vem de variáveis de ambiente. `env()` só é chamado em `config/`; o resto do código recebe os valores prontos.
- O `.env` não é versionado. Toda variável nova entra no `.env.example`, sem segredos reais.

## Consequências

- O único requisito da máquina é o Docker.
- O cache de configuração funciona, já que `env()` não aparece fora de `config/`.
- Comandos ficam um pouco mais longos (`docker compose exec app ...`).
