# Tecnologias

Tudo roda em Docker. Na máquina só são necessários o Docker e o Docker Compose ([ADR 0004](adr/0004-ambiente-em-docker.md)). As versões abaixo vêm do `composer.lock`, do `Dockerfile` e do `docker-compose.yml`.

## Aplicação

| Tecnologia | Versão | Para quê |
|---|---|---|
| PHP | 8.4 | Linguagem. Imagem base `hyperf/hyperf:8.4-alpine-v3.22-swoole`. |
| Swoole | o da imagem base | Servidor HTTP e corrotinas: I/O de rede suspende só a corrotina, não o processo. |
| Hyperf | 3.2 | Framework: container de injeção, HTTP, commands, Redis, logger, configuração. |
| `hyperf/command` | 3.2.6 | Os workers `strikes:capture` e `strikes:store`. |
| `hyperf/redis` | 3.2.0 | Cliente Redis com pool de conexões. |
| `hyperf/websocket-client` | 3.2.0 | Cliente WebSocket com corrotinas, usado no feed da Blitzortung. |
| `ramsey/uuid` | 4.10.0 | Geração de UUIDv7 ([ADR 0028](adr/0028-geracao-de-uuidv7-com-ramsey.md)). |
| Monolog | 3.14.0 | Logs na saída padrão, em texto no desenvolvimento e JSON em produção ([ADR 0016](adr/0016-logs.md)). |
| Extensão `cassandra` | `he4rt/scylladb-php-driver` v1.5.1 | Driver nativo do Cassandra, compilado no `Dockerfile` com suporte a Swoole e o backend `cassandra` (driver C++ da DataStax). |

`hyperf/process` ainda está no `composer.json`, mas nenhum processo do Hyperf é usado. A remoção está pendente ([ADR 0030](adr/0030-workers-como-commands.md)).

## Dados

| Tecnologia | Versão | Para quê |
|---|---|---|
| Apache Cassandra | 5.0 | Banco principal. Guarda os raios na tabela `strikes`. Ver [banco-de-dados.md](banco-de-dados.md). |
| Índices SAI | Cassandra 5.0 | Consultas por data, geohash e estação sem chave de partição ([ADR 0031](adr/0031-indices-sai-para-consultas-de-strikes.md)). |
| Redis | 8.12 (`redis:8.12-alpine`) | Fila entre captura e armazenamento, num Redis Stream. O pool `default` fica para o cache do Hyperf. |
| Flyway | 13.15.0 | Migrations CQL do Cassandra ([ADR 0027](adr/0027-flyway-com-cassandra.md)). |

## Por que estas escolhas

- **Hyperf com Swoole:** o feed da Blitzortung é uma conexão longa, e a gravação no Cassandra e a fila são I/O constante. Com corrotinas, um único processo atende tudo isso sem bloquear. O Hyperf traz pools e injeção de dependências prontos para esse modelo.
- **Cassandra:** a carga é quase só escrita, contínua, de dados que não mudam depois de gravados (série temporal). O Cassandra escreve rápido, escala adicionando nós e tem TTL e compactação por janela de tempo, caso a retenção seja definida ([ADR 0026](adr/0026-acesso-a-dados-com-cassandra.md)).
- **Redis Streams, e não listas nem `hyperf/async-queue`:** o stream tem grupos de consumo, pendências e confirmação. Um raio só sai da fila depois de gravado, com `XACKDEL`, que confirma e apaga a entrada numa operação só e exige Redis 8.2 ou mais novo ([ADR 0032](adr/0032-excluir-mensagens-gravadas-com-xackdel.md)). O `async-queue` usa listas sem confirmação real e só consome por processo do Hyperf ([ADR 0029](adr/0029-fila-de-raios-com-redis-streams.md), [ADR 0030](adr/0030-workers-como-commands.md)).
- **Commands, e não processos do Hyperf:** cada worker é um container próprio, reiniciado pelo Docker, e os loops não dependem do ciclo de vida do servidor HTTP ([ADR 0030](adr/0030-workers-como-commands.md)).
- **Flyway:** migrations versionadas em CQL puro, com histórico no próprio keyspace.

## Pools de conexão

| Recurso | Pool | Configuração |
|---|---|---|
| Redis, cache | `default` | `config/autoload/redis.php`: até 10 conexões. |
| Redis, fila | `queue` | `config/autoload/redis.php`: até 2 conexões, `read_timeout` de 10 s, acima do `BLOCK` de 5 s do `XREADGROUP`. |
| Cassandra | sessão persistente do driver | Uma sessão por processo, reaproveitada a cada consulta (`withPersistentSessions(true)`). Timeouts de 2 s em `config/autoload/cassandra.php`. |
| WebSocket | nenhum | É uma única conexão longa. O Hyperf não oferece pool para esse cliente, e um pool não traria ganho. |

## Qualidade e testes

| Ferramenta | Versão | Comando |
|---|---|---|
| PHPUnit | 11.5 | `composer test:unit` e `composer test:integration` |
| `hyperf/testing` (`co-phpunit`) | 3.2.0 | Roda os testes de integração dentro de corrotinas. |
| Mockery | 1.6 | Dublês nos testes unitários. |
| PCOV | o da imagem `dev` | Cobertura dos testes unitários, com mínimo de 80% em `app/` ([ADR 0023](adr/0023-cobertura-e-prioridade-de-testes.md)). |
| PHPStan | 2.4 | `composer analyse`, configurado em `phpstan.neon.dist`. |
| PHP CS Fixer | 3.95 | `composer cs-fix`. |
| `hyperf/watcher` | 3.2.2 | Reinicia o servidor HTTP ao alterar `app/` ou `config/` (`server:watch`, só no `dev`). |
| GitHub Actions | – | `.github/workflows/ci.yml`: estilo, análise estática, testes unitários com cobertura e testes de integração com migrations. |

## Ferramentas de apoio

| Ferramenta | Para quê |
|---|---|
| `./hf` | Script na raiz com os comandos do dia a dia: subir o ambiente, migrations, testes e qualidade. Ver [desenvolvimento.md](desenvolvimento.md). |
| `cassandra-web` (`ipushc/cassandra-web:v1.1.6`) | Interface web somente leitura para ver os dados do Cassandra no ambiente local. Sobe com `./hf up` ou `./hf web`. Ver os riscos em [operacao.md](operacao.md#interface-web-do-cassandra). |
| Redis Insight (`redis/redisinsight:3.12.0`) | Interface oficial do Redis para ver o stream da fila e rodar comandos no ambiente local. Sobe com `./hf up` ou `./hf insight`. Ver [operacao.md](operacao.md#redis-insight). |

## Imagens Docker

| Alvo do `Dockerfile` | Uso |
|---|---|
| `cassandra-ext` | Compila a extensão `cassandra.so`. |
| `base` | PHP, Swoole e a extensão. Fuso do container: `America/Sao_Paulo`, mas o código grava e compara datas em UTC ([ADR 0012](adr/0012-datas-em-utc.md)). |
| `dev` | Usuário com o UID e o GID do host, PCOV e `server:watch`. Usado pelo Docker Compose. |
| `migrations` | Flyway com as migrations embutidas. |
| `prod` | Imagem de produção, com `php bin/hyperf.php start`. |
