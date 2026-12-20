# Arquitetura

O strike-stream captura raios do feed público da Blitzortung, coloca cada um numa fila e grava no Cassandra. Uma API HTTP expõe a saúde do serviço; a API de consulta ainda não existe.

As regras de código estão no [CLAUDE.md](../CLAUDE.md) e na skill [arquitetura-hyperf](../.claude/skills/arquitetura-hyperf/SKILL.md). Os motivos de cada decisão estão em [docs/adr](adr/README.md).

## Visão geral

```mermaid
flowchart LR
    B[(Blitzortung<br/>WebSocket)] -->|frames LZW| C[capture<br/>strikes:capture]
    C -->|XADD| R[(Redis Stream<br/>lightning-events)]
    R -->|XREADGROUP / XACKDEL| S[store<br/>strikes:store]
    S -->|INSERT| K[(Cassandra<br/>strikes)]
    A[app<br/>HTTP :9501] -->|SELECT system.local| K
```

Três processos rodam a mesma imagem, cada um no seu serviço do Docker Compose:

| Serviço | Comando | Papel |
|---|---|---|
| `app` | `php bin/hyperf.php server:watch` (dev) ou `start` (prod) | Servidor HTTP do Hyperf. Hoje só responde `/health`. |
| `capture` | `php bin/hyperf.php strikes:capture` | Lê o WebSocket da Blitzortung e publica cada raio na fila. |
| `store` | `php bin/hyperf.php strikes:store` | Consome a fila e grava cada raio no Cassandra. |

A fila separa a captura do armazenamento. A captura continua quando o Cassandra está fora, e um raio já capturado fica na fila até ser gravado ([ADR 0029](adr/0029-fila-de-raios-com-redis-streams.md)).

## Camadas

O código em `app/` segue DDD com arquitetura hexagonal, dentro das convenções do Hyperf ([ADR 0002](adr/0002-ddd-hexagonal-sobre-hyperf.md)).

```mermaid
flowchart TB
    P[Presentation<br/>commands, controllers, handlers] --> APP[Application<br/>casos de uso]
    P --> D
    APP --> D[Domain<br/>aggregate, value objects, interfaces]
    I[Infrastructure<br/>Cassandra, Redis, WebSocket, logs] -.implementa.-> D
```

| Camada | Pasta | Pode usar | Conteúdo atual |
|---|---|---|---|
| Domain | `app/Domain` | só PHP e o próprio domínio | `Strike`, `Coordinates`, `Detection`, `Uuid`, factories, interfaces de repositório e gateway |
| Application | `app/Application` | Domain | `CaptureStrike`, `StoreStrike`, `CheckHealth` |
| Infrastructure | `app/Infrastructure` | Domain, Hyperf e bibliotecas | Cassandra, fila Redis, feed da Blitzortung, geohash, logger, UUID |
| Presentation | `app/Presentation` | Application, Domain e Hyperf | commands dos workers, `HealthController`, tratamento de erros |

`Domain` e `Application` não usam nada do Hyperf. As implementações da `Infrastructure` são ligadas às interfaces em `config/autoload/dependencies.php`:

| Interface (Domain) | Implementação (Infrastructure) |
|---|---|
| `StrikeRepositoryInterface` | `CassandraStrikeRepository` |
| `DatabaseRepositoryInterface` | `CassandraDatabaseRepository` |
| `StrikeFeedInterface` | `BlitzortungStrikeFeed` |
| `StrikeQueueInterface` | `RedisStrikeQueue` |
| `UuidGeneratorInterface` | `RamseyUuidGenerator` |

Nada é registrado por annotation. Commands, rotas, listeners e handlers ficam em `config/` ([ADR 0018](adr/0018-configuracao-sem-annotations.md)).

## Fluxo de captura

```mermaid
sequenceDiagram
    participant WS as Blitzortung
    participant Feed as BlitzortungStrikeFeed
    participant Cmd as CaptureStrikesCommand
    participant UC as CaptureStrike
    participant Q as RedisStrikeQueue
    Feed->>WS: conecta e envia {"a":111}
    loop cada frame
        WS-->>Feed: JSON comprimido em LZW
        Feed->>Feed: decodifica, valida, deduplica
        Feed->>Feed: StrikeFactory::create (gera o UUIDv7)
        Feed-->>Cmd: yield Strike
        Cmd->>UC: execute(Strike)
        UC->>Q: push(Strike)
        Q->>Q: XADD lightning-events MAXLEN ~ 100000
    end
```

- O feed é um generator infinito. Ele cuida da conexão, do ping, dos timeouts e da troca de host, e só entrega raios válidos e inéditos. Detalhes em [blitzortung.md](blitzortung.md).
- O `id` do raio nasce aqui, na captura, e viaja na mensagem até o Cassandra.

## Fluxo de armazenamento

```mermaid
sequenceDiagram
    participant Cmd as StoreStrikesCommand
    participant R as Redis Stream
    participant F as StrikeFactory
    participant UC as StoreStrike
    participant DB as CassandraStrikeRepository
    Cmd->>R: XGROUP CREATE ... MKSTREAM
    loop sempre
        Cmd->>R: XREADGROUP (primeiro pendentes "0", depois novas ">")
        R-->>Cmd: até 100 mensagens
        Cmd->>F: reconstitute(campos da mensagem)
        Cmd->>UC: execute(Strike)
        UC->>DB: save(Strike)
        Cmd->>R: XACKDEL (confirma e apaga)
    end
```

- A mensagem só é confirmada e apagada do stream depois de gravada, com `XACKDEL` ([ADR 0032](adr/0032-excluir-mensagens-gravadas-com-xackdel.md)). Se o command cair no meio, a mensagem continua pendente e é lida de novo quando ele voltar: a entrega é **ao menos uma vez**. A tabela usa o `id` como chave, então gravar duas vezes não duplica linha.
- Uma mensagem que não pode ser remontada (JSON inválido, campo faltando, coordenada inválida ou entrada já removida pelo `MAXLEN`) é registrada em log como `warning`, confirmada e apagada, para não travar a fila.
- Uma falha ao gravar no Cassandra derruba o command. O Docker o reinicia (`restart: unless-stopped`), e a mensagem volta como pendente.

## Fluxo HTTP

`GET /health` chama `CheckHealth`, que consulta `system.local` no Cassandra. Responde `200` com `{"database": true}` ou `503` com `{"database": false}`. É a única rota sem `/v1` e sem o envelope `data`, `error`, `meta` ([ADR 0007](adr/0007-envelope-de-resposta-http.md), [ADR 0009](adr/0009-rotas-e-versionamento.md)).

Erros de qualquer rota passam pelo `AppExceptionHandler`, que responde no envelope:

```json
{"data": null, "error": {"code": "not_found", "message": "Rota não encontrada.", "details": {}}, "meta": {}}
```

As rotas novas ficam em `config/routes.php`, sob `/v1`.

## Concorrência e estado

- O servidor HTTP roda com corrotinas do Swoole. O container entrega a mesma instância de cada classe a todas as requisições, então nenhuma classe do container guarda dado de requisição ([ADR 0005](adr/0005-estado-e-corrotinas.md)).
- Os commands rodam dentro de uma corrotina (`$coroutine = true`, padrão do Hyperf), com os hooks do Swoole ligados. `usleep`, o WebSocket e o Redis suspendem só a corrotina.
- O Cassandra é chamado com `executeAsync()->get()`, que suspende só a corrotina. `execute()` bloquearia o worker inteiro ([ADR 0026](adr/0026-acesso-a-dados-com-cassandra.md)).

## Garantias e limites conhecidos

| Situação | Comportamento |
|---|---|
| Cassandra fora do ar | A captura continua. O `store` cai e reinicia em ciclo até o banco voltar. Os raios esperam no stream. |
| Redis fora do ar | O `capture` cai e reinicia em ciclo. Os raios do período se perdem, exceto os dos últimos minutos, que o feed reenvia na reconexão. |
| `store` parado por muito tempo | O stream guarda até cerca de 100 mil raios ainda não gravados. Além disso, os mais antigos são descartados. |
| Reinício do `capture` | A deduplicação fica na memória. O feed reenvia o histórico recente, e esses raios ganham `id` novos, gerando linhas repetidas no Cassandra. Por isso a captura roda em uma única instância. |
| Queda do Redis sem AOF | A persistência do Redis não está configurada. Raios gravados depois do último snapshot podem se perder. |

As pendências estão registradas nas ADRs [0029](adr/0029-fila-de-raios-com-redis-streams.md) e [0030](adr/0030-workers-como-commands.md).

## Onde fica cada coisa

```text
app/
├── Application/UseCase/        casos de uso
├── Domain/                     aggregate, value objects, factories, interfaces
├── Infrastructure/
│   ├── Blitzortung/            feed WebSocket e decodificador LZW
│   ├── Listener/               listeners do Hyperf
│   ├── Logger/                 logger da saída padrão
│   ├── Persistence/            CQL, conexão Cassandra e geohash
│   ├── Queue/                  publicação no Redis Stream
│   └── Uuid/                   geração de UUIDv7
└── Presentation/
    ├── Console/Command/        workers strikes:capture e strikes:store
    └── Http/                   controller, resposta de erro e exception handler
config/autoload/                registro de dependências, commands, Redis, Cassandra, fila e feed
database/migrations/            migrations CQL do Flyway
database/reverts/               reversões das migrations
docs/adr/                       decisões de arquitetura
test/Cases/{Unit,Integration}/  testes
```
