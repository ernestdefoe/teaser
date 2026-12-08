<?php

namespace ErnestDefoe\Teaser\Integration;

use Flarum\Foundation\AbstractServiceProvider;
use Flarum\Realtime\Push\Payload\Generator;
use ErnestDefoe\Teaser\Gate;

/** Registered only while flarum/realtime is enabled (Extend\Conditional in extend.php). */
class RealtimeProvider extends AbstractServiceProvider
{
    public function register(): void
    {
        $this->container->extend(Generator::class, fn (Generator $generator) => new RealtimePublicPayload($generator, $this->container->make(Gate::class)));
    }
}
