# ADR 0019: Simplicidade

- **Status:** Aceita
- **Data:** 2026-12-20

## Contexto

Código defensivo, helpers especulativos e testes redundantes aumentam o que precisa ser lido e mantido sem proteger nada.

## Decisão

Priorizar o código mais simples, desde que a qualidade e os padrões do projeto sejam mantidos. Menos código é melhor, mas não à custa de clareza, testes ou convenções.

### Validações

- Não adicionar validações defensivas para situações já garantidas por tipos, pelo chamador ou por erros aceitáveis que aparecem logo adiante, como um `TypeError` ou uma exceção do banco de dados.
- Manter as validações nas fronteiras do sistema: entrada do usuário, requisições HTTP, arquivos, respostas de APIs externas e dados vindos de terceiros.

As invariantes do domínio, definidas na [ADR 0010](0010-validacao-de-entrada.md), são regra de negócio e não contam como validação defensiva.

### Funções e helpers

- Não criar funções genéricas demais para cobrir casos hipotéticos.
- Não extrair helpers pequenos usados uma única vez. Preferir deixar o código no lugar onde ele é usado.
- Extrair uma função quando ela for reutilizada, quando nomear um trecho complexo melhorar a leitura ou quando isso seguir um padrão já adotado no projeto.

### Passagem de dados

- Não criar objetos de domínio nem DTOs só para transportar dados ou documentar o formato de um array.
- A escolha entre classe de domínio existente, array e classe nova segue a [ADR 0021](0021-estabilidade-do-dominio.md).

### Testes

- Não escrever testes redundantes, isto é, que verificam o mesmo comportamento de outro teste.
- Não escrever testes sem valor real, como os que apenas repetem a implementação ou que não falhariam diante de um bug.
- Cada teste protege um comportamento que importa. Quando um conjunto de casos cobre a mesma regra, consolidá-los.

### Revisões

Se uma revisão não encontrar oportunidades reais de simplificação, ela diz isso explicitamente, sem inventar mudanças para se justificar.

## Consequências

- Diffs menores e mais fáceis de revisar.
- Alguma duplicação pequena é aceita até que a reutilização seja real.
