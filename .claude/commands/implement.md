---
description: Stage 4 — run the developer agent to implement a single approved phase
argument-hint: <path to phase file under .thoughts/plan/.../phase-NN.md>
---

Run the `developer` subagent (Stage 4 of the Research → Design → Plan → Implement workflow) to implement a single approved phase from the code plan.

Phase file: $ARGUMENTS

Use the Agent tool with `subagent_type: developer`. Brief the agent with:

- The phase file path above. The agent must read it completely and extract: goal, files to change, implementation notes, acceptance criteria, tests required, rollback plan.
- Authoritative sources: `CLAUDE.md` (codebase state and non-obvious rules) and `docs/pricedropalerts_spec.md` (referenced by section). The agent must also read the design document the plan references under `.thoughts/design/`.
- The agent must change ONLY the files listed in the phase. No silent scope expansion. If something is ambiguous or contradicts the spec/codebase, the agent must stop and ask rather than guess.
- The agent must read every file before editing it — never edit from memory.
- The agent must NOT echo `.env*` contents or any secret in tool output or the final report.
- The agent must validate its work against the phase's acceptance criteria and report what was changed, what was validated, and any flagged adjacent issues that were NOT addressed.

If `$ARGUMENTS` is empty or does not point to a phase file under `.thoughts/plan/`, stop and ask the user for the phase file path instead of invoking the agent.
