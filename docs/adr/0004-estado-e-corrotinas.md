# ADR 0004: Estado e corrotinas

- **Status:** Aceita
- **Data:** 2026-12-20

## Contexto

No Swoole, o processo atende várias requisições ao mesmo tempo, e o container do Hyperf entrega a mesma instância para todas. Guardar dados de uma requisição em uma propriedade faz com que uma requisição leia os dados de outra.

## Decisão

Classes obtidas do container não têm estado mutável.

- Dependências são recebidas pelo construtor como `private readonly`.
- Dados da requisição circulam por parâmetros e retornos. Quando isso não for possível, usa-se `Hyperf\Context\Context`, apenas em `Infrastructure` e `Presentation`.
- Não usar propriedades estáticas mutáveis, variáveis globais nem superglobais (`$_GET`, `$_SESSION`).
- Não usar `exit` ou `die`, que encerram o worker.
- I/O deve passar por clientes compatíveis com corrotinas (Guzzle do Hyperf, Cassandra com `executeAsync`, pools de Redis).

Aggregates e entities podem ser mutáveis, porque são criados a cada uso e não vêm do container.

## Consequências

- Evita vazamento de dados entre requisições, um erro difícil de reproduzir.
- Bibliotecas de terceiros com estado global precisam ser avaliadas antes de entrar.
