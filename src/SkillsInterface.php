<?php

declare(strict_types=1);

namespace Switon\Skill;

use Switon\Ai\PromptVariablesInterface;
use Switon\Core\Attribute\AiEntry;

/**
 * Discover local agent skills, prompt metadata, linked instructions and scripts.
 *
 * The profile selects descriptions for the prompt. It does not filter this catalog.
 *
 * Road-signs:
 * - catalog discovery and reload: Skills
 * - profile prompt metadata: PromptVariablesInterface
 * - user Markdown links: SkillLinkExtension
 * - catalog search and pinned instructions: SkillListTool / SkillLoadTool / PinnedPart
 * - helper scripts: SkillRunTool
 *
 * @see \Switon\Skill\Skills
 * @see \Switon\Ai\PromptVariablesInterface
 * @see \Switon\Skill\SkillLinkExtension
 * @see \Switon\Skill\Tool\SkillListTool
 * @see \Switon\Skill\Tool\SkillLoadTool
 * @see \Switon\Ai\Part\PinnedPart
 * @see \Switon\Skill\Tool\SkillRunTool
 */
#[AiEntry('skill', 'skills', 'skill-catalog', 'skill-discovery')]
interface SkillsInterface extends PromptVariablesInterface
{
    /**
     * Return the registered skill by exact ID.
     *
     * @throws Exception The ID is absent from the current catalog.
     */
    public function get(string $id): Skill;

    /** Check the current catalog without scanning the filesystem. */
    public function has(string $id): bool;

    /**
     * Compose the skill header, root directory and instructions for the model.
     * Unknown links receive a diagnostic block. Use get() when lookup must succeed.
     */
    public function block(string $id): string;

    /**
     * Parse one directory without registering it. Call set() to publish the returned skill.
     * Optional desk skills get their ID prefix from DesksInterface (switon/desk).
     * Missing files, absent frontmatter and unreadable metadata yield null. String IDs
     * are trimmed. Missing, blank or non-string IDs fall back to the directory name.
     */
    public function load(string $dir): ?Skill;

    /** Register a runtime skill. Use a distinct ID to avoid replacement on the next scan. */
    public function set(Skill $skill): void;

    /**
     * Merge immediate child directories from each configured path in order.
     * Later paths win even when their files are unchanged. Removed or renamed IDs
     * stay in the catalog until it is rebuilt or the same ID is replaced.
     */
    public function reload(): void;

    /** @return array<string, Skill> Registered skills keyed by ID, including their instructions. */
    public function all(): array;

    /**
     * Return catalog metadata in ID order. Any matching substring in the ID or description
     * selects the entry. Instructions are excluded from both the search and the result.
     *
     * @param list<string> $keywords Empty lists every skill.
     *
     * @return list<array{id: string, description: string}>
     */
    public function list(array $keywords = []): array;
}
