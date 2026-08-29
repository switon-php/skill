<?php

declare(strict_types=1);

namespace Switon\Skill;

use Switon\Ai\AgentInterface;
use Switon\Ai\Profile;
use Switon\Core\Attribute\Autowired;
use Switon\Core\FilesystemInterface;
use Switon\Yaml\FrontmatterReaderInterface;
use Throwable;

use function array_values;
use function basename;
use function dirname;
use function explode;
use function is_string;
use function ksort;
use function rtrim;
use function str_contains;
use function str_starts_with;
use function stripos;
use function trim;

use const SORT_STRING;

/**
 * Loads {@see Skill} dirs from flat `$paths`.
 *
 * Guidance: Id is frontmatter `id`, or the directory basename when `id` is absent, blank, or not a string.
 * Desk packages publish their own rows through {@see set()}, not through this scan.
 * Later paths override the same id. {@see reload()} merges; it does not drop rows missing from disk.
 * {@see variables()} advertises {@see Profile::$skills} for the agent's profile.
 */
class Skills implements SkillsInterface
{
    #[Autowired] protected FilesystemInterface $filesystem;
    #[Autowired] protected FrontmatterReaderInterface $frontmatterReader;

    /**
     * Directories that contain skill subdirectories (alias or path; later overrides same id).
     *
     * @var list<string>
     */
    #[Autowired] protected array $paths = [
        '@switon/skill/resources/skills',
        '@root/skills',
        // Agent user catalogs: ~/.cursor/skills, ~/.codex/skills, ~/.switon/skills, …
        // (not ~/.cursor/skills-cursor). Glob: $path/*/SKILL.md.
        '~/.*/skills',
    ];

    /** @var array<string, Skill> */
    protected array $skills = [];

    /** @var array<string, Skill> skill directory → last disk row (for mtime skip) */
    protected array $byPath = [];

    public function get(string $id): Skill
    {
        if (!isset($this->skills[$id])) {
            Exception::raise('Agent skill "{id}" not found.', ['id' => $id]);
        }

        return $this->skills[$id];
    }

    public function set(Skill $skill): void
    {
        $this->skills[$skill->id] = $skill;
    }

    public function load(string $dir): ?Skill
    {
        $dir = rtrim($dir, '/');
        $file = $dir . '/SKILL.md';
        try {
            $doc = $this->frontmatterReader->read($file);
        } catch (Throwable) {
            // Foreign SKILL.md frontmatter may use YAML this reader rejects — skip the row.
            return null;
        }
        if ($doc === null) {
            return null;
        }

        /** @var array<string, mixed> $meta */
        $meta = $doc->meta;

        $id = is_string($meta['id'] ?? null) ? trim($meta['id']) : '';
        if ($id === '') {
            $id = basename($dir);
        }

        $description = $meta['description'] ?? null;

        return Skill::of([
            'id' => $id,
            'description' => is_string($description) ? $description : '',
            'instructions' => $doc->body,
            'path' => $dir,
            'mtime' => $this->filesystem->mtime($file) ?? 0,
        ]);
    }

    public function reload(): void
    {
        foreach ($this->paths as $path) {
            foreach ($this->filesystem->glob($path . '/*/SKILL.md') as $file) {
                $dir = rtrim(dirname($file), '/');
                $mtime = $this->filesystem->mtime($file) ?? 0;
                $prev = $this->byPath[$dir] ?? null;
                if ($prev !== null && $prev->mtime === $mtime) {
                    $this->skills[$prev->id] = $prev;

                    continue;
                }
                $skill = $this->load($dir);
                if ($skill === null) {
                    continue;
                }
                $this->byPath[$dir] = $skill;
                $this->skills[$skill->id] = $skill;
            }
        }
    }

    public function has(string $id): bool
    {
        return isset($this->skills[$id]);
    }

    public function block(string $id): string
    {
        if (!$this->has($id)) {
            return '[skill:' . $id . "]\n\nUnknown skill id: " . $id;
        }

        $skill = $this->get($id);

        return '[skill:' . $id . "]\n\nSkill root: " . $skill->path . "\n\n" . $skill->instructions;
    }

    public function all(): array
    {
        return $this->skills;
    }

    public function list(array $keywords = []): array
    {
        $skills = $this->skills;
        ksort($skills, SORT_STRING);

        $rows = [];
        foreach ($skills as $skill) {
            if ($keywords !== [] && !$this->matches($skill, $keywords)) {
                continue;
            }
            $rows[] = [
                'id' => $skill->id,
                'description' => $skill->description,
            ];
        }

        return $rows;
    }

    /**
     * @param list<string> $keywords
     */
    protected function matches(Skill $skill, array $keywords): bool
    {
        foreach ($keywords as $keyword) {
            if (stripos($skill->id, $keyword) !== false || stripos($skill->description, $keyword) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Advertise explicit IDs in profile order, then matching desk skills in sorted order.
     * An explicit empty list suppresses automatic discovery for a dotted profile.
     *
     * @return array{skills: list<array{id: string, description: string}>}
     *
     * @throws Exception An explicit profile entry is not a string or names an unknown skill.
     */
    public function variables(AgentInterface $agent): array
    {
        $profile = $agent->profile();
        $listed = [];
        foreach ($profile->skills ?? [] as $skillId) {
            if (!is_string($skillId)) {
                Exception::raise('Profile "{id}" has a non-string skill id.', ['id' => $profile->id]);
            }
            $skillId = trim($skillId);
            if ($skillId === '') {
                continue;
            }
            if (!$this->has($skillId)) {
                Exception::raise('Profile "{id}" references unknown skill "{skill}".', [
                    'id' => $profile->id,
                    'skill' => $skillId,
                ]);
            }
            $listed[$skillId] = ['id' => $skillId, 'description' => $this->get($skillId)->description];
        }

        if ($profile->skills !== [] && str_contains($profile->id, '.')) {
            $prefix = explode('.', $profile->id, 2)[0] . '.';
            if ($prefix !== '.') {
                foreach ($this->list() as $entry) {
                    if (str_starts_with($entry['id'], $prefix)) {
                        $listed[$entry['id']] ??= $entry;
                    }
                }
            }
        }

        return ['skills' => array_values($listed)];
    }
}
