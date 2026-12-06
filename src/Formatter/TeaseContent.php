<?php

namespace LinkRobins\Teaser\Formatter;

use Flarum\Http\RequestUtil;
use Flarum\Post\CommentPost;
use Flarum\Settings\SettingsRepositoryInterface;
use Flarum\User\Guest;
use LinkRobins\Teaser\Excerpt;
use LinkRobins\Teaser\Gate;
use Psr\Http\Message\ServerRequestInterface;

/**
 * A post in a premium discussion, rendered for a restricted reader: the
 * first post becomes its opening lines as plain text, a reply becomes
 * nothing.
 *
 * This replaces Karl's PostResource `contentHtml` override. Hooking the
 * formatter instead covers every path that renders a post, not only the API
 * field: emails, feeds, and other extensions that call formatContent().
 *
 * 🚨 Rendered with no request (emails, feeds, sitemaps, SEO tools), the
 * reader is treated as a guest. The one exception is core's email job, whose
 * recipients were already filtered (Gate::$mailing).
 */
class TeaseContent
{
    public function __construct(
        private readonly Gate $gate,
        private readonly SettingsRepositoryInterface $settings,
    ) {
    }

    public function __invoke(mixed $renderer, mixed $context, string $xml, ?ServerRequestInterface $request): string
    {
        if (! $context instanceof CommentPost || ! $context->discussion_id || ! $this->gate->active()) {
            return $xml;
        }

        if ($request === null && $this->gate->mailing) {
            return $xml;
        }

        $actor = $request ? RequestUtil::getActor($request) : new Guest();

        if (! $this->gate->withholds($actor, (int) $context->discussion_id, $context->user_id ? (int) $context->user_id : null)) {
            return $xml;
        }

        if ((int) $context->number !== 1 || ! $renderer instanceof \s9e\TextFormatter\Renderer) {
            return '<t></t>';
        }

        $text = Excerpt::text($renderer->render($xml), $this->length());

        return '<r><p>'.htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</p></r>';
    }

    /** Characters of the first post a restricted reader sees (clamped 50–2000). */
    public function length(): int
    {
        return max(50, min(2000, (int) $this->settings->get('lr-teaser.teaser_length')));
    }
}
