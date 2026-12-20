# ADR 0024: Migrations com Flyway

- **Status:** Substituída pela [ADR 0027](0027-flyway-com-cassandra.md)
- **Data:** 2026-12-20

## Contexto

As migrations do Hyperf não têm reversão. Além disso, mudanças de esquema ficam como código PHP, com `Schema` e `gen:migration`, e é difícil ver o SQL que vai ao banco. O projeto precisa de um histórico de esquema legível, com reversão em desenvolvimento e sem serviço pago.

## Decisão

Usar o Flyway na edição gratuita, pela imagem `flyway/flyway` em versão fixa (`13.15.0`).

- Migrations em SQL, em `database/migrations/`, com o nome `V<data-hora UTC>__<descrição>.sql`, por exemplo `V20261220120000__create_strikes_table.sql`.
- Uma alteração de esquema por arquivo, porque o MySQL não desfaz DDL.
- Reversões em `database/reverts/`, com o mesmo nome trocando `V` por `U`. Ficam em outra pasta porque o Flyway valida o nome de todos os arquivos da pasta de migrations.
- `docker/flyway/revert.sh` desfaz a última migration aplicada, lendo `flyway_schema_history`, e roda na imagem `mysql:8.4`, que tem o cliente `mysql`.
- Os comandos ficam em serviços do `docker-compose.yml` com `profiles: [tools]`, fora do `docker compose up`.
- Uma imagem `migrations`, no `Dockerfile`, aplica as migrations antes do deploy e recusa `clean`.
- `migrate`, `gen:migration` e os demais comandos de migration do Hyperf não são usados.

## Alternativas

- **`redgate/flyway`:** edição Community, com mais que o dobro do tamanho da imagem e sem `undo` na edição gratuita.
- **Migrations do Hyperf:** sem reversão e com o esquema escondido em código PHP.

## Consequências

- `undo` não existe na edição gratuita. A reversão é um script próprio, que altera `flyway_schema_history` diretamente. Por isso a versão da imagem é fixa, e o script precisa ser testado de novo a cada atualização.
- `clean` fica bloqueado por `FLYWAY_CLEAN_DISABLED` e só é liberado em `flyway-reset` e `flyway-test`.
- A reversão é para desenvolvimento e não recupera dados. Em ambiente compartilhado, a correção é uma migration nova ([ADR 0020](0020-query-builder-sem-raw-sql.md)).
- Uma migration que falha no meio pode deixar objetos criados. `repair` limpa o histórico, mas não desfaz esses objetos.
