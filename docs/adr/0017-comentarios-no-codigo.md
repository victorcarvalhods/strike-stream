# ADR 0017: Comentários no código

- **Status:** Aceita
- **Data:** 2026-12-20

## Contexto

Comentários envelhecem sem que nenhuma ferramenta avise. Agentes de IA os tratam como verdade e copiam o estilo ao redor, então um comentário desatualizado ou supérfluo piora o código gerado depois.

## Decisão

O código não tem comentários. A exceção é uma decisão extremamente importante que só funciona se estiver no próprio código.

Um comentário só entra se as três respostas forem "sim":

1. Sem ele, alguém provavelmente quebraria algo ao alterar esse trecho?
2. É impossível expressar isso com nome, tipo ou teste?
3. Ele continua verdadeiro se o código em volta mudar?

- Decisões que valem para mais de um lugar vão para uma ADR, não para comentários.
- PHPDoc também é comentário e não é usado, nem para tipos, como `@return array{database: bool}`. Os tipos são os nativos do PHP.
- Não deixar código comentado, `TODO`, separadores de seção nem cabeçalhos de arquivo.

## Consequências

- Nomes e tipos precisam ser claros por si.
- O formato interno de um array não fica declarado, e isso é aceito. Não é motivo para criar uma classe ([ADR 0019](0019-simplicidade.md)).
- O motivo das escolhas fica nas ADRs e nos commits.
