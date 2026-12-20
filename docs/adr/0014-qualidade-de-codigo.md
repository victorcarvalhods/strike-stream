# ADR 0014: Qualidade de código

- **Status:** Aceita
- **Data:** 2026-12-20

## Contexto

Estilo e erros básicos devem ser verificados por ferramenta, e não em revisão.

## Decisão

Antes de integrar uma mudança, estes comandos precisam passar:

```bash
docker compose exec app composer cs-fix
docker compose exec app composer analyse
docker compose exec app composer test
```

- O PHPStan roda no **nível 0**, sobre `app/` e `config/`.
- O estilo é o do `.php-cs-fixer.php`. Não se discute formatação em revisão.
- Todo arquivo PHP usa `declare(strict_types=1)`.
- Classes são `final` por padrão, e propriedades, `readonly` quando não mudam.
- Código em inglês; documentação em português. Comentários seguem a [ADR 0017](0017-comentarios-no-codigo.md).

## Alternativas

- **PHPStan nos níveis 6, 8 ou max:** pegariam tipos incorretos e nulos não tratados, ao custo de mais anotações.

## Consequências

- O nível 0 pega classes, funções e métodos inexistentes, mas não argumentos de tipo errado nem acesso a nulo. Esses casos dependem de testes e revisão.
- Subir o nível depois fica mais caro conforme o código cresce.
