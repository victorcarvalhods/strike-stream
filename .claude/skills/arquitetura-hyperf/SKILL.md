---
name: arquitetura-hyperf
description: Arquitetura DDD + Hexagonal do strike-stream sobre o Hyperf. Use ao criar, mover, renomear ou revisar qualquer classe em app/, ao implementar uma funcionalidade, ao criar casos de uso, eventos, listeners, comandos ou processos, ou ao decidir em qual camada um código deve ficar. Neste projeto, substitui a skill arquitetura-ddd-hexagonal.
---

# Arquitetura do strike-stream

Esta skill diz como fazer. O porquê está em `docs/adr`; leia a ADR citada quando a regra não resolver o caso.

`{Aggregate}`, `{Verbo}` e similares são marcadores. Os exemplos com `Strike` ilustram a forma e não indicam que essas classes existam.

## Estrutura

```text
app/
├── Domain/
│   ├── Aggregate/{Aggregate}.php
│   ├── Entity/{Entity}.php
│   ├── ValueObject/{ValueObject}.php
│   ├── Event/{Aggregate}{AçãoNoPassado}.php
│   ├── Factory/{Classe}Factory.php
│   ├── Service/{Regra}Service.php
│   ├── Repository/{Nome}RepositoryInterface.php
│   ├── Gateway/{Capacidade}Interface.php
│   └── Exception/{Problema}.php
├── Application/
│   └── UseCase/{Verbo}{Substantivo}.php
├── Infrastructure/
│   ├── Persistence/Cassandra{Nome}Repository.php
│   ├── Http/Http{Nome}Repository.php
│   ├── {Assunto}/{Tecnologia}{Capacidade}.php
│   ├── Listener/{Nome}Listener.php
│   └── Job/{Nome}Job.php
└── Presentation/
    ├── Http/
    │   ├── Controller/{Nome}Controller.php
    │   ├── Request/{Ação}Request.php
    │   ├── Resource/{Nome}Resource.php
    │   ├── Response/
    │   ├── Middleware/{Regra}Middleware.php
    │   └── Exception/Handler/{Nome}ExceptionHandler.php
    ├── Console/Command/{Ação}Command.php
    └── Process/{Nome}Process.php
config/                  # rotas, injeção de dependências e registros
database/migrations/ e database/reverts/ (Flyway, ADR 0021)
test/Cases/{Unit,Integration}/
```

Crie uma pasta somente quando houver arquivo para ela. Não crie `Port`, `Adapter`, `DTO`, `Model`, `Modules` ou `Shared`.

## Dependências entre camadas

| Camada | Pode usar |
|---|---|
| `Domain` | somente `Domain` e PHP puro |
| `Application` | `Domain` |
| `Infrastructure` | `Domain`, Hyperf e bibliotecas |
| `Presentation` | `Application`, `Domain` e Hyperf |

`Domain` e `Application` não usam nada do Hyperf: classes, helpers, `Collection`, logger ou `Context`.

## Onde colocar

| O código... | Vai para |
|---|---|
| decide algo do negócio | aggregate, entity ou value object |
| aplica uma regra que envolve vários deles, sem I/O | `Domain/Service` |
| coordena uma ação completa | `Application/UseCase` |
| lê ou grava dados | interface em `Domain/Repository`, implementação em `Infrastructure` |
| usa outra capacidade externa, como publicar eventos | interface em `Domain/Gateway`, implementação em `Infrastructure` |
| recebe HTTP, comando ou mensagem | `Presentation` |
| converte para resposta da API | `Presentation/Http/Resource` |

Em repositórios e tabelas, siga também a skill `persistencia-db`. Em endpoints, a `api-http`.

## Domain

- **Aggregate:** protege as invariantes, e toda mudança interna passa por ele. Referencia outros aggregates só pelo id.
- **Entity:** tem identidade e vive dentro de um aggregate.
- **ValueObject:** imutável, comparado por valor e válido desde a criação.
- **Event:** fato passado e imutável, registrado pelo aggregate.
- **Factory:** único lugar com `new` para essas classes. `create()` cria e registra eventos; `reconstitute()` remonta a partir de dados salvos e não registra.
- **Exception:** regra violada, sem status HTTP.

O instante atual entra por parâmetro quando influencia uma regra. Ids são UUIDv7, gerados pela interface de `Domain/Gateway` (ADR 0005).

### Passar dados entre camadas (ADR 0017)

1. Use a classe de domínio existente que represente os dados.
2. Se nenhuma representar, use array.
3. Crie uma classe de domínio só se a tarefa trouxer um conceito com regra, invariante ou identidade.

Não desmonte um objeto em array no meio do caminho, nem o preencha com valores falsos para reaproveitá-lo.

### Alterar o domínio (ADR 0017)

Altere uma classe existente em `app/Domain` somente se a tarefa pedir mudança na regra de negócio ou se houver bug nessa regra. Em qualquer outro caso, inclusive para adicionar um getter, explique a necessidade e pergunte ao usuário.

Acrescentar um método a uma interface de `Repository` ou `Gateway` é permitido quando o caso de uso da tarefa precisa dele.

## Casos de uso (ADR 0018)

```php
final class StoreStrike
{
    public function __construct(
        private readonly StrikeRepositoryInterface $strikes,
        private readonly StrikeFactory $factory,
    ) {
    }

    public function execute(float $latitude, float $longitude, DateTimeImmutable $occurredAt): Strike
    {
        $strike = $this->factory->create($latitude, $longitude, $occurredAt);
        $this->strikes->save($strike);

        return $strike;
    }
}
```

- Faz uma ação completa. Buscar, aplicar a regra, salvar e publicar eventos são passos dela, não casos de uso separados.
- Só `execute()` é público, e nenhum parâmetro escolhe entre comportamentos.
- Usa os repositórios diretamente. Repetir uma sequência curta de chamadas é aceito.
- Não abre transação, não registra log e não formata saída.
- Se houver eventos, publica-os depois de salvar, por uma interface em `Domain/Gateway` (ADR 0007).

Um caso de uso só chama outro se todas as condições forem verdadeiras:

1. Precisa da ação inteira, com todos os efeitos.
2. Deve mudar junto quando a regra do outro mudar.
3. Usa o outro sem alterá-lo.
4. O outro não chama um terceiro.

Cada um grava a própria transação: se o segundo falhar, o primeiro permanece gravado. Se isso for inaceitável, não componha. Regra de negócio comum vai para o domínio, nunca para um caso de uso compartilhado.

## Hyperf

### Registro em `config/`, nunca por annotation (ADR 0015)

| Classe | Onde registrar |
|---|---|
| implementação de interface | `config/autoload/dependencies.php` |
| controller e rota | `config/routes.php` |
| listener | `config/autoload/listeners.php` |
| comando | `config/autoload/commands.php` |
| processo | `config/autoload/processes.php` |
| middleware global | `config/autoload/middlewares.php` |
| exception handler | `config/autoload/exceptions.php` |
| aspect | `config/autoload/aspects.php` |

```php
return [
    StrikeRepositoryInterface::class => CassandraStrikeRepository::class,
];
```

- Classe sem registro não gera erro: só não executa. Confira depois de criar.
- `gen:listener`, `gen:command` e `gen:process` geram annotations. Remova-as e registre a classe.
- `env()` só aparece em `config/`.

### Corrotinas (ADR 0004)

O container entrega a mesma instância a todas as requisições simultâneas.

- Classes do container não guardam dados de requisição: só dependências `private readonly`.
- Não use propriedade estática mutável, superglobais, `exit` ou `die`.
- Aggregates e entities podem ser mutáveis, pois são criados a cada uso.

## Nomenclatura

- Código em inglês, classes `final`, `declare(strict_types=1)`, sem comentários nem PHPDoc.
- Interfaces com sufixo `Interface`. Implementações com a tecnologia como prefixo (`Cassandra`, `Http`, `Redis`).
- Em `Domain` e `Application`, só factories, domain services e interfaces de repositório levam o tipo no nome.
- Em `Presentation`, o sufixo indica o tipo.

## Passos de uma funcionalidade

1. Verifique quais classes de domínio e repositórios já existem.
2. Modele no `Domain` apenas o que faltar.
3. Declare as interfaces de que o caso de uso precisa.
4. Escreva o caso de uso e seu teste em `test/Cases/Unit`, com implementações falsas das interfaces.
5. Implemente a `Infrastructure` e registre em `config/`.
6. Exponha pela `Presentation`.
7. Teste em `test/Cases/Unit` as decisões e conversões da `Infrastructure` e da `Presentation`. Em `test/Cases/Integration`, só consultas, rotas e registros (ADR 0019).
8. Rode (o `test` falha se a cobertura unitária de `app/` ficar abaixo de 80%):

```bash
docker compose exec app composer cs-fix
docker compose exec app composer analyse
docker compose exec app composer test
```
