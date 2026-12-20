# ADR 0008: Eventos de domínio síncronos

- **Status:** Aceita
- **Data:** 2026-12-20

## Contexto

Aggregates registram eventos que outras partes da aplicação podem querer tratar.

## Decisão

Publicar os eventos em memória, pelo dispatcher PSR-14 do Hyperf, depois que os dados forem confirmados no banco.

1. O caso de uso salva o aggregate pelo repositório.
2. Em seguida, entrega os eventos registrados a `Domain/Gateway/EventPublisherInterface`.
3. A implementação, na `Infrastructure`, repassa ao dispatcher.

Uma falha em listener é registrada no log pela implementação e não chega ao caso de uso, pois os dados já foram salvos. Os listeners seguintes daquele evento não são executados.

## Alternativas

- **Fila no Redis:** oferece retry e tira o trabalho da requisição, mas ainda pode perder eventos entre o commit e o envio.
- **Outbox transacional:** não perde eventos, mas exige tabela, processo de publicação e consumidores idempotentes.

## Consequências

- Não há infraestrutura adicional.
- Um evento se perde se o processo cair após o commit ou se o listener falhar. Por isso, nada que precise de garantia de entrega pode depender deles.
- Listeners lentos atrasam a resposta.
- Rever esta decisão quando surgir o primeiro evento que não possa ser perdido. Só a implementação da interface deve mudar, exceto no caso do outbox, que também altera a gravação.
