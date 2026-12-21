# Domínio

O domínio do strike-stream é pequeno: um **raio** (descarga atmosférica), onde e quando aconteceu, e quais **estações** da rede Blitzortung o detectaram. Fica em `app/Domain` e não depende do Hyperf nem de nenhuma biblioteca ([ADR 0002](adr/0002-ddd-hexagonal-sobre-hyperf.md)).

## Glossário

| Termo | No código | Significado |
|---|---|---|
| Raio | `Strike` | Uma descarga atmosférica localizada pela rede, com instante, posição e detecções. |
| Coordenadas | `Coordinates` | Latitude e longitude em graus decimais (WGS84). |
| Detecção | `Detection` | O registro de um raio por uma estação: qual estação, onde ela está e com que atraso o sinal chegou. |
| Estação | `Detection::stationId` | Receptor da rede Blitzortung, identificado por um inteiro (`sta` no feed). Não é modelada como entidade. |
| Atraso | `Detection::timeOffsetInNanoseconds` | Diferença, em nanossegundos, entre o instante do raio e a chegada do sinal na estação. |
| Instante | `Strike::occurredAt` | Quando o raio aconteceu, segundo a rede. Não é o horário da captura. |
| Captura | `CaptureStrike` | Receber um raio do feed e colocá-lo na fila. |
| Armazenamento | `StoreStrike` | Gravar um raio no banco. |
| Feed | `StrikeFeedInterface` | A fonte contínua de raios. Hoje é o WebSocket da Blitzortung ([blitzortung.md](blitzortung.md)). |
| Fila | `StrikeQueueInterface` | Onde os raios esperam entre a captura e o armazenamento. |

## Modelo

```mermaid
classDiagram
    class Strike {
        +Uuid id
        +Coordinates coordinates
        +DateTimeImmutable occurredAt
        +Detection[] detections
    }
    class Coordinates {
        +float latitude
        +float longitude
    }
    class Detection {
        +int stationId
        +Coordinates coordinates
        +int timeOffsetInNanoseconds
    }
    class Uuid {
        +string value
    }
    Strike --> Uuid
    Strike --> Coordinates
    Strike "1" --> "0..*" Detection
    Detection --> Coordinates
```

### `Strike` (aggregate)

`App\Domain\Aggregate\Strike` é o único aggregate. É imutável (`readonly`): um raio não muda depois de registrado. Guarda o `id`, as coordenadas do raio, o instante e a lista de detecções.

- O `id` é um UUIDv7, gerado no domínio na criação do raio, com o `occurredAt` como horário ([ADR 0005](adr/0005-identificadores-uuidv7.md)).
- O instante é um `DateTimeImmutable` em UTC, com microssegundos. O banco guarda milissegundos ([ADR 0010](adr/0010-datas-em-utc.md)).
- Um raio pode ter zero detecções. O feed real traz de 10 a 40.
- O raio não registra eventos de domínio. Quando precisar, eles seguem a [ADR 0007](adr/0007-eventos-de-dominio-sincronos.md).

### `Coordinates` (value object)

Guarda latitude e longitude. É a única invariante do domínio hoje:

- `|latitude| <= 90` e `|longitude| <= 180`;
- fora disso, o construtor lança `App\Domain\Exception\InvalidCoordinates`.

A regra vale para a posição do raio e para a posição de cada estação.

### `Detection` (value object)

Uma estação que detectou o raio: `stationId`, `coordinates` da estação e `timeOffsetInNanoseconds`. Os dados vêm do campo `sig` do feed.

### `Uuid` (value object)

Envolve a string do identificador. A geração fica atrás de `UuidGeneratorInterface`, implementada com `ramsey/uuid` na `Infrastructure` ([ADR 0005](adr/0005-identificadores-uuidv7.md)).

## Factories

| Classe | Método | Uso |
|---|---|---|
| `StrikeFactory` | `create(latitude, longitude, occurredAt, detections = [])` | Cria um raio novo e gera o `id` com `occurredAt` como horário. Usado na captura. |
| `StrikeFactory` | `reconstitute(id, latitude, longitude, occurredAt, detections)` | Remonta um raio que já existe, com o `id` dele. Usado ao ler a fila. |
| `UuidFactory` | `create(occurredAt)` | Gera um `Uuid` pelo `UuidGeneratorInterface`, com `occurredAt` como horário. |

As detecções entram como arrays com `station_id`, `latitude`, `longitude` e `time_offset_ns`, e a factory as converte em `Detection`. As factories são o único lugar que instancia o aggregate e seus value objects.

## Portas (interfaces)

| Interface | Tipo | Métodos | Implementação |
|---|---|---|---|
| `StrikeRepositoryInterface` | repositório | `save(Strike)` | `CassandraStrikeRepository` |
| `DatabaseRepositoryInterface` | repositório | `isAvailable(): bool` | `CassandraDatabaseRepository` |
| `StrikeFeedInterface` | gateway | `strikes(): iterable` | `BlitzortungStrikeFeed` |
| `StrikeQueueInterface` | gateway | `push(Strike)` | `RedisStrikeQueue` |
| `UuidGeneratorInterface` | gateway | `generate(occurredAt): string` | `RamseyUuidGenerator` |

Um método novo numa dessas interfaces é aceito quando um caso de uso precisa dele. Mudar uma classe existente do domínio exige mudança de regra de negócio, ou um bug nela ([ADR 0017](adr/0017-estabilidade-do-dominio.md)).

## Casos de uso

Ficam em `app/Application/UseCase`. Cada um faz uma ação completa e só tem `execute()` público ([ADR 0018](adr/0018-casos-de-uso.md)).

| Caso de uso | Entrada | O que faz | Quem chama |
|---|---|---|---|
| `CaptureStrike` | `Strike` | Publica o raio na fila. | `CaptureStrikesCommand` (`strikes:capture`), para cada raio do feed |
| `StoreStrike` | `Strike` | Grava o raio no repositório. | `StoreStrikesCommand` (`strikes:store`), para cada mensagem da fila |
| `CheckHealth` | – | Devolve `['database' => bool]`. | `HealthController` (`GET /health`) |

## Ciclo de vida de um raio

```mermaid
flowchart LR
    F[Feed<br/>mensagem JSON] -->|StrikeFactory::create| S1[Strike<br/>com id novo]
    S1 -->|CaptureStrike| Q[Fila<br/>JSON com o id]
    Q -->|StrikeFactory::reconstitute| S2[Strike<br/>mesmo id]
    S2 -->|StoreStrike| DB[(strikes)]
```

O `id` nasce na captura e não muda até o banco. Por isso gravar a mesma mensagem duas vezes, depois de uma falha entre a gravação e a confirmação na fila, só sobrescreve a mesma linha.

## O que não está no domínio

- **Geohash e conjunto de estações:** são calculados no repositório, para os índices de consulta. São detalhes de armazenamento ([banco-de-dados.md](banco-de-dados.md)).
- **Deduplicação do feed:** a chave `time|lat|lon` é um detalhe de como a Blitzortung entrega os dados e fica no feed ([blitzortung.md](blitzortung.md)).
- **Campos do feed não usados:** polaridade, altitude, região, status, desvio do sinal e atraso de entrega não são guardados.
