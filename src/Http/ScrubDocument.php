<?php

namespace LinkRobins\Teaser\Http;

use Flarum\Frontend\Document;
use Flarum\Http\RequestUtil;
use LinkRobins\Teaser\Excerpt;
use LinkRobins\Teaser\Gate;
use Psr\Http\Message\ServerRequestInterface;

/**
 * A premium discussion's page, for a restricted reader (Google included:
 * it gets exactly what a guest gets). Runs after every other extension wrote
 * into the page.
 *
 * The API already withheld the title's discussion text, the preloaded data
 * and the no-JS content. SEO and link-preview extensions (fof/seo, og-image)
 * read the database directly and describe the whole post, or a reply or best
 * answer, in the page head. So by allow-list: every description, Open Graph,
 * Twitter, article and JSON-LD tag goes, except the title, URL, type and site
 * name; the description becomes the same opening lines the page shows.
 */
class ScrubDocument
{
    private const KEEP = ['og:title', 'og:url', 'og:type', 'og:site_name', 'twitter:card', 'twitter:title'];

    public function __construct(private readonly Gate $gate)
    {
    }

    public function __invoke(Document $document, ServerRequestInterface $request): void
    {
        if ($request->getAttribute('routeName') !== 'discussion') {
            return;
        }

        $id = (int) ($request->getAttribute('routeParameters')['id'] ?? 0);

        if (! $this->gate->restricted(RequestUtil::getActor($request), $id)) {
            return;
        }

        $tagged = fn (string $tag): bool => (bool) preg_match('/application\/ld\+json/i', $tag)
            || (preg_match('/\b(?:property|name|itemprop)\s*=\s*["\']([^"\']+)["\']/i', $tag, $m)
                && $this->describes($m[1]));

        $document->meta = array_filter($document->meta, fn ($key) => ! $this->describes((string) $key), ARRAY_FILTER_USE_KEY);
        $document->head = array_values(array_filter($document->head, fn ($tag) => ! $tagged((string) $tag)));
        $document->preHead = array_values(array_filter($document->preHead, fn ($tag) => ! $tagged((string) $tag)));
        $document->foot = array_values(array_filter($document->foot, fn ($tag) => ! $tagged((string) $tag)));

        $description = $this->openingLines($document);
        if ($description !== '') {
            $document->meta['description'] = $description;
            $document->head[] = '<meta property="og:description" content="'.e($description).'">';
        }
    }

    /** A name the head may describe the discussion's text under. */
    private function describes(string $name): bool
    {
        $name = strtolower(trim($name));

        return ! in_array($name, self::KEEP, true)
            && (bool) preg_match('/^(description|keywords|abstract|summary|og:|twitter:|article:|articlebody|text)/', $name);
    }

    /** The first post's opening lines, as the preloaded (already teased) data carries them. */
    private function openingLines(Document $document): string
    {
        $api = $document->payload['apiDocument'] ?? null;

        foreach ((array) (is_object($api) ? ($api->included ?? []) : []) as $resource) {
            if (($resource->type ?? null) === 'posts' && (int) ($resource->attributes->number ?? 0) === 1) {
                return Excerpt::text((string) ($resource->attributes->contentHtml ?? ''), 160);
            }
        }

        return '';
    }
}
