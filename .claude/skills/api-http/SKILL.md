---
name: api-http
description: Endpoints HTTP do strike-stream em Hyperf, com rotas em config/routes.php sob /v1, validação, resources, envelope data/error/meta e tratamento de erros. Use ao criar ou alterar rotas, controllers, requests, resources, middlewares ou exception handlers.
---

# API HTTP do strike-stream

Motivos nas ADRs 0007 (envelope), 0009 (rotas e versões) e 0010 (validação).

## Fluxo

```text
Request → Controller → UseCase → Resource → envelope
exceção → Exception Handler → envelope de erro
```

## Rotas

Somente em `config/routes.php`, agrupadas pela versão:

```php
Router::addGroup('/v1', static function (): void {
    Router::get('/strikes/{id}', [StrikeController::class, 'show']);
});
```

- Recursos em inglês, no plural e em `kebab-case`.
- `/health` fica sem versão e sem envelope.
- Nova versão só em mudança incompatível. Ela ganha controllers e resources próprios e usa os mesmos casos de uso.

## Controller

- Lê a entrada, chama **um** caso de uso e monta a resposta com o `Resource`.
- Não contém regra de negócio, não acessa repositórios e não captura exceções para montar erros.
- Recebe dependências pelo construtor. Dados da requisição ficam em parâmetros e variáveis locais, nunca em propriedades.

## Validação

- `FormRequest`, em `Presentation/Http/Request`, verifica presença, tipo e formato. Não consulta o banco.
- O domínio verifica as regras de negócio. Não repita uma na outra.
- Usa `hyperf/validation`, já instalado. Erros de validação viram 422 pelo `ValidationExceptionHandler`.

## Resource

Converte objetos do domínio ou arrays no formato da API. Datas saem em ISO 8601 UTC com milissegundos (`2026-12-20T17:13:51.222Z`), e ids, no formato textual. Se a API precisar de outro formato, mude o `Resource`, não o domínio.

## Envelope

```json
{ "data": { "id": "0197…" }, "error": null, "meta": {} }
```

```json
{
  "data": null,
  "error": { "code": "strike_not_found", "message": "Raio não encontrado.", "details": {} },
  "meta": {}
}
```

- `code` é estável, em inglês e `snake_case`.
- `details` e `meta` são sempre objetos. Vazios, precisam de `new stdClass()`, pois `[]` vira lista no JSON.
- O envelope é montado em `Presentation/Http/Response`: `SuccessResponse::make($status, $data)` e `ErrorResponse::make($status, $code, $message, $details)`.
- Resposta 204 não tem corpo.

## Erros

| Situação | Status |
|---|---|
| Corpo malformado | 400 |
| Recurso inexistente | 404 |
| Conflito com o estado atual | 409 |
| Entrada inválida ou regra de negócio violada | 422 |
| Erro inesperado | 500, com mensagem genérica e detalhes só no log |

- O domínio lança exceções sem status. Os handlers em `Presentation/Http/Exception/Handler` as traduzem para status e `code`.
- Registre os handlers em `config/autoload/exceptions.php`. A ordem importa: específicos primeiro, `AppExceptionHandler` por último.
- Um handler específico chama `$this->stopPropagation()` antes de devolver a resposta. O Hyperf chama todos os handlers válidos em ordem, e sem isso o `AppExceptionHandler` sobrescreve a resposta com 500.

## Testes

Teste controllers, resources e handlers primeiro em `test/Cases/Unit/Presentation`, instanciando as classes. Eles contam para os 80% de cobertura (ADR 0023).

Em `test/Cases/Integration`, com `Hyperf\Testing\TestCase`, teste só a rota e o que depende do framework:

```php
$this->get('/v1/strikes/' . $id)->assertOk()->assertJsonPath('data.id', $id);
```

Um caso de sucesso por endpoint costuma bastar. Os erros já cobertos nos testes unitários não se repetem aqui.
