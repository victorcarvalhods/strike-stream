# ADR 0021: Migrations com Flyway e Cassandra

- **Status:** Aceita
- **Data:** 2026-12-20

## Contexto

As migrations do Hyperf não têm reversão e escondem o esquema em código PHP. O projeto precisa de um histórico de esquema legível, com reversão em desenvolvimento e sem serviço pago.

## Decisão

- O esquema muda só por migrations CQL do Flyway, na edição gratuita, em `database/migrations/`. Os comandos de migration do Hyperf não são usados.
- Uma alteração de esquema por arquivo, com a reversão em `database/reverts/`.
- Uma migration aplicada em ambiente compartilhado não é editada: a correção é uma migration nova.
- Os keyspaces são criados fora do Flyway, que precisa deles para abrir a conexão.

## Alternativas

- **Migrations do Hyperf:** sem reversão e com o esquema em código PHP.
- **Scripts próprios:** mais código para manter, sem ganho sobre CQL puro.

## Consequências

- A edição gratuita não tem `undo`. A reversão é um script próprio, que altera o histórico do Flyway e precisa ser testado a cada atualização de versão. Ela não recupera dados.
- Uma migration que falha no meio pode deixar objetos criados.
