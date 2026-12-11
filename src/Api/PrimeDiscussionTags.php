<?php

namespace ErnestDefoe\Teaser\Api;

/** The discussions index: each row is a discussion. */
class PrimeDiscussionTags extends PrimeTags
{
    protected function key(): string
    {
        return 'id';
    }
}
