<?php

use Flarum\Api\Resource\DiscussionResource;
use Flarum\Api\Resource\ForumResource;
use Flarum\Api\Resource\PostResource;
use Flarum\Extend;
use LinkRobins\Teaser\Api\DiscussionFields;
use LinkRobins\Teaser\Api\ForumFields;
use LinkRobins\Teaser\ContentTeaser;
use LinkRobins\Teaser\TeaserPolicy;

return [
    (new Extend\Frontend('forum'))
        ->js(__DIR__ . '/js/dist/forum.js')
        ->css(__DIR__ . '/less/forum.less'),

    (new Extend\Frontend('admin'))
        ->js(__DIR__ . '/js/dist/admin.js')
        ->css(__DIR__ . '/less/admin.less'),

    new Extend\Locales(__DIR__ . '/locale'),

    // Everything the admin page edits. Defaults are written here rather than
    // in a migration so a reinstall or a reset never leaves a blank box.
    (new Extend\Settings())
        ->default('lr-teaser.premium_tags', '[]')
        ->default('lr-teaser.premium_group', '')
        ->default('lr-teaser.teaser_length', 280)
        ->default('lr-teaser.heading', 'This discussion is for members')
        ->default('lr-teaser.message', 'You can read the opening of this post. Members can read the rest of it and every reply.')
        ->default('lr-teaser.bullets', '')
        ->default('lr-teaser.guest_button_text', 'Log in or sign up')
        ->default('lr-teaser.guest_button_url', '/login')
        ->default('lr-teaser.member_button_text', 'Become a member')
        ->default('lr-teaser.member_button_url', ''),

    // Post bodies: the first post keeps its opening lines, replies are empty,
    // for readers who are not premium. Every route to a post goes through
    // this resource, including the preloaded discussion page.
    (new Extend\ApiResource(PostResource::class))
        ->field('contentHtml', [ContentTeaser::class, 'mutate']),

    (new Extend\ApiResource(DiscussionResource::class))
        ->fields(DiscussionFields::class),

    (new Extend\ApiResource(ForumResource::class))
        ->fields(ForumFields::class),

    // Replies are refused by the gate, not only hidden by the UI.
    (new Extend\Policy())
        ->modelPolicy(\Flarum\Discussion\Discussion::class, TeaserPolicy::class),
];
