# ADR 0022: Responsabilidade e reuso de casos de uso

- **Status:** Aceita
- **Data:** 2026-12-20

## Contexto

Casos de uso que fazem várias coisas são difíceis de testar e reutilizar. Casos de uso que dependem demais uns dos outros formam cadeias em que uma mudança quebra fluxos distantes. É preciso permitir reuso sem cair em nenhum dos extremos.

## Decisão

### Uma responsabilidade

Cada caso de uso realiza uma ação completa, do ponto de vista de quem o chama.

- O nome é `{Verbo}{Substantivo}` e descreve tudo o que ele faz. Se precisar de "e" (`ValidateAndStoreStrike`), são dois casos de uso ou o nome descreve passos em vez da ação.
- O único método público é `execute()`.
- Não há parâmetro que escolha entre comportamentos, como `bool $notify` ou `string $mode`. Comportamentos diferentes são casos de uso diferentes.

Buscar, aplicar a regra, salvar e publicar eventos são passos de uma mesma ação, não responsabilidades separadas.

### Autossuficiente por padrão

O caso de uso usa diretamente as interfaces de `Domain/Repository` e `Domain/Gateway` e executa o próprio fluxo. Chamar o mesmo repositório que outro caso de uso não é duplicação a eliminar.

### Reuso de outro caso de uso

Um caso de uso pode chamar outro existente quando todas as condições forem verdadeiras:

1. Ele precisa da ação inteira do outro, com todos os efeitos, e não de um trecho.
2. Se a regra do outro mudar, este deve mudar junto.
3. O outro é usado como está, sem novos parâmetros ou condições para atender a este.
4. O outro não chama um terceiro caso de uso. A composição tem no máximo um nível.

Se alguma condição falhar, o fluxo fica no próprio caso de uso. O outro é recebido pelo construtor, pela classe concreta.

### Onde colocar o que é comum

| O que se repete | Onde fica |
|---|---|
| Regra de negócio | aggregate, entity, value object ou `Domain/Service` |
| Consulta ou gravação | repositório |
| Ação completa | caso de uso existente, nas condições acima |
| Sequência curta de chamadas | repetida em cada caso de uso |

- Uma regra de negócio nunca é compartilhada por meio de um caso de uso: ela pertence ao domínio. Alterar uma classe de domínio existente segue a [ADR 0021](0021-estabilidade-do-dominio.md).
- Não criar classes base, traits ou casos de uso que existam só para serem chamados por outros.

### Transações e eventos

Cada caso de uso chamado grava e publica os próprios eventos, conforme as ADRs [0008](0008-eventos-de-dominio-sincronos.md) e [0011](0011-transacoes.md). Se o segundo falhar, o que o primeiro gravou permanece. Quando isso não for aceitável, não compor.

## Alternativas

- **Proibir um caso de uso de chamar outro:** mais simples de verificar, mas duplica ações completas.
- **Composição livre:** menos código no início, com cadeias difíceis de rastrear depois.

## Consequências

- Cada caso de uso pode ser lido e testado quase isoladamente.
- Alguma repetição de orquestração é aceita.
- Em testes, o caso de uso chamado é o real, com repositórios falsos, já que a classe é `final`.
