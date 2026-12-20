# ADR 0023: Prioridade de testes unitários e cobertura mínima

- **Status:** Aceita
- **Data:** 2026-12-20

Substitui a [ADR 0013](0013-estrategia-de-testes.md).

## Contexto

A ADR 0013 não definia prioridade entre os tipos de teste nem meta de cobertura. Testes unitários são rápidos e não dependem de infraestrutura, e um limite verificado automaticamente impede que código sem teste entre aos poucos.

## Decisão

### Prioridade

Um comportamento é testado em `test/Cases/Unit`, sempre que possível. Um teste de integração só existe para o que o unitário não consegue provar.

| Tipo | Cobre | Dependências |
|---|---|---|
| `test/Cases/Unit` | regras, casos de uso, decisões e conversões de todas as camadas | sem I/O e sem iniciar o Hyperf |
| `test/Cases/Integration` | consultas no banco, migrations, rotas e registros em `config/` | Cassandra e Redis reais, do Docker |

- Um comportamento já coberto por teste unitário não é repetido na integração.
- Preferir implementações falsas escritas à mão para as interfaces do projeto. Usar Mockery para classes do Hyperf, como `LoggerFactory`, e para classes do projeto que não podem ser simuladas à mão, como `CassandraConnection`.
- Um teste unitário de repositório verifica a conversão dos dados e o tratamento de falhas. Se a consulta está correta, só a integração prova.
- Testes de integração não simulam o banco e não dependem de dados deixados por outros testes.
- APIs externas são simuladas.
- Toda regra de negócio e toda correção de bug vêm com teste.

### Cobertura

Os testes unitários cobrem no mínimo **80% das linhas de todo o `app/`**. Testes de integração não contam.

- O limite fica em `test/check-coverage.php`, e `composer test:unit` falha abaixo dele.
- Cobertura é o mínimo exigido, não o objetivo. A [ADR 0019](0019-simplicidade.md) continua valendo: não escrever testes sem valor para atingir o número.
- Se faltar cobertura, testar um comportamento ainda desprotegido ou remover código sem uso.
- Não reduzir o limite, excluir arquivos da medição nem usar `@codeCoverageIgnore` sem autorização do usuário.

### Automação

O workflow `.github/workflows/ci.yml` roda em pull requests e na `main`, com os mesmos comandos e a mesma imagem do desenvolvimento:

- um job sem banco, com estilo, PHPStan e testes unitários com cobertura;
- um job com Cassandra e Redis, com os testes de integração.

## Alternativas

- **Medir só `Domain` e `Application`:** exigiria menos simulação do framework, mas deixaria as outras camadas sem exigência.
- **Contar também a integração:** atingiria o número com menos testes, mas tornaria a verificação lenta e dependente do banco.

## Consequências

- O retorno dos testes é rápido, e a verificação da cobertura não precisa de banco.
- `Infrastructure` precisa de mais simulações, que podem passar mesmo com uma consulta errada. Por isso, toda consulta nova tem também um teste de integração.
- Com pouco código, poucas linhas mudam bastante a porcentagem.

## Pendente

- O CI só roda depois que o repositório tiver um remoto no GitHub. Para impedir o merge com falha, é preciso exigir os dois jobs na proteção da `main`.
