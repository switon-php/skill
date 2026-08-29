# Switon Skill Package

[![CI](https://img.shields.io/github/actions/workflow/status/switon-php/skill/ci.yml?branch=main&label=CI)](https://github.com/switon-php/skill/actions/workflows/ci.yml) [![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777BB4)](https://www.php.net/)

Teach an agent your release checklist without putting the whole checklist in every prompt. Switon Skill can advertise a short description, load the instructions when needed and keep them available when the conversation is shortened.

## Highlights

- **Choose a skill in the message.** A Markdown skill link attaches instructions while preserving the user's original words.
- **Let the model find a workflow.** Search local IDs and descriptions, then load just the relevant body.
- **Keep helpers with the instructions.** A skill directory can contain references and runnable scripts. The host controls script execution separately.

## Installation

```bash
composer require switon/skill
```

## Quick Start

Save this as `skills/release-check/SKILL.md` in a Switon application.

```markdown
---
id: release-check
description: Check whether a release note explains upgrade steps.
---
Identify breaking changes. For each one, quote the upgrade step or flag it as missing.
```

With the skill link extension enabled, send this message to the agent.

> Review these notes using `[our checklist](skill://release-check)`.

The model receives the checklist alongside the message. The reader still sees the original link. No separate `skill_load` call is needed.

## Documentation

- [Select skills for a profile and run helpers](docs/README.md)
- [Diagnose missing, stale or unexpected skills](docs/faq.md)
- [Why descriptions and instructions travel separately](docs/design.md)

## License

MIT.
