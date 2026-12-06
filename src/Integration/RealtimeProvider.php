<?php

namespace LinkRobins\Teaser\Integration;

use Flarum\Foundation\AbstractServiceProvider;
use Flarum\Realtime\Push\Payload\Generator;
use LinkRobins\Teaser\Gate;

/** Registered only while flarum/realtime is enabled (Extend\Conditional in extend.php). */
class RealtimeProvider extends AbstractServiceProvider
{
    public function register(): void
    {
        $this->container->extend(Generator::class, fn (Generator $generator, $container) => new RealtimePublicPayload($generator, $container->make(Gate::class)));
    }
}
