# Desenvolvimento

Guia para preparar o ambiente, rodar os testes e contribuir. Tudo roda em Docker: não é preciso ter PHP, Composer, Cassandra ou Redis na máquina ([ADR 0003](adr/0003-ambiente-em-docker.md)).

## Requisitos

- Docker com o plugin Compose v2.
- Bash, para o script `./hf`.
- Portas livres em `127.0.0.1`: 9501 (API), 9042 (Cassandra), 3000 (interface web do Cassandra) e 5540 (Redis Insight).

## Primeira vez

```bash
./hf setup
```

```bash
./hf up
```

O `setup` cria o `.env` a partir do `.env.example`, constrói a imagem e instala as dependências do Composer. O `up` sobe todos os serviços, espera o Cassandra ficar saudável e aplica as migrations.

Confira em http://localhost:9501/health. A resposta esperada é `{"database":true}`.

Sem o script, o equivalente é:

```bash
cp .env.example .env
```

```bash
docker compose up -d --build
```

```bash
docker compose run --rm flyway migrate
```

Alterações em `app/` e `config/` reiniciam o servidor HTTP automaticamente. Os workers `capture` e `store` não recarregam: reinicie-os com `./hf restart capture store`.

## Script `./hf`

| Comando | O que faz |
|---|---|
| `./hf setup` | Prepara `.env`, imagem e dependências |
| `./hf up` | Sobe app, captura, armazenamento, Cassandra, Redis, cassandra-web e Redis Insight, e aplica as migrations |
| `./hf down` | Para os containers e mantém os dados |
| `./hf clean` | Para os containers e apaga os volumes do Cassandra e do Redis (pede confirmação) |
| `./hf web` | Sobe só a interface web do Cassandra, somente leitura |
| `./hf insight` | Sobe só o Redis Insight, para ver a fila no Redis |
| `./hf status` | Lista os serviços |
| `./hf logs [serviço]` | Acompanha os logs |
| `./hf restart [serviço]` | Reinicia os serviços |
| `./hf migrate [info\|validate\|repair\|revert\|reset]` | Migrations do Flyway ([banco-de-dados.md](banco-de-dados.md#migrations)) |
| `./hf test` | Testes unitários e de integração |
| `./hf test:unit` | Só os unitários, sem banco |
| `./hf test:integration` | Só os de integração, com Cassandra e Redis |
| `./hf cs-fix` | Formata o código |
| `./hf analyse` | Roda o PHPStan |
| `./hf check` | `cs-fix`, `analyse` e os testes, nessa ordem |
| `./hf composer <args>` | Composer no container `app` |
| `./hf php <args>` | PHP no container `app`, por exemplo `./hf php bin/hyperf.php list` |
| `./hf shell` | Shell no container `app` |

Quando o `app` está rodando, o script usa `docker compose exec`. Quando não está, usa `docker compose run --rm`.

## Variáveis de ambiente

Ficam no `.env`. Os valores do `.env.example` servem para o ambiente local.

| Variável | Padrão | Uso |
|---|---|---|
| `APP_NAME` | `strike-stream` | Nome da aplicação |
| `APP_ENV` | `dev` | `prod` troca os logs para JSON em nível `info` |
| `APP_PORT` | `9501` | Porta da API no host |
| `CASSANDRA_FORWARD_PORT` | `9042` | Porta do Cassandra no host |
| `CASSANDRA_WEB_PORT` | `3000` | Porta da interface web do Cassandra no host |
| `REDIS_INSIGHT_PORT` | `5540` | Porta do Redis Insight no host |
| `CASSANDRA_HOSTS` | `cassandra` | Nós do Cassandra, separados por vírgula |
| `CASSANDRA_PORT` | `9042` | Porta do Cassandra |
| `CASSANDRA_KEYSPACE` | `strike_stream` | Keyspace |
| `CASSANDRA_USERNAME`, `CASSANDRA_PASSWORD` | vazios | Credenciais. Vazias, a conexão é sem autenticação |
| `REDIS_HOST`, `REDIS_PORT`, `REDIS_AUTH`, `REDIS_DB` | `redis`, `6379`, nulo, `0` | Conexão com o Redis, usada pelos dois pools |
| `BLITZORTUNG_HOSTS` | `ws1`, `ws2` e `ws8` | Hosts do feed, separados por vírgula |

`env()` só é chamado em `config/`. As classes leem a configuração por `ConfigInterface`.

## Testes

| Suíte | Comando | O que cobre |
|---|---|---|
| Unitária | `./hf test:unit` | Domínio, casos de uso e as decisões e conversões da `Infrastructure` e da `Presentation`, sem I/O |
| Integração | `./hf test:integration` | Consultas e migrations no Cassandra, fila no Redis, rotas HTTP e registros |

- Os testes unitários são a prioridade. A integração fica para o que o unitário não prova ([ADR 0019](adr/0019-cobertura-e-prioridade-de-testes.md)).
- `composer test:unit` falha se a cobertura de linhas de `app/` ficar abaixo de 80% (`test/check-coverage.php`). Não reduza o limite nem exclua arquivos sem acordo.
- A integração usa o keyspace `strike_stream_test` e o banco 1 do Redis. O `./hf test:integration` recria o keyspace com o `flyway-test` antes de rodar.
- Os loops infinitos dos workers e do feed são interrompidos nos testes por `HyperfTest\Support\StopLoop`, lançada pelos dublês.
- O frame real usado no teste do decodificador LZW está em `test/Fixtures/blitzortung/strike-frame.b64`.

## Qualidade

Antes de abrir um pull request:

```bash
./hf check
```

Isso roda `composer cs-fix`, `composer analyse` e os testes ([ADR 0011](adr/0011-qualidade-de-codigo.md)). O CI, em `.github/workflows/ci.yml`, roda o mesmo em cada pull request e em cada push na `main`: estilo em modo `--dry-run`, PHPStan, testes unitários com cobertura, migrations, testes de integração e uma reversão seguida de nova aplicação da última migration.

## Convenções

As regras completas estão no [CLAUDE.md](../CLAUDE.md) e nas [ADRs](adr/README.md). As principais:

- **Camadas:** `Domain` e `Application` não usam nada do Hyperf. Ver [arquitetura.md](arquitetura.md).
- **Sem annotations do Hyperf.** Dependências, commands, rotas e listeners são registrados em `config/` ([ADR 0015](adr/0015-configuracao-sem-annotations.md)).
- **Sem comentários nem PHPDoc**, salvo decisão importante que precise estar no código ([ADR 0014](adr/0014-comentarios-no-codigo.md)).
- **Código mais simples:** validação só nas fronteiras e nas invariantes do domínio, sem helpers de uso único nem abstrações para casos hipotéticos ([ADR 0016](adr/0016-simplicidade.md)).
- **Casos de uso:** uma ação completa por classe, só com `execute()` público ([ADR 0018](adr/0018-casos-de-uso.md)).
- **Domínio estável:** classes existentes de `app/Domain` só mudam por regra de negócio ou bug ([ADR 0017](adr/0017-estabilidade-do-dominio.md)).
- **Classes do container sem estado mutável:** dados de requisição vão por parâmetro ([ADR 0004](adr/0004-estado-e-corrotinas.md)).
- **CQL só em `app/Infrastructure/Persistence`**, com valores por binding ([ADR 0020](adr/0020-acesso-a-dados-com-cassandra.md)).
- **HTTP:** rotas sob `/v1`, respostas no envelope `data`, `error`, `meta`, com o status correto. `/health` é a exceção ([ADR 0006](adr/0006-envelope-de-resposta-http.md), [ADR 0008](adr/0008-rotas-e-versionamento.md)).
- **Logs** na saída padrão, só em `Infrastructure` e `Presentation` ([ADR 0013](adr/0013-logs.md)).

## Git

- Trunk-based: branches curtas a partir da `main`, com nomes como `feat/store-strike`, integradas por pull request ([ADR 0012](adr/0012-fluxo-git.md)).
- Commits em inglês, no padrão [Conventional Commits](https://www.conventionalcommits.org): `feat`, `fix`, `refactor`, `test`, `docs`, `build`, `ci` e `chore`.
- Cada commit trata de um assunto e mantém os testes passando.
- A `main` não aceita push direto, force-push nem exclusão. O merge é só por squash, com o título do pull request como mensagem do commit, e exige os checks do CI verdes, a branch atualizada com a `main` e as conversas resolvidas. A branch é apagada após o merge.
- O título do pull request segue Conventional Commits, verificado por `.github/workflows/pr-title.yml`.
- O Dependabot abre pull requests semanais para Composer, GitHub Actions e Docker (`.github/dependabot.yml`).

## Decisões novas

O que vira ADR, e como mudar ou remover uma, está na [ADR 0001](adr/0001-registrar-decisoes-em-adrs.md). Para uma nova, parta de [docs/adr/template.md](adr/template.md) e atualize a tabela em [docs/adr/README.md](adr/README.md).

## Assistentes de IA

O projeto traz instruções para o Claude Code no [CLAUDE.md](../CLAUDE.md) e skills em `.claude/skills`:

| Skill | Quando |
|---|---|
| `arquitetura-hyperf` | Qualquer classe em `app/`, casos de uso, registro em `config/` |
| `persistencia-db` | Repositórios, consultas e migrations |
| `api-http` | Rotas, controllers, validação, respostas e erros |
