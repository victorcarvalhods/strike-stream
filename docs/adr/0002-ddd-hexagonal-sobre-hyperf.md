# ADR 0002: DDD + Hexagonal sobre a estrutura do Hyperf

- **Status:** Aceita
- **Data:** 2026-12-20

## Contexto

A skill `arquitetura-ddd-hexagonal` define camadas para PHP em geral. Seguir a estrutura dela ao pé da letra (`src/`, `ServiceProvider`) contraria geradores, configuração e documentação do Hyperf.

## Decisão

Manter as camadas `Domain`, `Application`, `Infrastructure` e `Presentation` e suas regras de dependência, mas dentro das convenções do Hyperf (`app/`, `test/Cases`, `config/autoload/dependencies.php`). A estrutura completa está na skill [arquitetura-hyperf](../../.claude/skills/arquitetura-hyperf/SKILL.md), que substitui a original neste projeto.

- `Domain` e `Application` não usam nada do Hyperf: nem atributos, nem helpers, nem classes.
- Interfaces levam o sufixo `Interface`, ao contrário do que diz a skill.

## Alternativas

- **Estrutura da skill sem adaptação:** foi a primeira versão e exigia reconfigurar o que o framework já oferece.
- **Estrutura padrão do Hyperf** (`Controller`, `Model`, `Service`): mais simples, porém mistura regra de negócio e framework.

## Consequências

- As regras de negócio são testáveis sem subir o framework.
- Há mais arquivos por funcionalidade do que em um CRUD direto.
- Os limites entre camadas dependem de revisão: nenhuma ferramenta os verifica hoje.
