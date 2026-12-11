<?php

namespace ErnestDefoe\Teaser\Api;

/** The posts index: each row names its discussion. */
class PrimePostTags extends PrimeTags
{
    protected function key(): string
    {
        return 'discussion_id';
    }
}
