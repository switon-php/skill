# Skill Package {#skill-package}

`switon/skill` turns a directory containing `SKILL.md` into a reusable workflow. An application can look it up directly. An agent can see its description, load its instructions or invoke a helper script when the host offers the corresponding tool.

**Key features:**

- Discover project, personal and package skills through one catalog.
- Advertise selected descriptions and load full instructions on demand.
- Attach instructions to a user's message without rewriting the question.

## Installation {#installation}

Requires PHP 8.3+ and `ext-mbstring`.

```bash
composer require switon/skill
```

## Quick Start {#quick-start}

Create `skills/release-check/SKILL.md` under the application root.

```markdown
---
id: release-check
description: Check whether a release note explains upgrade steps.
---
Identify breaking changes. For each one, quote the upgrade step or flag it as missing.
```

After boot, use the injected `Switon\Skill\SkillsInterface` as `$skills`.

```php
$skill = $skills->get('release-check');
echo $skill->description;
```

This prints `Check whether a release note explains upgrade steps.` To see which directory supplied the skill, run this from the application root.

```bash
bash bin/console skill:list --keyword=release-check
```

In a Switon Agency profile, include the following frontmatter fields to use the built-in `skills` segment and advertise the checklist.

```yaml
segments:
  - skills
skills:
  - release-check
```

The segment renders the ID and description. The model can request the body with `skill_load`. A user who already knows the workflow can link it directly with `[checklist](skill://release-check)`.

## Core Concepts {#core-concepts}

### Catalog entry {#row}

Each scan looks one directory deep for `*/SKILL.md`. The default search order is `@switon/skill/resources/skills`, `@root/skills`, then `~/.*/skills`. The first includes `create-skill`. The last matches directories such as `~/.codex/skills` and `~/.switon/skills`. A later match replaces the whole entry for the same ID.

The scanner trims whitespace around a string `id`. A missing, blank or non-string `id` falls back to the directory name. A `name` field does not override it. A file without readable YAML frontmatter is skipped. Put the task and trigger in `description` so the agent can find the skill before reading its body.

### Profile selection {#profile}

For a profile named `billing.review`, assume the catalog contains `billing.audit`, `billing.tax` and `release-check`.

| Profile field | IDs available in the `skills` prompt variable |
| --- | --- |
| Omitted or `null` | `billing.audit`, `billing.tax` |
| `skills: []` | None |
| `skills: [release-check, billing.tax]` | `release-check`, `billing.tax`, `billing.audit` |

Explicit IDs come first in declaration order. A dotted profile adds IDs sharing the first segment and a dot, in sorted order, without duplicates. An unknown explicit ID raises an exception. A plain profile has no automatic prefix.

### Catalog search {#list}

`skill_list` searches the entire local catalog, even when the profile advertises only a few skills. Any keyword can match the ID or description. Omit `keywords` to list everything.

```json
{"keywords":["release","upgrade"]}
```

### Instructions {#block}

`skill_load` takes an `id` and returns the composed instructions in a `PinnedPart` keyed by `skill:<id>`. The ordinary result content is empty. Resolve references in the instructions relative to the directory labeled `Skill root:`.

### User links {#link}

The inbound extension scans the user's ask for Markdown links such as `[audit](skill://billing.audit)`. Bare URLs are ignored. Each segment uses lowercase letters, digits and interior hyphens. One optional dot separates the desk and skill names.

The extension keeps all original links and attaches each ID once per message, in first-seen order. A link can load instructions even when `skill_load` is absent from the Charter.

### Script execution {#run}

If `release-check/scripts/check.php` exists, the arguments for `skill_run` are as follows.

```json
{"id":"release-check","script":"check.php","argv":["notes.md"]}
```

Pass a filename without a directory. The process runs in the agent's workspace, so `notes.md` is relative to that workspace. A PHP helper can use `__DIR__` to find files bundled beside it. Inspect `exit`, `stdout` and `stderr` in the result.

## Configuration {#configuration}

In `switon.yml`, a list of extra paths appends to the defaults. To restrict script execution to the example skill, use the following settings.

```yaml
Switon\Skill\SkillsInterface:
  paths:
    - '@app/skills'

Switon\Skill\Tool\SkillRunTool:
  allowedSkills:
    - release-check
```

`enabled` defaults to `true`. An empty `allowedSkills` permits all catalog IDs. Set `enabled: false` to hide the script tool and reject direct calls. This leaves search, links and loading available.

### Option Discovery {#option-discovery}

```bash
bash bin/console config:options 'Switon\Skill\SkillsInterface'
bash bin/console config:options 'Switon\Skill\Tool\SkillRunTool'
```

## Next {#next}

- [Resolve missing IDs and refresh the catalog](faq.md#reload)
- [Understand progressive loading and pinned instructions](design.md#core-choice)
