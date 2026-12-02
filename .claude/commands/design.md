---
description: Stage 2 — run the designer agent to translate research into a design document
argument-hint: <path to research document under .thoughts/research/>
---

Run the `designer` subagent (Stage 2 of the Research → Design → Plan → Implement workflow) to translate an approved research document into a technical design document.

Research document: $ARGUMENTS

Use the Agent tool with `subagent_type: designer`. Brief the agent with:

- The research document path above. The agent must read it completely before designing.
- Authoritative sources: `docs/pricedropalerts_spec.md` (referenced by section, e.g. §11.2, §18.2) and `CLAUDE.md` (current codebase state and non-obvious rules).
- The agent must NOT write implementation code. It decides WHAT and WHY, not HOW.
- When an architectural decision has multiple viable paths, the agent must stop and list the options explicitly rather than silently picking one.
- The agent should write the design to `.thoughts/design/YYYY-MM-DD-<topic-slug>.md` using today's date, and report the path back.

If `$ARGUMENTS` is empty or does not point to a file under `.thoughts/research/`, stop and ask the user for the research document path instead of invoking the agent — design without research is guesswork.
