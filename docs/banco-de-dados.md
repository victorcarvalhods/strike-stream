# Banco de dados

O banco é o Apache Cassandra 5.0. A fila entre captura e armazenamento fica no Redis, descrita no fim deste documento.

As decisões de acesso estão nas ADRs [0020](adr/0020-acesso-a-dados-com-cassandra.md) (acesso a dados) e [0021](adr/0021-flyway-com-cassandra.md) (migrations).

## Keyspaces

Criados pelo serviço `cassandra-init`, a partir de `docker/cassandra/init/keyspaces.cql`:

| Keyspace | Uso | Replicação |
|---|---|---|
| `strike_stream` | desenvolvimento | `SimpleStrategy`, fator 1 |
| `strike_stream_test` | testes de integração | `SimpleStrategy`, fator 1 |

Produção vai precisar de `NetworkTopologyStrategy` e fator de replicação maior. Autenticação, TLS e cluster com mais de um nó ainda não foram testados ([ADR 0020](adr/0020-acesso-a-dados-com-cassandra.md)).

## Tabela `strikes`

Esquema atual, resultado das migrations em `database/migrations/`:

```sql
CREATE TABLE strikes (
    id uuid PRIMARY KEY,
    latitude double,
    longitude double,
    occurred_at timestamp,
    detections text,
    geohashes set<text>,
    stations set<int>
);

CREATE INDEX strikes_occurred_at_idx ON strikes (occurred_at) USING 'sai';
CREATE INDEX strikes_geohashes_idx ON strikes (geohashes) USING 'sai';
CREATE INDEX strikes_stations_idx ON strikes (stations) USING 'sai';
```

| Coluna | Tipo | Conteúdo |
|---|---|---|
| `id` | `uuid` | UUIDv7 do raio, com o `occurred_at` como horário. Chave de partição. |
| `latitude`, `longitude` | `double` | Posição do raio em graus. Sem índice. |
| `occurred_at` | `timestamp` | Instante do raio em UTC. O Cassandra guarda milissegundos e trunca o resto. |
| `detections` | `text` | JSON com as estações que detectaram o raio. Ver o formato abaixo. |
| `geohashes` | `set<text>` | Prefixos do geohash da posição, nas precisões 2 a 5. |
| `stations` | `set<int>` | IDs distintos das estações em `detections`. Vazio vira nulo. |

Formato de `detections`:

```json
[{"station_id": 1631, "latitude": -27.483639, "longitude": 153.093277, "time_offset_ns": 2334379}]
```

A gravação é um único `INSERT` por raio, em `CassandraStrikeRepository::save()`. Como a chave é o `id`, gravar o mesmo raio de novo sobrescreve a linha: a operação é idempotente.

## Geohash

O geohash divide o mapa em células e dá a cada uma um texto. Cada caractere a mais divide a célula em 32. Um prefixo representa a célula maior que contém as menores.

| Precisão | Exemplo | Célula aproximada |
|---|---|---|
| 2 | `6g` | 1250 km × 625 km |
| 3 | `6gy` | 156 km × 156 km |
| 4 | `6gyf` | 39 km × 20 km |
| 5 | `6gyf4` | 4,9 km × 4,9 km |

Um raio em `6gyf4` grava `{'6g', '6gy', '6gyf', '6gyf4'}`. O SAI do Cassandra 5.0 só compara texto por igualdade, sem busca por prefixo. Guardar todos os prefixos num único `set` permite buscar qualquer precisão com `CONTAINS`, usando um índice só. A precisão máxima é 5 porque a localização da Blitzortung tem erro de alguns quilômetros.

`App\Infrastructure\Persistence\Geohash` tem três funções:

| Método | Uso |
|---|---|
| `encode(lat, lon, precisão)` | Geohash de um ponto. |
| `prefixes(lat, lon)` | Os quatro prefixos gravados em `geohashes`. |
| `cover(minLat, minLon, maxLat, maxLon, precisão)` | As células que cobrem um retângulo, inclusive um que cruza o antimeridiano. Para a futura API. |

## Consultas

Toda consulta por data, região ou estação usa os índices SAI, sem `ALLOW FILTERING`, e sempre com intervalo em `occurred_at`:

```sql
SELECT id, occurred_at, latitude, longitude, detections
FROM strikes
WHERE occurred_at >= ? AND occurred_at < ?
  AND geohashes CONTAINS ?
  AND stations CONTAINS ?
LIMIT ?;
```

- O filtro de região e o de estação são opcionais e podem ser combinados.
- Para um retângulo, a aplicação calcula as células com `Geohash::cover()`, faz uma consulta por célula e descarta os raios fora do retângulo pela latitude e longitude, já que as células passam da borda.
- Várias células ou várias estações viram uma consulta por valor. Não foi verificado se o SAI do 5.0 aceita `IN` ou `OR` nessas colunas.
- A consulta por `id` usa a chave de partição: `SELECT ... FROM strikes WHERE id = ?`.
- O horário dentro do `id` (UUIDv7) não serve para filtrar por data: o `id` é a chave de partição e o CQL não extrai o horário de um UUIDv7. Nos raios gravados antes da mudança que usou `occurred_at` no `id`, esse horário é o da captura, não o do raio.

A API de consulta ainda não existe. Quando for criada, os limites são: intervalo máximo de 7 dias, `LIMIT` obrigatório e filtro final pela latitude e longitude. Ler mais de uma página exige rever a [ADR 0020](adr/0020-acesso-a-dados-com-cassandra.md).

### Custo dos índices

| | Efeito |
|---|---|
| Escrita | Continua uma gravação por raio. Os índices são montados na descarga da memtable e na compactação. O de `stations` é o mais pesado, porque cada raio gera dezenas de entradas. |
| Leitura | Sem chave de partição, a consulta passa por todos os intervalos de token e pelo índice de cada SSTable. É rápida com um nó e pouca base, e a latência cresce com o volume e com o número de nós. |

Quando a consulta do dia passar de um limite aceitável, ou o cluster ganhar nós, o caminho registrado é uma tabela `strikes_by_hour`, particionada por hora, com `PRIMARY KEY ((hour), occurred_at, id)`. Essa troca afeta só o repositório.

### Linhas antigas

Raios gravados antes das migrations de geohash e estação não têm `geohashes` nem `stations`, e não aparecem nas buscas por região ou estação. Não há backfill: o projeto só tem dados de desenvolvimento.

## Acesso pelo código

- O CQL fica só em `app/Infrastructure/Persistence`, sempre com valores por binding (`?`), nunca por concatenação.
- `CassandraConnection::execute($cql, $argumentos)` abre a sessão persistente do worker e roda `executeAsync()->get()`, que suspende só a corrotina.
- Cada consulta lê só a primeira página do resultado.
- A sessão persistente bloqueia cerca de 60 ms no primeiro acesso de cada worker e se reconecta sozinha quando o Cassandra volta. `connectAsync()` persistente não é usado: com várias corrotinas no primeiro acesso, ele trava.
- Os tipos do driver entram no binding: `Cassandra\Uuid`, `Cassandra\Timestamp` (segundos e microssegundos), `Cassandra\Set`.
- A sessão não é aberta em construtor. Com o banco fora, o `/health` responde `503`, e não `500`.
- O CQL e o tempo de cada consulta vão para o log em `debug`, no canal `sql`.

```php
$rows = $this->connection->execute('SELECT id FROM strikes WHERE id = ?', [new Uuid($id)]);
```

## Migrations

O esquema muda só por migrations CQL do Flyway ([ADR 0021](adr/0021-flyway-com-cassandra.md)).

- Ficam em `database/migrations/V<data-hora UTC>__<descrição>.cql`, uma alteração de esquema por arquivo.
- Cada uma tem a reversão em `database/reverts/U<mesma versão>__<descrição>.cql`.
- Migration aplicada em ambiente compartilhado não é editada: a correção é uma migration nova.
- O sufixo `.cql` vem de `FLYWAY_SQL_MIGRATION_SUFFIXES`, na imagem `migrations` e nos serviços do `docker-compose.yml`.
- A URL do Flyway é `cassandra://cassandra:9042/<keyspace>?localdatacenter=datacenter1`, com `FLYWAY_DEFAULT_SCHEMA` no mesmo keyspace. O Flyway não cria o keyspace e falha se ele não existir.
- Os comandos são serviços com `profiles: [tools]`, fora do `docker compose up`.
- `docker/flyway/revert.sh` lê `flyway_schema_history` com `cqlsh`, na imagem `cassandra:5.0`, e para com erro se a consulta falhar.
- `clean` fica bloqueado por `FLYWAY_CLEAN_DISABLED` e só é liberado em `flyway-reset` e `flyway-test`.
- Uma migration que falha no meio pode deixar objetos criados. `repair` limpa o histórico, mas não desfaz esses objetos.
- `php bin/hyperf.php migrate` e `gen:migration` não são usados.

| Versão | Mudança |
|---|---|
| `20261220190000` | Cria `strikes` com `id`, `latitude`, `longitude` e `occurred_at` |
| `20261220200000` | Adiciona `detections` |
| `20261220210000` | Adiciona `geohashes` |
| `20261220210100` | Adiciona `stations` |
| `20261220210200` | Cria o índice SAI de `occurred_at` |
| `20261220210300` | Cria o índice SAI de `geohashes` |
| `20261220210400` | Cria o índice SAI de `stations` |

Comandos:

| `./hf` | Docker Compose | O que faz |
|---|---|---|
| `./hf migrate` | `docker compose run --rm flyway migrate` | Aplica as pendentes |
| `./hf migrate info` | `docker compose run --rm flyway info` | Mostra o estado |
| `./hf migrate validate` | `docker compose run --rm flyway validate` | Confere as aplicadas |
| `./hf migrate repair` | `docker compose run --rm flyway repair` | Corrige o histórico |
| `./hf migrate revert` | `docker compose run --rm flyway-revert` | Desfaz a última aplicada (só desenvolvimento, não recupera dados) |
| `./hf migrate reset` | `docker compose run --rm flyway-reset` | Apaga o keyspace de desenvolvimento e reaplica tudo |
| – | `docker compose run --rm flyway-test` | Recria o keyspace de testes |

## Fila no Redis

A fila não é banco de dados, mas guarda raios até serem gravados ([ADR 0022](adr/0022-fila-de-raios-com-redis-streams.md)). A configuração fica em `config/autoload/strike_queue.php`:

| Chave | Valor | Uso |
|---|---|---|
| `pool` | `queue` | Pool do Redis usado pela fila |
| `stream` | `lightning-events` | Nome do stream |
| `group` | `strike-storage` | Grupo de consumo do `strikes:store` |
| `consumer` | `storage` | Nome do único consumidor |
| `max_length` | 100000 | `XADD ... MAXLEN ~`: limite aproximado de entradas |
| `batch_size` | 100 | Mensagens por `XREADGROUP` |
| `block_milliseconds` | 5000 | Espera do `XREADGROUP` quando não há mensagem |

Cada entrada tem um campo `strike` com este JSON:

```json
{
  "id": "0197a3e0-0000-7000-8000-000000000001",
  "latitude": -23.55,
  "longitude": -46.63,
  "occurred_at": "2026-12-20T14:13:51.222000+00:00",
  "detections": [{"station_id": 12, "latitude": -23.5, "longitude": -46.6, "time_offset_ns": 1500}]
}
```

A serialização fica em `RedisStrikeQueue` e a leitura em `StoreStrikesCommand`. Mudar o formato, o nome do stream ou o do grupo quebra o que já está na fila.

Depois de gravar um raio no Cassandra, o `strikes:store` confirma e apaga a entrada com `XACKDEL lightning-events strike-storage ACKED IDS 1 <id>`, então o stream guarda só o que falta gravar. O `XACKDEL` exige Redis 8.2 ou mais novo e é enviado com `rawCommand`, porque o phpredis da imagem não tem método para ele. Com a política `ACKED`, a entrada só é apagada quando todos os grupos de consumo a confirmaram. O `MAXLEN ~ 100000` é um limite de segurança: se o `store` ficar parado e a fila passar disso, as entradas mais antigas são descartadas mesmo sem terem sido gravadas. A persistência do Redis (AOF) ainda não está configurada.
