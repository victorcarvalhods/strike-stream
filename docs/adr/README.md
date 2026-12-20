# Decisões de arquitetura e desenvolvimento

Como criar ou substituir uma ADR: [ADR 0001](0001-registrar-decisoes-em-adrs.md). Modelo: [template.md](template.md).

| ADR | Status | Pendência no código |
|---|---|---|
| [0001: Registrar decisões em ADRs](0001-registrar-decisoes-em-adrs.md) | Aceita | Não |
| [0002: DDD + Hexagonal sobre a estrutura do Hyperf](0002-ddd-hexagonal-sobre-hyperf.md) | Aceita | Não |
| [0003: Acesso a dados com Db, sem models](0003-acesso-a-dados-com-db.md) | Substituída pela 0025 | – |
| [0004: Ambiente somente em Docker](0004-ambiente-em-docker.md) | Aceita | Não |
| [0005: Estado e corrotinas](0005-estado-e-corrotinas.md) | Aceita | Não |
| [0006: Identificadores UUIDv7](0006-identificadores-uuidv7.md) | Aceita, armazenamento e geração alterados pelas 0026 e 0028 | Não |
| [0007: Envelope de resposta HTTP](0007-envelope-de-resposta-http.md) | Aceita | Não |
| [0008: Eventos de domínio síncronos](0008-eventos-de-dominio-sincronos.md) | Aceita | Não |
| [0009: Rotas e versionamento da API](0009-rotas-e-versionamento.md) | Aceita | Não |
| [0010: Validação de entrada](0010-validacao-de-entrada.md) | Aceita | Sim |
| [0011: Transações](0011-transacoes.md) | Substituída pela 0026 | – |
| [0012: Datas em UTC](0012-datas-em-utc.md) | Aceita, armazenamento alterado pela 0026 | Não |
| [0013: Estratégia de testes](0013-estrategia-de-testes.md) | Substituída pela 0023 | – |
| [0014: Qualidade de código](0014-qualidade-de-codigo.md) | Aceita | Não |
| [0015: Fluxo Git e commits](0015-fluxo-git.md) | Aceita | Não |
| [0016: Logs](0016-logs.md) | Aceita | Não |
| [0017: Comentários no código](0017-comentarios-no-codigo.md) | Aceita | Não |
| [0018: Configuração em arquivos, sem annotations](0018-configuracao-sem-annotations.md) | Aceita | Não |
| [0019: Simplicidade](0019-simplicidade.md) | Aceita | Não |
| [0020: Acesso a dados com query builder, sem models](0020-query-builder-sem-raw-sql.md) | Substituída pela 0025 | – |
| [0024: Migrations com Flyway](0024-migrations-com-flyway.md) | Substituída pela 0027 | – |
| [0025: Query builder e SQL nas migrations](0025-query-builder-e-sql-em-migrations.md) | Substituída pela 0026 | – |
| [0026: Acesso a dados com Cassandra](0026-acesso-a-dados-com-cassandra.md) | Aceita, consulta por data e região alterada pela 0031 | Não |
| [0027: Migrations com Flyway e Cassandra](0027-flyway-com-cassandra.md) | Aceita | Não |
| [0028: Geração de UUIDv7 com ramsey/uuid](0028-geracao-de-uuidv7-com-ramsey.md) | Aceita | Não |
| [0029: Fila de raios com Redis Streams](0029-fila-de-raios-com-redis-streams.md) | Parcialmente substituída pelas 0030 e 0032 | Sim |
| [0030: Workers como commands e pools do Redis](0030-workers-como-commands.md) | Aceita | Sim |
| [0031: Índices SAI para consultas de strikes](0031-indices-sai-para-consultas-de-strikes.md) | Aceita | Não |
| [0032: Excluir da fila as mensagens gravadas, com XACKDEL](0032-excluir-mensagens-gravadas-com-xackdel.md) | Aceita | Não |
| [0021: Uso e estabilidade do domínio](0021-estabilidade-do-dominio.md) | Aceita | Não |
| [0022: Responsabilidade e reuso de casos de uso](0022-casos-de-uso.md) | Aceita | Não |
| [0023: Prioridade de testes unitários e cobertura mínima](0023-cobertura-e-prioridade-de-testes.md) | Aceita | Sim |
