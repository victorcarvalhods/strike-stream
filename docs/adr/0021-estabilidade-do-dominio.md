# ADR 0021: Uso e estabilidade do domínio

- **Status:** Aceita
- **Data:** 2026-12-20

## Contexto

As classes de domínio são a linguagem comum entre as camadas. Se cada funcionalidade as ignora, os dados circulam sem as regras que os protegem. Se cada uma as altera para caber na sua necessidade, o domínio passa a refletir telas, tabelas e APIs externas.

## Decisão

### Passagem de dados

Seguir esta ordem:

1. **Classe de domínio existente**, quando os dados são o conceito que ela representa.
2. **Array**, quando nenhuma classe existente representa os dados, como em agregações, listagens parciais e resultados operacionais.
3. **Classe de domínio nova**, somente quando a tarefa traz um conceito com regra, invariante ou identidade.

- Não desmontar um objeto de domínio em array para passá-lo entre camadas. A conversão ocorre só nas bordas: no repositório, para persistir, e no `Resource`, para responder.
- Não preencher um objeto de domínio com valores falsos ou nulos para aproveitá-lo. Se faltam dados, usar array.

### Alteração de classes existentes

Uma classe existente em `app/Domain` só é alterada quando:

- a tarefa pede uma mudança na regra de negócio que ela representa; ou
- ela tem um bug na própria regra.

Nos demais casos, o agente não altera: explica a necessidade e pergunta ao usuário. Isso inclui adicionar propriedades, getters ou métodos, mudar assinaturas e relaxar validações.

Não são motivos para alterar o domínio:

| Necessidade | Onde resolver |
|---|---|
| Formato da resposta da API | `Resource` |
| Nome ou tipo de coluna | repositório, em `Infrastructure/Persistence` |
| Formato de API externa | repositório ou integração, em `Infrastructure` |
| Facilitar um teste | no próprio teste |
| Dado usado por um só caso de uso | array |

Acrescentar um método a uma interface de `Domain/Repository` ou `Domain/Gateway` é permitido quando o caso de uso da tarefa precisa dele. Mudar ou remover um método existente segue a regra acima.

## Consequências

- O domínio muda por razões de negócio, e suas alterações ficam fáceis de notar em revisão.
- O agente pode interromper a tarefa para perguntar.
- Repositórios e resources absorvem mais código de conversão.
