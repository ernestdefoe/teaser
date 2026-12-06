<?php

namespace LinkRobins\Teaser;

use Flarum\Api\Context;
use Flarum\Api\Schema\Str;
use Flarum\Locale\TranslatorInterface;
use Flarum\Post\CommentPost;

/**
 * Replaces `contentHtml` on posts a restricted reader may not read.
 *
 * The first post keeps its opening lines; every reply becomes empty. This is
 * the only place the body is removed, and it runs for every way the body can
 * be reached — the post index, the discussion payload, the preloaded page and
 * any extension that includes posts — because they all serialise through
 * PostResource.
 *
 * Guests and crawlers get no special path: whatever a guest receives here is
 * exactly what Google receives.
 */
class ContentTeaser
{
    public static function mutate(Str $field): Str
    {
        return $field->get(function (CommentPost $post, Context $context) {
            $rendered = self::render($post, $context);

            $actor = $context->getActor();

            if (! Teaser::restricted($actor, $post->discussion)) {
                return $rendered;
            }

            // Replies carry no body at all for a restricted reader. The forum
            // UI never draws them (the teaser box closes the stream), so this
            // is the backstop for anything reading the API directly.
            if ((int) $post->number !== 1) {
                return '';
            }

            return Teaser::excerpt($rendered, Teaser::teaserLength());
        });
    }

    /**
     * Core's own rendering, kept here because the field's default getter is
     * replaced rather than wrapped. Failure handling matches core's: a marker
     * on the post and the translated message, with the error logged.
     */
    protected static function render(CommentPost $post, Context $context): string
    {
        try {
            $rendered = $post->formatContent($context->request);
            $post->setAttribute('renderFailed', false);

            return $rendered;
        } catch (\Exception $e) {
            resolve(\Flarum\Foundation\ErrorHandling\LogReporter::class)->report($e);
            $post->setAttribute('renderFailed', true);

            return resolve(TranslatorInterface::class)->trans('core.lib.error.render_failed_message');
        }
    }
}
