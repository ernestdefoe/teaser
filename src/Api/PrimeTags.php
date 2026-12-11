<?php

namespace ErnestDefoe\Teaser\Api;

use ErnestDefoe\Teaser\Gate;
use Flarum\Api\Context;
use Flarum\Api\Endpoint\Index;

/**
 * A page of discussions or posts: their tags in one query, before
 * serialising, so every per-row check after that is free.
 */
abstract class PrimeTags
{
    public function __construct(private readonly Gate $gate)
    {
    }

    /** The attribute holding the discussion id. */
    abstract protected function key(): string;

    public function __invoke(Index $endpoint): Index
    {
        return $endpoint->beforeSerialization(function (Context $context, array $results): array {
            $models = $results['models'] ?? [];
            $this->gate->prime(is_iterable($models) ? $models : [], $this->key());

            return $results;
        });
    }
}
