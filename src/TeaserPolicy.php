<?php

namespace LinkRobins\Teaser;

use Flarum\Discussion\Discussion;
use Flarum\User\Access\AbstractPolicy;
use Flarum\User\User;

/**
 * Blocks replies in a premium discussion for readers who cannot see it.
 *
 * Returning deny() here means the API refuses the post as well, not just the
 * UI: `canReply` on the discussion payload is read from this same gate, and
 * `POST /api/posts` checks `reply` on the target discussion before it writes
 * anything. Admins are unaffected because the policy says nothing about them
 * (null falls through to the admin bypass in the gate).
 */
class TeaserPolicy extends AbstractPolicy
{
    public function reply(User $actor, Discussion $discussion): ?string
    {
        if (! Teaser::restricted($actor, $discussion)) {
            return null;
        }

        return $this->deny();
    }
}
