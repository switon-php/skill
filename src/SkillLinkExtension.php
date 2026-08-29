<?php

declare(strict_types=1);

namespace Switon\Skill;

use Switon\Ai\AbstractExtension;
use Switon\Ai\AgentInterface;
use Switon\Ai\Envelope;
use Switon\Ai\Message\UserMessage;
use Switon\Ai\Part\PinnedPart;
use Switon\Core\Attribute\AiEntry;
use Switon\Core\Attribute\Autowired;

use function preg_match_all;

/**
 * Expand Markdown skill links in the user's ask before Agency opens a turn.
 *
 * Scan the joined ask text only. Keep the links visible to the reader and append
 * one model-visible {@see PinnedPart} per skill ID in first-seen order. A missing
 * skill contributes the diagnostic from {@see SkillsInterface::block()}.
 */
#[AiEntry('skill-link', 'skill-injection')]
class SkillLinkExtension extends AbstractExtension
{
    /** The scheme this extension claims. */
    public const string SCHEME = 'skill';

    /** `[label](skill://id)` — group 1 is a catalog leaf or `desk.leaf`; a longer path never matches. */
    protected const string LINK_PATTERN = '/\[[^\]]*]\(skill:\/\/([a-z0-9](?:[a-z0-9-]*[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]*[a-z0-9])?)?)\)/';

    #[Autowired] protected SkillsInterface $skills;

    /** Existing pins on this message also count when the same envelope is delivered again. */
    public function inbound(AgentInterface $agent, Envelope $envelope): void
    {
        $letter = $envelope->letter;
        if (!$letter instanceof UserMessage) {
            return;
        }
        $ask = $letter->text();
        if ($ask === null || !preg_match_all(self::LINK_PATTERN, $ask, $matches)) {
            return;
        }

        $seen = [];
        foreach ($letter->parts as $part) {
            if ($part instanceof PinnedPart) {
                $seen[$part->id] = true;
            }
        }
        foreach ($matches[1] as $id) {
            $key = 'skill:' . $id;
            if (!isset($seen[$key])) {
                $letter->parts[] = new PinnedPart($key, $this->skills->block($id));
                $seen[$key] = true;
            }
        }
    }
}
