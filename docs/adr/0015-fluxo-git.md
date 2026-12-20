# ADR 0015: Fluxo Git e commits

- **Status:** Aceita
- **Data:** 2026-12-20

## Contexto

O histórico deve ser fácil de ler, e a integração, frequente.

## Decisão

Usar trunk-based development, com commits no padrão [Conventional Commits](https://www.conventionalcommits.org), em inglês.

- A `main` está sempre pronta para publicar.
- O trabalho é feito em branches curtas, de poucos dias, com nomes como `feat/store-strike`, e entra por pull request.
- Tipos usados: `feat`, `fix`, `refactor`, `test`, `docs`, `build`, `ci` e `chore`.
- Cada commit trata de um assunto e mantém os testes passando.
- Mudança incompatível leva `!` após o tipo e explicação em `BREAKING CHANGE:`.

## Alternativas

- **Git Flow:** útil com versões agendadas, pesado para entrega contínua.

## Consequências

- Poucos conflitos e histórico uniforme.
- Trabalho grande precisa ser dividido em partes que possam entrar sozinhas na `main`.

## Pendente

- Iniciar o repositório Git do projeto.
