# ADR 0022: Fila de raios com Redis Streams

- **Status:** Aceita
- **Data:** 2026-12-20

## Contexto

A captura do feed e o armazenamento no Cassandra são independentes: a captura não pode parar porque o banco está fora do ar, e um raio já capturado não pode ser perdido em uma falha do armazenamento.

## Decisão

- Um Redis Stream fica entre a captura e o armazenamento, com um grupo de consumo.
- **Entrega ao menos uma vez.** A mensagem só é confirmada e apagada depois de gravada, numa operação atômica. Se o armazenamento falhar, ela continua pendente e é lida de novo.
- Uma mensagem que não pode ser remontada é registrada em log e descartada, para não travar a fila.
- O stream tem um tamanho máximo aproximado, para o Redis não crescer sem limite.
- A captura e o armazenamento rodam em uma única instância cada.

## Alternativas

- **Listas, inclusive o `hyperf/async-queue`:** sem o registro de pendências por grupo nem confirmação real.
- **Gravar direto no Cassandra:** uma queda do banco faria a captura perder raios ou travar.
- **Só confirmar, sem apagar:** o tamanho do stream deixaria de medir o atraso, e o Redis guardaria raios já gravados.

## Consequências

- Uma mensagem pode ser gravada duas vezes. A chave da tabela é o `id`, então a segunda gravação substitui a primeira.
- O stream guarda só o que falta gravar. Para ver raios já gravados, consulte o Cassandra.
- Com o armazenamento parado além do tamanho máximo, os raios mais antigos se perdem.
- A deduplicação da captura fica na memória. Reiniciar a captura reenvia o histórico do feed com `id` novos, que viram linhas repetidas.

## Pendente

- Configurar a persistência do Redis (AOF) para reduzir a perda numa queda.
- Deduplicar entre reinícios da captura, por exemplo com uma chave determinística por `time|lat|lon`.
