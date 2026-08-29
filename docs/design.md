# Design Rationale {#design-rationale}

## Core Problem {#core-problem}

A release checklist may be useful once in a long conversation. Including every checklist in every prompt spends tokens before the agent knows which task it will perform. Loading a checklist as ordinary tool output creates a different problem. A later history fold can remove the instructions halfway through the task.

## Primary Goal {#primary-goal}

Keep the cost of discovering a workflow small and let chosen instructions survive context reduction.

## Core Choice {#core-choice}

### What should the model see first?

A profile can advertise a short list of IDs and descriptions. A user who knows the exact skill can link it directly. An agent that needs to explore can search the local catalog. All three routes use the same ID, so an application can replace a workflow without rewriting every profile.

### Why attach a separate part?

A user link and `skill_load` both produce a pin keyed by skill ID. The reader sees the original question. The model also sees the instructions. During a Switon Thread fold, the newest body for each ID survives even when the original tool exchange leaves the working conversation.

This has a cost. Pinned text still occupies space. Keep the decision rules in `SKILL.md` and put large examples in `references/` so the agent can read them only when needed.

### Why separate script execution?

Reading a workflow, selecting tools for a Charter and running a helper are different decisions. A host can offer instructions while disabling `skill_run`. A runtime skill can also supply instructions without a directory. Only a skill with its own directory can provide a helper script. Loading a skill never adds tools to the current Charter.

## Trade-Off {#trade-off}

The catalog can accept both scanned files and entries published by another component. Rescanning merges entries so a runtime-only skill survives. The same rule keeps deleted files visible in a long-running worker until the catalog is rebuilt.

## See also {#see-also}

- [Configure a profile](README.md#profile)
- [Diagnose unexpected catalog entries](faq.md#reload)
