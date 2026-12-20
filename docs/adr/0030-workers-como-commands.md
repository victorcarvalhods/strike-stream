# ADR 0030: Workers como commands e pools do Redis

- **Status:** Aceita, confirmação alterada pela [0032](0032-excluir-mensagens-gravadas-com-xackdel.md)
- **Data:** 2026-12-20

Substitui parcialmente a [ADR 0029](0029-fila-de-raios-com-redis-streams.md): os workers deixam de ser processos do Hyperf e a leitura da fila sai da `Infrastructure`.

## Contexto

Os workers eram processos do Hyperf. Os loops dependiam de `ProcessManager::isRunning()`, que só é verdadeiro dentro dos processos do servidor: fora deles, o loop terminava na primeira volta. A leitura do stream também ficava em `RedisStrikeQueue`, com um callback vindo da `Presentation`.

## Decisão

- **Workers são commands.** `strikes:capture` (`CaptureStrikesCommand`) e `strikes:store` (`StoreStrikesCommand`) ficam em `app/Presentation/Console/Command` e são registrados em `config/autoload/commands.php`. Cada um roda num serviço do Docker Compose (`capture` e `store`), com a mesma imagem do `app` e `restart: unless-stopped`. Não há processo do Hyperf, `config/autoload/processes.php` fica vazio e `ProcessManager` não aparece em `app/`.
- **Captura.** O command percorre `StrikeFeedInterface::strikes()` e chama `CaptureStrike::execute` para cada raio. O loop de conexão e reconexão fica no feed, com `while (true)`. `CaptureStrike` só publica na fila.
- **Armazenamento.** O command lê o stream: cria o grupo com `MKSTREAM`, lê primeiro as pendentes (`0`) e depois as novas (`>`), remonta cada raio com `StrikeFactory::reconstitute`, chama `StoreStrike::execute` e só então confirma com `XACK`. `StoreStrike` só grava.
- **Sem interface de consumo.** `StrikeConsumerInterface` foi removida. `RedisStrikeQueue` implementa só `StrikeQueueInterface::push`. A serialização fica nela e a desserialização no command; o teste de integração de ida e volta garante que os dois lados combinam.
- **Pools do Redis.** `config/autoload/redis.php` tem o pool `default`, usado pelo cache, e o pool `queue`, usado pela fila. O pool `queue` tem `max_connections` pequeno e `read_timeout` de 10 s, acima do `BLOCK` de 5 s: o `XREADGROUP BLOCK` mantém uma conexão ocupada durante a espera, e um timeout finito impede que uma conexão meio aberta trave o `strikes:store` para sempre. O `-1` que a versão anterior usava não tinha limite. A configuração da fila fica em `config/autoload/strike_queue.php`.
- **Websocket sem pool.** A captura usa `ClientFactory::create($host, false)` e fecha o client manualmente no fim de cada sessão. É uma única conexão longa, e o Hyperf não oferece pool para esse client. Os pools aplicados são só os do Redis.
- **Falhas.** Não há tratamento de sinal. Uma parada no meio do processamento deixa a mensagem sem `XACK`, e ela volta como pendente, na entrega ao menos uma vez já descrita na 0029.

## Alternativas

- **Manter processos do Hyperf.** Obriga a manter `ProcessManager` e um loop que só roda dentro do servidor. O Docker já reinicia o container de um command.
- **`hyperf/async-queue`.** Usa listas sem `XACK` real e só consome por um `ConsumerProcess` (ver 0029).
- **Pool para o websocket.** A conexão é única e longa: um pool não traz ganho.

## Consequências

- A reinicialização passa a ser a do Docker, não os 5 s do Hyperf. Uma falha que se repete faz o container reiniciar em ciclo.
- Os loops dos testes são encerrados por uma exceção de teste, `HyperfTest\Support\StopLoop`, lançada pelo fake no ponto de parada.
- `hyperf/process` continua no `composer.json`. `composer why` mostra que só o próprio projeto o requer, mas a remoção depende de confirmação do responsável pelo projeto.

## Pendente

- Remover `hyperf/process` do `composer.json`, depois de confirmar que o servidor não precisa dele.
- Herdar as pendências da 0029: persistência do Redis (AOF) e deduplicação entre reinícios da captura.
