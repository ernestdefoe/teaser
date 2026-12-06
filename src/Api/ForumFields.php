<?php

namespace LinkRobins\Teaser\Api;

use Flarum\Api\Schema;
use LinkRobins\Teaser\Teaser;

/**
 * The upsell box travels on the forum payload, so opening a premium discussion
 * costs a guest no extra request and Google's rendered view is the same one a
 * guest gets.
 */
class ForumFields
{
    public function __invoke(): array
    {
        return [
            Schema\Arr::make('lrTeaser')
                ->get(fn () => Teaser::box()),
        ];
    }
}
