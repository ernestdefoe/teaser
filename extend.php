<?php

/*
 * Premium discussions, by tag: everyone outside the premium group (guests and
 * search engines included) sees them in lists, and inside sees only the
 * opening lines of the first post fading into a box. Nothing else leaves the
 * server for them. See src/Gate.php for who counts as premium.
 */

use Flarum\Api\Context;
use Flarum\Api\Endpoint;
use Flarum\Api\Resource\DiscussionResource;
use Flarum\Api\Resource\ForumResource;
use Flarum\Api\Resource\PostResource;
use Flarum\Discussion\Discussion;
use Flarum\Extend;
use Flarum\Post\Post;
use LinkRobins\Teaser\Access\DiscussionPolicy;
use LinkRobins\Teaser\Access\ScopePostVisibility;
use LinkRobins\Teaser\Api\DiscussionFields;
use LinkRobins\Teaser\Api\ForumFields;
use LinkRobins\Teaser\Formatter\TeaseContent;
use LinkRobins\Teaser\Gate;
use LinkRobins\Teaser\Http\RedactApi;
use LinkRobins\Teaser\Http\ScrubDocument;
use LinkRobins\Teaser\Integration\RealtimeProvider;
use LinkRobins\Teaser\Listener\TrackQueueJobs;
use LinkRobins\Teaser\Listener\WithholdNotifications;
use LinkRobins\Teaser\Provider;

// A page of discussions or posts: their tags in one query, before serialising.
$prime = fn (string $key) => fn (Endpoint\Index $endpoint) => $endpoint->beforeSerialization(
    function (Context $context, array $results) use ($key): array {
        $models = $results['models'] ?? [];
        resolve(Gate::class)->prime(is_iterable($models) ? $models : [], $key);

        return $results;
    }
);

return [
    (new Extend\Frontend('forum'))
        ->js(__DIR__.'/js/dist/forum.js')
        ->css(__DIR__.'/less/forum.less')
        // After SEO extensions have written the page head.
        ->content(ScrubDocument::class, -1000),

    (new Extend\Frontend('admin'))
        ->js(__DIR__.'/js/dist/admin.js')
        ->css(__DIR__.'/less/admin.less'),

    new Extend\Locales(__DIR__.'/locale'),

    (new Extend\ServiceProvider())->register(Provider::class),

    // Defaults live here, not in a migration, so a reset never leaves a blank box.
    (new Extend\Settings())
        ->default('lr-teaser.premium_tags', '[]')
        ->default('lr-teaser.premium_group', '')
        ->default('lr-teaser.lines', 3)
        ->default('lr-teaser.heading', 'This discussion is for premium members')
        ->default('lr-teaser.message', 'You are reading the opening lines. Premium members can read the whole discussion and join in.')
        ->default('lr-teaser.bullets', '')
        ->default('lr-teaser.guest_heading', '')
        ->default('lr-teaser.guest_message', '')
        ->default('lr-teaser.guest_button_text', 'Log in')
        ->default('lr-teaser.guest_button_url', '')
        ->default('lr-teaser.guest_button2_text', '')
        ->default('lr-teaser.guest_button2_url', '')
        ->default('lr-teaser.member_heading', '')
        ->default('lr-teaser.member_message', '')
        ->default('lr-teaser.member_button_text', 'Become a premium member')
        ->default('lr-teaser.member_button_url', '')
        ->default('lr-teaser.member_button2_text', '')
        ->default('lr-teaser.member_button2_url', ''),

    // Premium is a tag, so without flarum/tags there is nothing to gate.
    (new Extend\Conditional())->whenExtensionEnabled('flarum-tags', fn () => [
        (new Extend\ModelVisibility(Post::class))->scope(ScopePostVisibility::class),
        (new Extend\Formatter())->render(TeaseContent::class),
        (new Extend\Policy())->modelPolicy(Discussion::class, DiscussionPolicy::class),
        (new Extend\Middleware('api'))->add(RedactApi::class),
        (new Extend\Notification())->beforeSending(WithholdNotifications::class),
        (new Extend\Event())->subscribe(TrackQueueJobs::class),

        (new Extend\ApiResource(DiscussionResource::class))
            ->fields(DiscussionFields::class)
            ->endpoint('index', $prime('id')),
        (new Extend\ApiResource(PostResource::class))
            ->endpoint('index', $prime('discussion_id')),
        (new Extend\ApiResource(ForumResource::class))
            ->fields(ForumFields::class),
    ]),

    (new Extend\Conditional())->whenExtensionEnabled('flarum-realtime', fn () => [
        (new Extend\ServiceProvider())->register(RealtimeProvider::class),
    ]),
];
