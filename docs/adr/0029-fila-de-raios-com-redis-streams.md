# ADR 0029: Fila de raios com Redis Streams

- **Status:** Parcialmente substituída pelas ADRs [0030](0030-workers-como-commands.md) e [0032](0032-excluir-mensagens-gravadas-com-xackdel.md)
- **Data:** 2026-12-20

## Contexto

A captura do feed da Blitzortung e o armazenamento no Cassandra são independentes: a captura não pode parar porque o banco está fora do ar, e um raio já capturado não pode ser perdido em uma falha do armazenamento. A fila fica entre os dois processos.

## Decisão

- `App\Domain\Gateway\StrikeQueueInterface` declara `push(Strike)`. `App\Domain\Gateway\StrikeConsumerInterface` declara `consume(callable)`. Os dois são implementados por `App\Infrastructure\Queue\RedisStrikeQueue`. A interface de consumo existe para que a `Presentation` não dependa da `Infrastructure`.
- A fila é o stream `lightning-events`, com o grupo `strike-storage` e um único consumidor de nome fixo, `storage`.
- Cada mensagem tem um campo `strike` com JSON: `id`, `latitude`, `longitude`, `occurred_at` com microssegundos em UTC e `detections`. O `id` é o UUIDv7 gerado na captura e viaja na mensagem.
- `push` faz `XADD` com `MAXLEN ~ 100000`.
- `consume` cria o grupo com `MKSTREAM` se não existir, lê primeiro as mensagens pendentes (`0`) e depois as novas (`>`). Cada mensagem é remontada com `StrikeFactory::reconstitute`, passada ao handler e só então confirmada com `XACK`.
- O consumo não captura erro do handler. Quando o handler falha, o processo cai, o Hyperf o reinicia, e a mensagem sem `XACK` volta como pendente.
- Há dois processos, cada um com uma única instância. Os processos são os workers: iteram a fonte e entregam cada raio ao caso de uso. `CaptureStrikesProcess` percorre `StrikeFeedInterface::strikes()` e chama `CaptureStrikes::execute(Strike)` para cada raio. `StoreStrikesProcess` chama `consume` passando `StoreStrike::execute` como handler. Os casos de uso só gravam ou publicam um raio, sem buscar nem consumir nada.

## Alternativas

- **Listas com `BRPOPLPUSH`:** entregam uma vez por consumidor, mas sem o registro de pendências por grupo que o `XPENDING` oferece.
- **Gravar direto no Cassandra, sem fila:** uma queda do banco faria a captura perder raios ou travar.

## Consequências

- **Entrega ao menos uma vez.** Uma mensagem processada e não confirmada, por uma queda entre o handler e o `XACK`, é processada de novo. A tabela `strikes` usa `id` como chave, então a segunda gravação substitui a primeira e não cria linha repetida.
- **Limite do stream.** O `MAXLEN ~ 100000` remove entradas antigas mesmo que ainda não confirmadas. Se o armazenamento ficar parado por mais de cerca de 100 mil raios, os mais antigos se perdem.
- **Queda do Redis.** A persistência do Redis não está configurada no projeto. Sem AOF, os raios gravados depois do último snapshot podem se perder numa queda.
- **Deduplicação em memória.** Como o `id` é gerado na captura, a deduplicação da captura (ADR do feed) só existe na memória do processo. Reiniciar a captura reenvia o histórico do feed com novos `id`, e essas repetições viram linhas novas no Cassandra. Por isso a captura roda em uma única instância.

## Pendente

- Configurar a persistência do Redis (AOF) para reduzir a perda numa queda.
- Deduplicar entre reinícios da captura, por exemplo com uma chave determinística por `time|lat|lon` gravada no Cassandra ou no Redis.
