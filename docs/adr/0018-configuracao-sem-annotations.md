# ADR 0018: Configuração em arquivos, sem annotations

- **Status:** Aceita
- **Data:** 2026-12-20

## Contexto

O Hyperf permite registrar quase tudo por annotations (atributos PHP). Isso espalha a configuração pelas classes e acopla o código ao framework.

## Decisão

Nunca usar annotations do Hyperf nem de suas bibliotecas. Toda configuração fica em `config/`.

| Em vez de | Usar |
|---|---|
| `#[Inject]`, `#[Value]` | construtor e `config/autoload/dependencies.php` |
| `#[Controller]`, `#[GetMapping]` e similares | `config/routes.php` |
| `#[Middleware]` | `config/routes.php` ou `config/autoload/middlewares.php` |
| `#[Listener]` | `config/autoload/listeners.php` |
| `#[Command]` | `config/autoload/commands.php` |
| `#[Process]` | `config/autoload/processes.php` |
| `#[Aspect]` | `config/autoload/aspects.php` |
| `#[ExceptionHandler]` | `config/autoload/exceptions.php` |
| `#[Crontab]` | `config/autoload/crontab.php` |
| `#[Cacheable]` e similares | chamada explícita ao cache, na `Infrastructure` |

- Os geradores `gen:*` podem criar classes com annotations. Nesse caso, remova-as e registre a classe na configuração.
- Nos testes, o PHPUnit só aceita data providers por atributo. `#[DataProvider]` e `#[TestWith]` são permitidos por não serem configuração da aplicação.

## Consequências

- Tudo o que está ativo na aplicação pode ser visto em `config/`.
- Criar uma classe dessas exige também registrá-la. Esquecer o registro não gera erro: ela só não executa.
