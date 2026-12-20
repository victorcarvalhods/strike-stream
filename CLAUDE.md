# strike-stream

Hyperf 3.2 rodando só em Docker: execute PHP e Composer com `docker compose exec app ...`.
Não use models. O banco é Cassandra, acessado por CQL em `app/Infrastructure/Persistence`, com valores por binding (0026).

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

O motivo e os detalhes estão em [docs/adr](docs/adr/README.md). Leia a ADR do assunto antes de implementar; para mudar um padrão, crie uma nova.

- Sem comentários no código. Exceção: decisão extremamente importante que precise estar ali e não vá ficar desatualizada. Também não use PHPDoc, nem para tipos (0017).
- Nunca use annotations do Hyperf (`#[Inject]`, `#[Listener]`, `#[Command]`...). Registre em `config/` (0018).
- CQL só em `app/Infrastructure/Persistence`, com valores por binding. Consulta fora desse lugar, ou sem chave de partição, precisa de pedido explícito do usuário (0026).
- O esquema muda só por migrations CQL do Flyway em `database/migrations/`, com reversão em `database/reverts/`. Não use `gen:migration` nem `bin/hyperf.php migrate` (0027).
- Prefira o código mais simples (0019):
  - valide só nas fronteiras do sistema e nas invariantes do domínio, sem checagens defensivas;
  - não crie helpers de uso único nem abstrações para casos hipotéticos;
  - não escreva testes redundantes ou que não falhariam diante de um bug;
  - em revisões, se não houver o que simplificar, diga isso.
- Para passar dados entre camadas, use nesta ordem (0021):
  1. a classe de domínio existente que represente esses dados;
  2. array, se nenhuma representar;
  3. classe de domínio nova, só se a tarefa trouxer um conceito com regra, invariante ou identidade, nunca só para transportar dados.
- Não altere classes existentes em `app/Domain`, a menos que a tarefa peça mudança na regra de negócio ou haja bug nela. Em qualquer outro caso, inclusive para adicionar um getter, pergunte antes (0021).
- Cada caso de uso faz uma ação completa, só com `execute()` público e sem parâmetro que escolha comportamento. Ele usa os repositórios diretamente (0022).
- Um caso de uso só chama outro se precisar da ação inteira, dever mudar junto com ela, usá-la sem alterações e ela não chamar um terceiro. Regra de negócio comum fica no domínio, não em caso de uso (0022).
- Classes do container não têm estado mutável; dados da requisição vão por parâmetro (0005).
- Ids são UUIDv7 gerados no domínio e guardados em `uuid` (0006, 0026).
- Respostas JSON usam o envelope `data`, `error`, `meta`, com o status HTTP correto; `/health` é exceção (0007).
- Eventos de domínio são publicados em memória, depois do commit (0008).
- Rotas sob `/v1` (0009).
- Formato é validado na `Request`; regra de negócio, no domínio (0010).
- Um aggregate fica em uma partição. Não há transação entre partições (0026).
- Datas em `DateTimeImmutable` e UTC, com milissegundos no banco (0012, 0026).
- Priorize testes unitários, sem I/O. Use integração, com Cassandra e Redis reais, só para o que o unitário não prova: consultas, migrations, rotas e registros (0023).
- Testes unitários cobrem ao menos 80% das linhas de `app/`, verificados por `composer test:unit`. Não escreva teste sem valor para atingir o número, nem reduza o limite ou exclua arquivos sem autorização (0023).
- Antes de concluir: `composer cs-fix`, `composer analyse` e `composer test` (0014).
- Commits em inglês, no padrão Conventional Commits (0015).
- Logs na saída padrão, só em `Infrastructure` e `Presentation` (0016).
