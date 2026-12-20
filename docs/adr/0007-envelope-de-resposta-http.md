# ADR 0007: Envelope de resposta HTTP

- **Status:** Aceita
- **Data:** 2026-12-20

## Contexto

O cliente precisa de um formato previsível para sucesso e erro.

## Decisão

Toda resposta JSON da API tem `data`, `error` e `meta`.

```json
{
  "data": { "id": "0197…" },
  "error": null,
  "meta": {}
}
```

```json
{
  "data": null,
  "error": {
    "code": "validation_failed",
    "message": "Os dados enviados são inválidos.",
    "details": { "latitude": ["O campo é obrigatório."] }
  },
  "meta": {}
}
```

- `code` é estável, em inglês e `snake_case`. O cliente decide por ele, nunca pela `message`.
- `details` é um objeto, vazio quando não houver o que detalhar. `meta` guarda dados como paginação.
- O status HTTP continua correto: um erro nunca volta com 200.
- Respostas 204 não têm corpo.
- `/health` fica fora do envelope, por ser consumido por infraestrutura.

| Situação | Status |
|---|---|
| Corpo malformado | 400 |
| Recurso inexistente | 404 |
| Conflito com o estado atual | 409 |
| Entrada inválida ou regra de negócio violada | 422 |
| Erro inesperado | 500, com mensagem genérica e detalhes só no log |

O domínio lança exceções sem conhecer HTTP. Os exception handlers da `Presentation` as traduzem para status e `code`.

## Alternativas

- **Problem Details (RFC 9457):** padrão aberto para erros, mas sucesso e erro teriam formatos diferentes.

## Consequências

- O cliente trata todas as respostas com o mesmo código.
- É uma convenção própria, que precisa ser documentada para quem consome a API.
