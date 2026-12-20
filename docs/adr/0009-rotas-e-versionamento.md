# ADR 0009: Rotas e versionamento da API

- **Status:** Aceita
- **Data:** 2026-12-20

## Contexto

O Hyperf aceita rotas em arquivo ou por atributos, e a API precisa evoluir sem quebrar clientes.

## Decisão

Declarar as rotas em `config/routes.php`, agrupadas pelo prefixo da versão.

```php
Router::addGroup('/v1', static function (): void {
    Router::get('/strikes/{id}', [StrikeController::class, 'show']);
});
```

- Recursos no plural, em inglês e `kebab-case`.
- Cria-se uma nova versão somente em mudança incompatível: remover ou renomear campo, mudar tipo ou significado. Acrescentar campo não é incompatível.
- `/health` não tem versão.
- Apenas a `Presentation` conhece versões. Uma `v2` ganha controllers e resources próprios e usa os mesmos casos de uso.

## Alternativas

- **Atributos no controller:** deixam a rota perto do código, mas espalham a lista de rotas.
- **Versão no header `Accept`:** mantém as URLs, mas dificulta testes e depuração.

## Consequências

- Todas as rotas são vistas em um arquivo.
- Criar um endpoint exige editar dois lugares.
