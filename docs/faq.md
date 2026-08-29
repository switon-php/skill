# Skill FAQ {#skill-faq}

## Getting Started {#getting-started}

### Why is my skill missing? {#where}

Run `bash bin/console skill:list` in the application. Check that the scan root contains `<directory>/SKILL.md` directly and the file starts with YAML frontmatter. The scanner skips files it cannot parse so other skills can still load.

### Why did the directory name become the ID? {#id}

Only a nonblank string in `id` overrides the directory name. Quote numeric IDs in YAML. A skill from another ecosystem may declare only `name`.

### Why does a worker still see yesterday's instructions? {#reload}

Boot and `skill:list` call `reload()` in their own processes. A separate CLI invocation cannot refresh a running worker. Call `reload()` on that worker's catalog. It reuses files with unchanged modification times and keeps entries for removed or renamed IDs. Rebuild the catalog to remove stale entries.

Use `set()` for runtime skills with distinct IDs and `load($dir)` to parse a directory without registering it.

## Lookup {#lookup}

### What happens when the ID is unknown? {#unknown}

| Caller | Outcome |
| --- | --- |
| `has()` | Returns `false` |
| `get()` or explicit profile selection | Raises `Switon\Skill\Exception` |
| `block()` or a recognized Markdown link | Supplies an `Unknown skill id` message |
| `skill_load` through Tooling | Returns an error result |

### Why did the model see a skill I left out of the profile? {#link}

The profile controls advertised descriptions. `skill_list` searches the full catalog, `skill_load` looks up an ID directly, and the inbound extension handles user links independently. See [profile selection](README.md#profile).

## List {#list}

### How do I find a local skill by keyword? {#list-keywords}

Use `bash bin/console skill:list --keyword=pdf,desk` or pass `{"keywords":["pdf","desk"]}` to `skill_list`. Either keyword can match. Only the CLI includes the directory and clips long descriptions.

### Does a public directory search install anything? {#site-search}

No. With `switon/search`, the package contributes `skills-sh`, `skillsmp` and `clawhub` site definitions for `site_search`. A search hit is a catalog page. Local discovery still requires a skill directory or a runtime registration.

## Run {#run}

### Why can a skill load but its helper cannot run? {#script}

Check that the Charter includes `skill_run`, the tool is enabled and the ID is allowed. For a runtime skill, set `Skill::$path` to the skill directory. Pass a filename such as `check.php` without `/` or `\`. The file belongs directly under `scripts/`. Provide an existing absolute workspace. PHP uses the current PHP binary, `.py` uses `python3`, `.sh` and `.bash` use Bash, and `.js` and `.mjs` use Node. Other files must be directly executable.

### Does the script restriction select a particular directory? {#limit}

`allowedSkills` checks IDs. If another directory replaces an allowed ID, the helper comes from the replacement. Use `skill:list` to check the selected path. [Configuration](README.md#configuration) shows how to restrict IDs or disable the tool.
