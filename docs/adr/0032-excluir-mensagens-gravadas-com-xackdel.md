# ADR 0032: Excluir da fila as mensagens gravadas, com XACKDEL

- **Status:** Aceita
- **Data:** 2026-12-20

Altera a confirmação das mensagens definida nas ADRs [0029](0029-fila-de-raios-com-redis-streams.md) e [0030](0030-workers-como-commands.md).

## Contexto

O `strikes:store` confirmava cada mensagem com `XACK`. O `XACK` só tira a mensagem da lista de pendentes do grupo: a entrada continua no stream até o `MAXLEN ~ 100000` do `XADD` apará-la. Com isso, o stream ficava sempre perto de 100 mil entradas já gravadas, o `XLEN` não media o atraso do armazenamento, e o Redis guardava dados que já estavam no Cassandra.

O Redis 8.2 trouxe o `XACKDEL`, que confirma e apaga a entrada numa única operação atômica.

## Decisão

- **A imagem do Redis passa a ser `redis:8.12-alpine`.** O `XACKDEL` exige Redis 8.2 ou mais novo.
- **O `strikes:store` confirma e apaga cada mensagem com `XACKDEL lightning-events strike-storage ACKED IDS 1 <id>`**, no lugar do `XACK`, no mesmo ponto do fluxo: depois de gravar no Cassandra, ou depois de descartar uma mensagem que não pode ser remontada.
- **Política `ACKED`:** a entrada só é apagada quando todos os grupos de consumo a confirmaram. Hoje há um grupo só, então o efeito é apagar na hora. Se outro grupo for criado, nenhum apaga a mensagem antes de o outro a ler.
- **O comando é enviado com `rawCommand`.** O phpredis 6.3.0 da imagem não tem método para o `XACKDEL`.
- **O `MAXLEN ~ 100000` do `XADD` continua.** Com o `store` saudável, o stream fica perto de zero e o limite não atua. Ele só evita que o Redis cresça sem limite se o `store` ficar parado.
- **A entrega continua ao menos uma vez.** Uma queda antes do `XACKDEL` deixa a mensagem pendente, e ela é lida e gravada de novo quando o `store` voltar.
- **Uma pendente já removida do stream é confirmada normalmente.** O `XACKDEL` tira a referência da lista de pendentes mesmo quando a entrada já foi aparada pelo `MAXLEN`.

## Alternativas

- **`XACK` seguido de `XDEL`:** funciona no Redis 7, mas são dois comandos. Uma queda entre eles deixa a entrada sobrando no stream. Além disso, o `XDEL` ignora outros grupos de consumo.
- **Manter só o `XACK`:** o stream serve de histórico recente, mas o `XLEN` não mede o atraso, e o Redis guarda até 100 mil raios já gravados.

## Consequências

- **O `XLEN` mede o atraso.** Ele passa a contar os raios que ainda não foram gravados. O `lag` e o `pending` do grupo continuam disponíveis.
- **O stream deixa de ter histórico.** O Redis Insight e o `XRANGE` mostram só o que falta gravar. Para ver raios já gravados, consulte o Cassandra.
- **O Redis usa menos memória.** Com o `store` em dia, o stream fica quase vazio.
- **A atualização do Redis 7 para o 8 é compatível com os dados existentes.** O Redis 8 lê o snapshot do 7. O caminho inverso não é garantido.
