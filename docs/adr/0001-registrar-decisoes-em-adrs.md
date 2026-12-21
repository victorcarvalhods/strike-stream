# ADR 0001: Registrar decisões em ADRs

- **Status:** Aceita
- **Data:** 2026-12-21

## Contexto

Decisões tomadas em conversa se perdem, e quem chega depois não sabe se um padrão é intencional. Registrar toda mudança como ADR tem o efeito oposto: as decisões que importam se perdem entre detalhes, e as substituídas continuam no projeto como se valessem.

## Decisão

### O que é ADR

Uma decisão só vira ADR quando as três respostas forem "sim":

1. Havia outra opção viável, que foi rejeitada?
2. Reverter exige migrar dados ou mexer em várias partes do projeto?
3. Quem fizer outra funcionalidade precisa seguir a decisão?

Nos demais casos, a informação vai para outro lugar:

| O que é | Onde fica |
|---|---|
| Regra que se segue no dia a dia | `CLAUDE.md` ou skill em `.claude/skills` |
| Como o sistema funciona, fluxos e limites | `docs/` |
| Biblioteca, versão e configuração | `docs/tecnologias.md` |
| Motivo de uma escolha local | descrição do pull request |

### Como escrever

- O nome é `NNNN-titulo-curto.md`, em português, a partir do [modelo](template.md). Um número usado não é reaproveitado.
- A ADR registra a decisão e o porquê. Assinaturas de métodos, versões e valores de configuração ficam fora dela.
- O status é `Proposta` ou `Aceita`.

### Como mudar

- Há uma ADR por assunto. Quando a decisão muda, o mesmo arquivo é reescrito.
- Uma ADR que deixa de valer é removida. O histórico fica no git.
- O agente não cria, não muda a decisão nem remove uma ADR sem aprovação do usuário. Ao propor, diz como a decisão atende aos três critérios.
- O [CLAUDE.md](../../CLAUDE.md) e as skills resumem as ADRs. Eles são atualizados na mesma mudança.

## Alternativas

- **ADR imutável, substituída por outra:** mantém o histórico à vista, mas obriga a seguir uma cadeia para saber o que vale.

## Consequências

- Quem lê `docs/adr` vê só o que vale hoje.
- Para saber como se chegou a uma decisão, é preciso consultar o git.
