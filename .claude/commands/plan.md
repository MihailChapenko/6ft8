---
description: Stage 3 — run the planner agent to produce a phased code plan from a design
argument-hint: <path to design document under .thoughts/design/>
---

Run the `planner` subagent (Stage 3 of the Research → Design → Plan → Implement workflow) to convert an approved design document into a phased implementation plan.

Design document: $ARGUMENTS

Use the Agent tool with `subagent_type: planner`. Brief the agent with:

- The design document path above. The agent must read it completely before planning.
- Authoritative sources: `docs/pricedropalerts_spec.md` (referenced by section, e.g. §11.2, §18.2) and `CLAUDE.md` (current codebase state and non-obvious rules).
- The agent must NOT make architecture decisions or write code — sequencing, dependencies, and acceptance criteria only.
- If the design has unresolved Open Questions, the agent must stop and list what needs resolving rather than plan around them.
- The agent must produce one file per phase (no monolithic plan) under `.thoughts/plan/YYYY-MM-DD-<topic-slug>/`, with a `README.md` index plus `phase-NN.md` files. Report the directory path back.

If `$ARGUMENTS` is empty or does not point to a file under `.thoughts/design/`, stop and ask the user for the design document path instead of invoking the agent.
