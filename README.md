# strike-stream

Captura em tempo real os raios detectados pela rede [Blitzortung](https://www.blitzortung.org) e guarda cada um, com as estações que o detectaram, no Cassandra. Uma API em [Hyperf](https://github.com/hyperf/hyperf) (PHP 8.4 + Swoole) vai expor as consultas por data, região e estação; hoje ela responde só a saúde do serviço.

```mermaid
flowchart LR
    B[(Blitzortung<br/>WebSocket)] --> C[strikes:capture]
    C --> R[(Redis Stream)]
    R --> S[strikes:store]
    S --> K[(Cassandra)]
    A[API HTTP] --> K
```

Tudo roda em Docker: não é preciso ter PHP, Composer, Cassandra ou Redis na máquina.

## Começando

```bash
./hf setup
```

```bash
./hf up
```

O `setup` cria o `.env`, constrói a imagem e instala as dependências. O `up` sobe a API, os dois workers, o Cassandra, o Redis e as interfaces web dos dois bancos, e aplica as migrations.

Confira em http://localhost:9501/health. Em alguns segundos os raios começam a chegar:

```bash
./hf logs capture store
```

```bash
docker compose exec cassandra cqlsh -k strike_stream -e "SELECT id, occurred_at, latitude, longitude FROM strikes LIMIT 10;"
```

Para os demais comandos, rode `./hf help`.

## Comandos principais

| Comando | O que faz |
|---|---|
| `./hf up` / `./hf down` | Sobe ou para o ambiente, mantendo os dados |
| `./hf logs [serviço]` | Acompanha os logs |
| `./hf migrate` | Aplica as migrations do Flyway |
| `./hf test` | Testes unitários e de integração |
| `./hf check` | Formatação, PHPStan e testes, antes de um pull request |
| `./hf web` | Sobe só a interface web do Cassandra, somente leitura |
| `./hf insight` | Sobe só o Redis Insight, para ver a fila no Redis |

## Documentação

| Documento | Conteúdo |
|---|---|
| [Arquitetura](docs/arquitetura.md) | Serviços, camadas, fluxos de captura e armazenamento, garantias e limites |
| [Domínio](docs/dominio.md) | Glossário, aggregate, value objects, factories, portas e casos de uso |
| [Blitzortung](docs/blitzortung.md) | Especificação observada do WebSocket e como o projeto o consome |
| [Banco de dados](docs/banco-de-dados.md) | Tabela `strikes`, geohash, índices SAI, consultas, migrations e formato da fila |
| [Tecnologias](docs/tecnologias.md) | Stack, versões, motivos das escolhas e pools de conexão |
| [Desenvolvimento](docs/desenvolvimento.md) | Ambiente, variáveis, testes, qualidade e convenções |
| [Operação](docs/operacao.md) | Logs, fila, dados, falhas comuns e o que falta para produção |
| [ADRs](docs/adr/README.md) | Decisões de arquitetura e seus motivos |

As regras para quem escreve código, inclusive assistentes de IA, estão no [CLAUDE.md](CLAUDE.md).

## Estado do projeto

| Parte | Situação |
|---|---|
| Captura do feed da Blitzortung | Pronta |
| Fila no Redis Streams, com entrega ao menos uma vez | Pronta |
| Gravação no Cassandra | Pronta |
| Índices de consulta por data, geohash e estação | Prontos |
| API de consulta | Não iniciada |
| Preparação para produção | Pendente: persistência do Redis, deduplicação entre reinícios da captura, replicação do Cassandra |
