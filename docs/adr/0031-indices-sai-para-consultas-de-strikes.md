# ADR 0031: Índices SAI para consultas de strikes

- **Status:** Aceita
- **Data:** 2026-12-20

Altera a regra de consulta por chave de partição da [ADR 0026](0026-acesso-a-dados-com-cassandra.md), só para a tabela `strikes`, e usa a exceção pedida pelo usuário ao [CLAUDE.md](../../CLAUDE.md).

## Contexto

A tabela `strikes` tem `id` como chave de partição, então nenhuma consulta por data, região ou estação funcionava sem `ALLOW FILTERING`. A ADR 0026 manda desenhar uma tabela por consulta, mas a futura API precisa filtrar por intervalo de data e horário, por região e por estação de captura, com as três combináveis. Uma tabela por consulta duplicaria cada raio em várias partições. Este projeto só tem dados de desenvolvimento, então o custo de leitura de índices é aceitável agora.

O horário do `id` não serve como critério de data: o `id` é UUIDv7 e o CQL não extrai o horário dele. O horário do `id` é o da captura, e não o do raio. O filtro de data usa `occurred_at`.

## Decisão

- **Índices SAI na própria `strikes`:**
  - `strikes_occurred_at_idx` em `occurred_at`;
  - `strikes_geohashes_idx` em `geohashes`;
  - `strikes_stations_idx` em `stations`.
- **`geohashes set<text>`:** guarda os prefixos do geohash do raio nas precisões 2 a 5, calculados na `Infrastructure` (`Geohash::prefixes()`). Um raio em `6gyf4` grava `{'6g', '6gy', '6gyf', '6gyf4'}`. Os quatro prefixos ficam num único `set`, para que um índice atenda qualquer precisão com `CONTAINS`.
- **`stations set<int>`:** guarda os `stationId` distintos de `detections`. `detections` continua como JSON, sem mudança, porque texto não é indexável. Um raio sem detecções grava um conjunto vazio, que o Cassandra guarda como nulo.
- **`latitude` e `longitude` não têm índice.** A região é consultada por geohash.
- **Consulta sem chave de partição:** o usuário autorizou consultas por `occurred_at`, `geohashes` e `stations` sem chave de partição, como exceção à ADR 0026. Nenhuma consulta desses índices usa `ALLOW FILTERING`. Toda consulta tem intervalo em `occurred_at`.
- **Região:** a futura API cobre o retângulo pedido com as células de `Geohash::cover()` numa precisão adequada ao tamanho dele, e consulta cada célula com `CONTAINS`. A borda das células passa do retângulo, então a API descarta os raios de fora pela latitude e longitude. Essa filtragem fica para a API.
- **Várias células ou estações:** a API faz uma consulta por valor e junta os resultados. Não foi verificado se o SAI do Cassandra 5.0 aceita `IN` ou `OR` nessas colunas; se aceitar, a API pode usar uma consulta só.
- **Limites para a futura API:** intervalo máximo de 7 dias, `LIMIT` obrigatório e filtro final pela latitude e longitude. Ler mais de uma página exige nova ADR, como manda a ADR 0026.
- **Linhas antigas:** raios gravados antes desta ADR não têm `geohashes` nem `stations` e não aparecem nas consultas por região ou estação. Não há backfill.
- **Migrations:** uma alteração de esquema por arquivo, como manda a ADR 0027. As reversões ficam em `database/reverts/`. Como o `flyway-revert` desfaz uma migration por execução, desfazer esta mudança exige cinco execuções.

## Alternativas

- **Tabela `strikes_by_hour`, particionada por hora:** é a alternativa para quando a leitura degradar. Não foi escolhida agora para evitar uma tabela duplicada, com escrita em duas partições, quando o volume ainda é baixo. Ficou registrada como o caminho a seguir.
- **Índices SAI em `latitude` e `longitude`:** a região exigiria um retângulo com duas faixas e não seria mais simples que geohash. Descartada.
- **Consulta com `ALLOW FILTERING`:** varre a tabela inteira. Proibida pelo projeto.

## Consequências

- **Leitura:** a consulta vai a todos os intervalos de token e consulta o índice de cada SSTable. É rápida com um nó e pouca base. A latência cresce com o volume e com o número de nós.
- **Escrita:** continua uma gravação por raio. Ela ganha quatro textos curtos e algumas dezenas de inteiros, porque cada raio tem dezenas de detecções. Os índices são montados na descarga da memtable e na compactação. O índice de `stations` é o mais pesado dos três, porque cada raio gera várias entradas nele.
- **Precisão:** o geohash máximo é 5, porque a localização da Blitzortung tem erro de alguns quilômetros. Precisão maior não traz ganho real.
- **Quando rever:** quando a consulta de "hoje" passar de um limite de latência a definir, ou quando o cluster tiver mais de um nó. Nesse caso, migrar para `strikes_by_hour`, o que afeta só o repositório.
