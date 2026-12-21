# strike-stream

Hyperf 3.2 rodando só em Docker: execute PHP e Composer com `docker compose exec app ...`.
Não use models. O banco é Cassandra, acessado por CQL em `app/Infrastructure/Persistence`, com valores por binding (0020).

## Arquitetura

DDD + Hexagonal em `app/`, com as camadas `Domain`, `Application`, `Infrastructure` e `Presentation`. `Domain` e `Application` não usam nada do Hyperf.

Use a skill do assunto antes de escrever código:

| Skill | Quando |
|---|---|
| `arquitetura-hyperf` | qualquer classe em `app/`, casos de uso, registro em `config/` |
| `persistencia-db` | repositórios, consultas, migrations |
| `api-http` | rotas, controllers, validação, respostas e erros |

Não use a `arquitetura-ddd-hexagonal` neste projeto: a `arquitetura-hyperf` a substitui.

## Padrões de desenvolvimento

O motivo e os detalhes estão em [docs/adr](docs/adr/README.md). Leia a ADR do assunto antes de implementar.

- ADR só quando as três respostas forem "sim": havia outra opção viável, que foi rejeitada; reverter exige migrar dados ou mexer em várias partes; e outra funcionalidade precisa seguir a decisão. Nos demais casos, atualize `docs/` (0001).
- Não crie, não mude a decisão nem remova ADR sem aprovação do usuário. Ao propor, diga como ela atende aos três critérios (0001).

- Sem comentários no código. Exceção: decisão extremamente importante que precise estar ali e não vá ficar desatualizada. Também não use PHPDoc, nem para tipos (0014).
- Nunca use annotations do Hyperf (`#[Inject]`, `#[Listener]`, `#[Command]`...). Registre em `config/` (0015).
- CQL só em `app/Infrastructure/Persistence`, com valores por binding. Consulta fora desse lugar, ou sem chave de partição, precisa de pedido explícito do usuário (0020).
- O esquema muda só por migrations CQL do Flyway em `database/migrations/`, com reversão em `database/reverts/`. Não use `gen:migration` nem `bin/hyperf.php migrate` (0021).
- Prefira o código mais simples (0016):
  - valide só nas fronteiras do sistema e nas invariantes do domínio, sem checagens defensivas;
  - não crie helpers de uso único nem abstrações para casos hipotéticos;
  - não escreva testes redundantes ou que não falhariam diante de um bug;
  - em revisões, se não houver o que simplificar, diga isso.
- Para passar dados entre camadas, use nesta ordem (0017):
  1. a classe de domínio existente que represente esses dados;
  2. array, se nenhuma representar;
  3. classe de domínio nova, só se a tarefa trouxer um conceito com regra, invariante ou identidade, nunca só para transportar dados.
- Não altere classes existentes em `app/Domain`, a menos que a tarefa peça mudança na regra de negócio ou haja bug nela. Em qualquer outro caso, inclusive para adicionar um getter, pergunte antes (0017).
- Cada caso de uso faz uma ação completa, só com `execute()` público e sem parâmetro que escolha comportamento. Ele usa os repositórios diretamente (0018).
- Um caso de uso só chama outro se precisar da ação inteira, dever mudar junto com ela, usá-la sem alterações e ela não chamar um terceiro. Regra de negócio comum fica no domínio, não em caso de uso (0018).
- Classes do container não têm estado mutável; dados da requisição vão por parâmetro (0004).
- Ids são UUIDv7 gerados no domínio e guardados em `uuid` (0005, 0020).
- Respostas JSON usam o envelope `data`, `error`, `meta`, com o status HTTP correto; `/health` é exceção (0006).
- Eventos de domínio são publicados em memória, depois do commit (0007).
- Rotas sob `/v1` (0008).
- Formato é validado na `Request`; regra de negócio, no domínio (0009).
- Um aggregate fica em uma partição. Não há transação entre partições (0020).
- Datas em `DateTimeImmutable` e UTC, com milissegundos no banco (0010, 0020).
- Priorize testes unitários, sem I/O. Use integração, com Cassandra e Redis reais, só para o que o unitário não prova: consultas, migrations, rotas e registros (0019).
- Testes unitários cobrem ao menos 80% das linhas de `app/`, verificados por `composer test:unit`. Não escreva teste sem valor para atingir o número, nem reduza o limite ou exclua arquivos sem autorização (0019).
- Antes de concluir: `composer cs-fix`, `composer analyse` e `composer test` (0011).
- Commits em inglês, no padrão Conventional Commits (0012).
- Logs na saída padrão, só em `Infrastructure` e `Presentation` (0013).
