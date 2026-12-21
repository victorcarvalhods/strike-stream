# Blitzortung

A [Blitzortung.org](https://www.blitzortung.org) é uma rede colaborativa de estações que detectam descargas atmosféricas. Cada estação registra o sinal de rádio de um raio, e o servidor da rede calcula a posição pela diferença dos tempos de chegada entre as estações. O resultado é publicado ao vivo num WebSocket público, que o strike-stream consome.

Este documento tem duas partes: o comportamento do WebSocket, observado em testes de 20/12/2026, e como o projeto o consome. **A especificação não é oficial** e pode mudar sem aviso.

## Especificação observada

### Hosts

| Host | Situação |
|---|---|
| `wss://ws1.blitzortung.org:443/` | Funciona |
| `wss://ws2.blitzortung.org:443/` | Funciona |
| `wss://ws8.blitzortung.org:443/` | Funciona |
| `wss://ws7.blitzortung.org:443/` | Falha no TLS: apresenta o certificado de `maps.blitzortung.org` |

`ws1`, `ws2` e `ws8` são réplicas: entregam os mesmos raios. Numa janela ao vivo, os três tiveram os mesmos 33 raios, sem nenhum exclusivo. A mediana da diferença de chegada ficou em até 23 ms, com máximo de 83 ms. Só o campo `delay` diferiu, em 11 dos 33.

### Abertura

| Item | Comportamento |
|---|---|
| Handshake | Upgrade HTTP padrão, resposta `101` |
| Autenticação | Nenhuma: não exige token, cookie, `Origin` nem `User-Agent` |
| Subprotocolo | Nenhum |
| Inscrição | O cliente envia o texto `{"a":111}`. Não há confirmação: os dados começam a chegar |

### Ciclo de vida

| Situação | O que acontece |
|---|---|
| Após a inscrição | Chega um histórico recente, com raios de até cerca de 3 min, e depois o fluxo ao vivo |
| Conexão sem inscrição | O TCP é cortado em 61 s, sem frame de close |
| Primeira mensagem inválida | Sem resposta e sem erro; nada chega em 20 s |
| Inscrito, sem enviar mais nada | Continuou aberta por 240 s |
| Ping do servidor | Não observado |
| Ping do cliente | O servidor responde com pong |
| Close do cliente (1000) | O servidor devolve close 1000 |
| Retomada de sessão | Não encontrada: reconectar exige nova inscrição e repete o histórico |

Os comandos `{"send":false}`, `{"sig":false}` e `{}`, usados pelo cliente web oficial, e o reenvio de `{"a":111}` não tiveram efeito observável.

### Formato das mensagens

Um frame de texto por raio. O conteúdo é um JSON comprimido com **LZW**, em que cada caractere Unicode é um código:

- o primeiro caractere é literal e inicia a saída;
- código abaixo de 256 é o próprio caractere;
- código a partir de 256 é uma entrada do dicionário;
- a cada código lido, o dicionário ganha a sequência anterior mais o primeiro caractere da atual;
- se o código ainda não existe no dicionário, a sequência atual é a anterior mais o primeiro caractere dela.

### Campos do raio

Faixas de 393 mensagens capturadas, com 166 raios distintos. São valores observados, não limites garantidos.

| Campo | Tipo | Observado | Significado |
|---|---|---|---|
| `time` | inteiro de 64 bits | cerca de 1,8 × 10¹⁸ | instante do raio, Unix em nanossegundos |
| `lat` | decimal | -54,7 a 43,4 | latitude em graus |
| `lon` | decimal | -128,6 a 160,1 | longitude em graus |
| `alt` | inteiro | sempre 0 | altitude |
| `pol` | inteiro | sempre 0 | polaridade |
| `mds` | inteiro | 2049 a 14992 | desvio máximo do sinal (*) |
| `mcg` | inteiro | 72 a 270 | maior vão angular entre estações, em graus (*) |
| `status` | inteiro | 0, 1, 2 | não identificado |
| `region` | inteiro | 0 a 9, exceto 6 | código de região (*) |
| `delay` | decimal ou inteiro | 2,1 a 175,1 | atraso em segundos; varia entre hosts |
| `latc`, `lonc` | inteiro nas amostras | sempre 0 | correção somada a `lat` e `lon` |
| `sig` | lista de objetos | 10 a 40 itens | estações que detectaram o raio |

### Campos da estação (`sig[]`)

| Campo | Tipo | Observado | Significado |
|---|---|---|---|
| `sta` | inteiro | 14 a 3333 | ID da estação |
| `time` | inteiro | 74961 a 24034825 | diferença de tempo em relação ao raio, em ns (*) |
| `lat`, `lon` | decimal | coordenadas | posição da estação |
| `alt` | inteiro | -33 a 2755 | altitude, provavelmente em metros (*) |
| `status` | inteiro | 1, 2, 4, 9, 10, 12, 16, 24 | parece ser um conjunto de bits (*) |

(*) Inferido pelo nome, pelos valores ou pelo cliente oficial; não confirmado.

### Exemplo decodificado

```json
{"time":1797783698081418000,"lat":-26.02711,"lon":160.061226,"alt":0,"pol":0,
 "mds":11366,"mcg":255,"status":0,"region":2,
 "sig":[{"sta":1631,"time":2334379,"lat":-27.483639,"lon":153.093277,"alt":49,"status":4}],
 "delay":4.6,"lonc":0,"latc":0}
```

### Identificação do raio

O raio não traz ID nem número de sequência. O único identificador na mensagem é o `sta`, que é da estação.

A combinação `time` + `lat` + `lon` se manteve igual entre `ws1`, `ws2` e `ws8` e identifica o raio. Para um ID estável, derive-o desses três campos:

```text
id = hash(time + "|" + lat + "|" + lon)
```

- Não inclua `delay` nem `sig` na chave: o `delay` varia entre hosts, e não foi testado a fundo se a lista de estações muda entre repetições.
- Leia `time` como inteiro de 64 bits. Arredondado, ele deixa de servir como chave.

### Recomendações para o cliente

- Conectar em um host por vez e trocar para outro em caso de falha ou silêncio.
- Enviar ping periodicamente e reconectar se não houver resposta.
- Deduplicar pela chave acima: há repetição até dentro de uma única conexão, e o histórico volta a cada reconexão.
- Ler `time` como inteiro de 64 bits: ele passa de 2⁵³ e perde precisão em ponto flutuante.
- Tratar `delay`, `latc` e `lonc` como decimais.

### Não testado

Sessões de várias horas, limites de conexão, comportamento sob carga alta e silêncio de mais de 60 s depois da inscrição. A comparação entre hosts cobre uma única janela curta.

## Como o strike-stream consome o feed

O consumo fica em `App\Infrastructure\Blitzortung\BlitzortungStrikeFeed`, que implementa `StrikeFeedInterface::strikes()`. É um generator infinito: o command `strikes:capture` percorre o generator e publica cada raio na fila.

### Conexão e troca de host

```mermaid
stateDiagram-v2
    [*] --> Conectando
    Conectando --> Inscrito: conectou e enviou {"a":111}
    Conectando --> Trocando: connect failed / subscribe failed
    Inscrito --> Inscrito: frame recebido
    Inscrito --> Trocando: sem frame por 30 s
    Inscrito --> Trocando: sem raio por 60 s
    Inscrito --> Trocando: ping falhou / recv falhou / close
    Trocando --> Conectando: próximo host, após 1 s
```

- Conecta em um host por vez, em rodízio pela lista `BLITZORTUNG_HOSTS` (padrão: `ws1`, `ws2`, `ws8`).
- Usa `ClientFactory::create($host, false)`. O `false` desliga o fechamento automático ao fim da corrotina, porque a conexão vive por todo o generator. O client é fechado à mão no fim de cada sessão.
- O motivo de cada troca vai para o log como `warning`, com o host seguinte.

### Parâmetros

Ficam em `config/autoload/blitzortung.php`:

| Chave | Valor | Uso |
|---|---|---|
| `hosts` | `BLITZORTUNG_HOSTS` | Lista de hosts, separados por vírgula |
| `ping_interval` | 10 s | Intervalo entre pings do cliente |
| `pong_timeout` | 30 s | Sem nenhum frame nesse tempo, troca de host |
| `silence_timeout` | 60 s | Sem nenhum raio válido nesse tempo, troca de host |
| `dedup_window` | 600 s | Tempo que uma chave fica na memória de deduplicação |
| `reconnect_delay` | 1 s | Espera antes de conectar no próximo host |

O `recv` espera no máximo 1 s por vez, para que os timeouts sejam conferidos mesmo sem tráfego. Um `recv` que devolve `false` em menos de meio segundo é tratado como erro de socket, e não como timeout: a sessão termina e o host é trocado.

### De mensagem a raio

1. `LzwDecoder::decode()` descomprime o frame, seguindo as regras do formato acima.
2. O JSON é validado. Mensagens sem `time` inteiro, sem `lat` ou `lon` numéricos, ou com algum item de `sig` sem `sta` e `time` inteiros e `lat` e `lon` numéricos são descartadas com `warning`.
3. A chave `time|lat|lon` é conferida na memória de deduplicação. Se já foi vista nos últimos 600 s, a mensagem é ignorada.
4. `StrikeFactory::create()` monta o `Strike` e gera o `id` (UUIDv7). Coordenadas fora da faixa válida são descartadas com `warning`.

Mapeamento dos campos:

| Feed | Domínio | Conversão |
|---|---|---|
| `lat` + `latc` | `Strike::coordinates->latitude` | soma, como decimal |
| `lon` + `lonc` | `Strike::coordinates->longitude` | soma, como decimal |
| `time` | `Strike::occurredAt` | nanossegundos para `DateTimeImmutable` em UTC, com microssegundos. O Cassandra guarda milissegundos. |
| `sig[].sta` | `Detection::stationId` | inteiro |
| `sig[].lat`, `sig[].lon` | `Detection::coordinates` | decimal |
| `sig[].time` | `Detection::timeOffsetInNanoseconds` | inteiro, em ns |

Os campos `alt`, `pol`, `mds`, `mcg`, `status`, `region` e `delay` do raio, e `alt` e `status` da estação, não são guardados.

### Limites conhecidos

- **O `id` usa o `occurred_at` como horário do UUIDv7, e o resto é aleatório, não derivado de `time|lat|lon`.** A deduplicação existe só na memória do processo. Quando o `capture` reinicia, o feed reenvia o histórico recente, e esses raios ganham `id` novos e viram linhas repetidas no Cassandra. Uma chave determinística resolveria isso; a mudança está pendente ([ADR 0022](adr/0022-fila-de-raios-com-redis-streams.md)).
- **O horário do `id` é o do raio, com milissegundos, nos raios gravados a partir da mudança.** Nos anteriores, é o da captura, alguns segundos depois. Para buscar por data, use `occurred_at`.
- **Uma instância só.** Duas capturas em paralelo gravariam cada raio duas vezes, com `id` diferentes.
