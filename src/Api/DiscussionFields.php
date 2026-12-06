<?php

namespace LinkRobins\Teaser\Api;

use Flarum\Discussion\Discussion;
use Flarum\Api\Context;
use Flarum\Api\Schema;
use LinkRobins\Teaser\Teaser;

/**
 * `lrTeaser` tells the forum UI that this discussion is premium for the
 * current reader, so it can close the post stream after the opening lines and
 * show the box. It is false for premium members, admins and bypass holders,
 * who see the discussion normally.
 */
class DiscussionFields
{
    public function __invoke(): array
    {
        return [
            Schema\Boolean::make('lrTeaser')
                ->get(fn (Discussion $discussion, Context $context) => Teaser::restricted($context->getActor(), $discussion)),
        ];
    }
}
