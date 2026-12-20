# ADR 0001: Registrar decisões em ADRs

- **Status:** Aceita
- **Data:** 2026-12-20

## Contexto

Decisões tomadas em conversa se perdem, e quem chega depois não sabe se um padrão é intencional.

## Decisão

Toda decisão que afete mais de uma funcionalidade, ou que seja cara de reverter, vira uma ADR em `docs/adr`, em português, a partir do [modelo](template.md).

- O nome é `NNNN-titulo-curto.md`, com numeração sequencial que não é reaproveitada.
- O status é `Proposta`, `Aceita` ou `Substituída por ADR NNNN`.
- Uma ADR aceita não muda de decisão: cria-se outra que a substitui. Correções de texto e a seção "Pendente" podem ser atualizadas.
- A ADR explica o porquê. O [CLAUDE.md](../../CLAUDE.md) resume as regras do dia a dia, e as skills em `.claude/skills` dizem como aplicá-las. Ao mudar uma ADR, atualize os dois na mesma mudança.

## Consequências

- O histórico das escolhas fica junto do código.
- Mudar um padrão exige escrever uma ADR curta antes.
