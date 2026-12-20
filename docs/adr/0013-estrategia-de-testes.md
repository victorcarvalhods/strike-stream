# ADR 0013: Estratégia de testes

- **Status:** Aceita
- **Data:** 2026-12-20

## Contexto

É preciso definir o que testar em cada nível para ter confiança sem uma suíte lenta.

## Decisão

| Tipo | Cobre | Dependências |
|---|---|---|
| `test/Cases/Unit` | `Domain` e `Application` | interfaces falsas, sem I/O |
| `test/Cases/Integration` | repositórios e endpoints | MySQL e Redis reais, do Docker |

- Nos testes unitários, preferir implementações falsas escritas à mão. Mockery fica para quando a interação é o que se quer testar.
- Testes de integração não simulam o banco e não dependem de dados deixados por outros testes.
- APIs externas são simuladas.
- Toda regra de negócio e toda correção de bug vêm com teste. Não há meta de cobertura, e testes redundantes ou sem valor não entram ([ADR 0019](0019-simplicidade.md)).

## Consequências

- Erros de SQL aparecem nos testes.
- A suíte de integração exige os containers no ar.

## Pendente

- Os testes usam hoje o mesmo banco do desenvolvimento. Separar um banco de testes antes do primeiro teste que grave dados.
