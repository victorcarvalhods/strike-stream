# Operação

Como acompanhar os serviços, inspecionar a fila e os dados, e o que fazer quando algo falha. A visão geral dos fluxos está em [arquitetura.md](arquitetura.md).

## Serviços

| Serviço | Sobe com | Reinício | Porta no host |
|---|---|---|---|
| `app` | `./hf up` | manual | `127.0.0.1:9501` |
| `capture` | `./hf up` | `unless-stopped` | – |
| `store` | `./hf up` | `unless-stopped` | – |
| `cassandra` | `./hf up` | manual | `127.0.0.1:9042` |
| `redis` | `./hf up` | manual | – |
| `cassandra-init` | `./hf up`, roda uma vez | – | – |
| `cassandra-web` | `./hf up` ou `./hf web` | manual | `127.0.0.1:3000` |
| `redisinsight` | `./hf up` ou `./hf insight` | manual | `127.0.0.1:5540` |
| `flyway`, `flyway-revert`, `flyway-reset`, `flyway-test` | `./hf migrate ...` | – | – |

`capture` e `store` dependem do `cassandra-init` ter terminado e do Redis estar saudável.

## Saúde

```bash
curl -s http://localhost:9501/health
```

| Resposta | Significado |
|---|---|
| `200 {"database":true}` | O Cassandra responde |
| `503 {"database":false}` | O Cassandra não responde, ou passou do timeout de 2 s |

O `/health` não verifica o Redis nem os workers. Para eles, use os logs e a fila.

## Logs

Todos os serviços escrevem na saída padrão ([ADR 0013](adr/0013-logs.md)). Em `APP_ENV=dev`, o formato é texto em nível `debug`. Em `prod`, é JSON em nível `info`.

```bash
./hf logs capture
```

```bash
./hf logs store
```

| Canal | Quem escreve | Mensagens |
|---|---|---|
| `blitzortung` | `BlitzortungStrikeFeed` | `Connected to Blitzortung` (`info`); `Switching Blitzortung host`, com o motivo (`warning`); mensagens descartadas por formato ou coordenadas inválidas (`warning`) |
| `strikes` | `StoreStrikesCommand` | `Discarded a queued strike that cannot be rebuilt` (`warning`) |
| `sql` | `CassandraConnection` | CQL e tempo de cada consulta (`debug`) |
| `default` | `AppExceptionHandler` | `Unhandled exception`, com classe, mensagem, arquivo e linha (`error`) |

Motivos de troca de host no feed:

| Motivo | Causa |
|---|---|
| `connect failed` | Falha ao conectar ou no handshake |
| `subscribe failed` | Não conseguiu enviar `{"a":111}` |
| `ping failed` | Não conseguiu enviar o ping |
| `receive failed` | Erro de socket na leitura |
| `connection closed` | O servidor fechou a conexão |
| `no frame received` | Nenhum frame em 30 s |
| `no strike received` | Nenhum raio válido e inédito em 60 s |

Trocas esporádicas são normais. Trocas a cada minuto com `no strike received` podem indicar um período sem raios, ou que o formato do feed mudou: confira se há `Discarded invalid Blitzortung message` no log.

## Fila

```bash
docker compose exec redis redis-cli XLEN lightning-events
```

```bash
docker compose exec redis redis-cli XINFO GROUPS lightning-events
```

```bash
docker compose exec redis redis-cli XPENDING lightning-events strike-storage
```

| Indicador | Normal | Atenção |
|---|---|---|
| `XLEN` | Perto de zero: cada raio gravado sai do stream | Crescendo: o `store` está parado ou mais lento que a captura. Perto de 100 mil, o `MAXLEN ~` começa a descartar raios não gravados |
| `lag` no `XINFO GROUPS` | Perto de zero | Crescendo: o `store` está parado ou mais lento que a captura |
| `pending` | 0, ou o tamanho de um lote durante o processamento | Parado acima de zero: o `store` cai antes de confirmar |

Como cada mensagem gravada é apagada com `XACKDEL`, o `XLEN` é o número de raios que ainda faltam gravar ([ADR 0022](adr/0022-fila-de-raios-com-redis-streams.md)). A atualização do Redis 7 para o 8 lê os dados existentes, mas o caminho inverso não é garantido.

### Redis Insight

```bash
./hf insight
```

Abre o [Redis Insight](https://github.com/redis/redisinsight) em http://localhost:5540. Nele dá para ver o stream `lightning-events`, as mensagens que ainda faltam gravar, o grupo `strike-storage` com as pendências, e rodar comandos no Workbench. Os raios já gravados não ficam no stream: consulte-os no Cassandra.

- Na primeira vez, aceite os termos na tela inicial. Só depois disso a conexão `strike-stream`, apontando para o serviço `redis`, aparece na lista: o Redis Insight cria as conexões pré-configuradas só após o aceite.
- As configurações ficam no volume `redisinsight-data`. O `./hf clean` apaga esse volume junto com os outros.
- A imagem não tem login, e a licença é SSPL. A porta fica presa em `127.0.0.1`: use só no ambiente local.
- Evite apagar chaves ou mensagens por ele: o stream é a fila que os workers estão usando.

## Dados

```bash
docker compose exec cassandra cqlsh -k strike_stream
```

Exemplos, já dentro do `cqlsh`:

```sql
SELECT id, occurred_at, latitude, longitude FROM strikes
WHERE occurred_at >= '2026-12-20 00:00:00+0000' AND occurred_at < '2026-12-21 00:00:00+0000'
LIMIT 20;

SELECT id, occurred_at FROM strikes
WHERE occurred_at >= '2026-12-20 00:00:00+0000' AND occurred_at < '2026-12-21 00:00:00+0000'
  AND stations CONTAINS 1631
LIMIT 20;
```

Não use `ALLOW FILTERING`, nem `SELECT COUNT(*)` sem filtro em base grande: os dois varrem a tabela inteira.

### Interface web do Cassandra

```bash
./hf web
```

Abre em http://localhost:3000, em modo somente leitura. Use só no ambiente local:

- A imagem `ipushc/cassandra-web:v1.1.6` não tem login.
- O último build é de agosto de 2024, sobre Alpine 3.13, que não tem mais suporte. Em 20/12/2026, o Trivy apontou 71 vulnerabilidades altas ou críticas no binário.
- `READ_ONLY` está ligado, e a porta fica presa em `127.0.0.1`. Não mude nenhum dos dois.

Para consultas pontuais, o `cqlsh` acima não tem esses riscos.

## Falhas comuns

| Sintoma | Causa provável | O que fazer |
|---|---|---|
| `/health` responde 503 | Cassandra fora do ar ou ainda subindo | `./hf logs cassandra`. O primeiro start leva cerca de um minuto. |
| `store` reiniciando em ciclo | Cassandra fora do ar, ou migrations não aplicadas | `./hf migrate info`. Os raios ficam na fila até o `store` voltar. |
| `capture` reiniciando em ciclo | Redis fora do ar | `./hf logs redis`. Os raios desse período se perdem, exceto os dos últimos minutos, que o feed reenvia na reconexão. |
| Raios repetidos no Cassandra, com `id` diferentes | Reinício do `capture`, que reenvia o histórico recente | Limitação conhecida ([blitzortung.md](blitzortung.md#limites-conhecidos)). |
| `pending` parado acima de zero | O `store` cai sempre na mesma mensagem | `./hf logs store`. Mensagens que não podem ser remontadas já são descartadas; o que sobra é erro ao gravar. |
| Raios antigos não aparecem nas buscas por região ou estação | Gravados antes das colunas `geohashes` e `stations` | Esperado, sem backfill ([banco-de-dados.md](banco-de-dados.md#linhas-antigas)). |
| `docker compose stop` demora cerca de 10 s nos workers | Provavelmente o PHP, como PID 1 do container, não trata o `SIGTERM`, e o Docker encerra com `SIGKILL` | Não perde dados: a mensagem em andamento volta como pendente. `init: true` nos serviços resolveria. |

## Produção

```bash
docker build --target prod -t strike-stream .
```

A imagem `prod` roda `php bin/hyperf.php start`. Os workers usam a mesma imagem com outro comando: `php bin/hyperf.php strikes:capture` e `php bin/hyperf.php strikes:store`, cada um com uma única instância e reinício automático.

Ainda não está pronto para produção:

- Persistência do Redis (AOF), para não perder a fila numa queda.
- Deduplicação da captura entre reinícios.
- Replicação, autenticação e TLS no Cassandra.
- Remoção de `hyperf/process` do `composer.json`.

Essas pendências estão nas ADRs [0020](adr/0020-acesso-a-dados-com-cassandra.md), [0022](adr/0022-fila-de-raios-com-redis-streams.md) e [0023](adr/0023-workers-como-commands.md).
