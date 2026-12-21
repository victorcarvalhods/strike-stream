# ADR 0009: Validação de entrada

- **Status:** Aceita
- **Data:** 2026-12-20

## Contexto

Validar em vários lugares duplica regras; validar em um só deixa o domínio desprotegido ou a API com erros ruins.

## Decisão

Separar formato de regra de negócio.

| Onde | O que verifica | Exemplo |
|---|---|---|
| `FormRequest`, em `Presentation/Http/Request` | presença, tipo e formato | `latitude` é obrigatória e numérica |
| Value objects e aggregates | regras que valem sempre | latitude entre -90 e 90 |

- Casos de uso não repetem validação de formato.
- O `FormRequest` não consulta o banco. Unicidade e existência são verificadas no caso de uso e garantidas no banco com `IF NOT EXISTS`, quando necessário.
- As duas falhas resultam em 422, no formato da [ADR 0006](0006-envelope-de-resposta-http.md).

## Consequências

- O domínio é válido também quando chamado por commands.
- O cliente recebe todos os erros de formato de uma vez, mas os de domínio um por vez.

## Pendente

- As mensagens de erro de validação saem como chaves de tradução (`validation.numeric`). Publicar as traduções do `hyperf/validation` em `storage/languages` ou definir as mensagens na `Request`.
