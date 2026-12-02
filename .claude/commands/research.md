---
description: Stage 1 — run the researcher agent to find facts and trace code paths
argument-hint: <topic, feature, file, spec section, or question>
---

Run the `researcher` subagent (Stage 1 of the Research → Design → Plan → Implement workflow) to investigate the topic below and produce a research document.

Topic: $ARGUMENTS

Use the Agent tool with `subagent_type: researcher`. Brief the agent with:

- The topic above (verbatim).
- Authoritative sources for this project: `docs/pricedropalerts_spec.md` (product spec) and `CLAUDE.md` (codebase state and non-obvious rules).
- Existing artifacts under `.thoughts/research/`, `.thoughts/design/`, and `.thoughts/plan/` may be relevant — read them if applicable.
- The agent must return findings with exact `file_path:line_number` references for code and `§-section` references for spec passages. No suggestions, no opinions.
- The agent should write its final research document to `.thoughts/research/YYYY-MM-DD-<topic-slug>.md` using today's date, and report the path back.

If `$ARGUMENTS` is empty, stop and ask the user what to research instead of invoking the agent.
