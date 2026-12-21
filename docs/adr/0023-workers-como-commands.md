# ADR 0023: Workers como commands

- **Status:** Aceita
- **Data:** 2026-12-20

## Contexto

Os loops de um processo do Hyperf dependem de `ProcessManager::isRunning()`, que só é verdadeiro dentro do servidor: fora dele, o loop termina na primeira volta.

## Decisão

- Cada worker é um command do Hyperf, num serviço próprio do Docker Compose, reiniciado pelo Docker. O projeto não usa processos do Hyperf.
- O command itera a fonte e entrega cada item a um caso de uso.
- Uma leitura bloqueante do Redis usa um pool próprio, com timeout finito.

## Alternativas

- **Processos do Hyperf:** prendem os loops ao ciclo de vida do servidor HTTP.
- **`ConsumerProcess` do `hyperf/async-queue`:** ver a [ADR 0022](0022-fila-de-raios-com-redis-streams.md).

## Consequências

- Uma falha que se repete faz o container reiniciar em ciclo.
- Não há tratamento de sinal: uma parada no meio do processamento depende da entrega ao menos uma vez.

## Pendente

- Remover `hyperf/process` do `composer.json`, depois de confirmar que o servidor não precisa dele.
