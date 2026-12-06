<?php

namespace LinkRobins\Teaser\Http;

use Flarum\Http\RequestUtil;
use Flarum\User\User;
use Illuminate\Database\ConnectionInterface;
use Laminas\Diactoros\StreamFactory;
use LinkRobins\Teaser\Gate;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * The last word on every API response a restricted reader gets, by
 * allow-list. Flarum's internal API client runs this stack too, so the
 * page's preloaded data, its no-JS HTML and realtime pushes pass here.
 *
 * The post scope and the formatter already withhold the text core knows
 * about. Other extensions add attributes of their own (an excerpt, a last
 * reply, a summary) that read the database directly. For a premium
 * discussion this reader may not open, and for its posts, only these leave:
 *  - attributes whose value is true/false, a number or null (no text fits);
 *  - the text attributes listed below, and dates;
 * everything else is dropped. Relationships and ids stay, so the forum still
 * links things up.
 *
 * Also marks a word search (`filter[q]`, which every search driver answers)
 * so premium first posts are left out of it (Gate::$searching).
 */
class RedactApi implements MiddlewareInterface
{
    private const DISCUSSION_TEXT = ['title', 'slug', 'createdAt', 'lastPostedAt', 'hiddenAt', 'lastReadAt', 'subscription'];

    private const POST_TEXT = ['contentType', 'contentHtml', 'createdAt', 'editedAt', 'hiddenAt'];

    public function __construct(
        private readonly Gate $gate,
        private readonly ConnectionInterface $db,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        // Each request starts fresh: a long-running server keeps the gate between requests.
        $this->gate->flush();

        $filter = $request->getQueryParams()['filter'] ?? null;
        $searching = is_array($filter) && is_string($filter['q'] ?? null) && trim($filter['q']) !== '';

        if ($searching) {
            $this->gate->searching = true;
        }

        try {
            $response = $handler->handle($request);
        } finally {
            if ($searching) {
                $this->gate->searching = false;
            }
        }

        $actor = RequestUtil::getActor($request);

        if (! $this->gate->active() || $this->gate->canSee($actor) || ! str_contains($response->getHeaderLine('Content-Type'), 'json')) {
            return $response;
        }

        $body = (string) $response->getBody();

        if (! preg_match('/"type"\s*:\s*"(discussions|posts)"/', $body) || ! is_array($doc = json_decode($body, true))) {
            return $response->withBody((new StreamFactory())->createStream($body));
        }

        $redacted = $this->redact($doc, $actor);

        return $response
            ->withBody((new StreamFactory())->createStream($redacted === $doc ? $body : (string) json_encode($redacted, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)))
            ->withoutHeader('Content-Length');
    }

    /**
     * @param array<mixed> $doc
     * @return array<mixed>
     */
    public function redact(array $doc, User $actor): array
    {
        $resources = [];
        if (isset($doc['data']['type'])) {
            $resources[] = &$doc['data'];
        } elseif (is_array($doc['data'] ?? null)) {
            foreach ($doc['data'] as &$resource) {
                $resources[] = &$resource;
            }
            unset($resource);
        }
        if (is_array($doc['included'] ?? null)) {
            foreach ($doc['included'] as &$resource) {
                $resources[] = &$resource;
            }
            unset($resource);
        }

        // Each post's discussion and author come from the database, in one
        // query: a post's discussion linkage is only there when included.
        $postIds = [];
        foreach ($resources as $resource) {
            if (is_array($resource) && ($resource['type'] ?? null) === 'posts' && is_numeric($resource['id'] ?? null)) {
                $postIds[] = (int) $resource['id'];
            }
        }
        $posts = $postIds ? $this->db->table('posts')->whereIn('id', array_values(array_unique($postIds)))
            ->get(['id', 'discussion_id', 'user_id'])->keyBy('id')->all() : [];

        $ids = [];
        foreach ($resources as $resource) {
            if (is_array($resource) && ($resource['type'] ?? null) === 'discussions' && is_numeric($resource['id'] ?? null)) {
                $ids[] = (int) $resource['id'];
            }
        }
        foreach ($posts as $post) {
            $ids[] = (int) $post->discussion_id;
        }
        // Every discussion this document mentions, in one query.
        $this->gate->prime(array_values(array_unique($ids)));

        foreach ($resources as &$resource) {
            if (! is_array($resource) || ! is_numeric($resource['id'] ?? null)) {
                continue;
            }

            if (($resource['type'] ?? null) === 'discussions' && $this->gate->restricted($actor, (int) $resource['id'])) {
                $resource['attributes'] = $this->keep($resource['attributes'] ?? [], self::DISCUSSION_TEXT);
            } elseif (($resource['type'] ?? null) === 'posts' && ($post = $posts[(int) $resource['id']] ?? null)
                && $this->gate->withholds($actor, (int) $post->discussion_id, $post->user_id ? (int) $post->user_id : null)) {
                $resource['attributes'] = $this->keep($resource['attributes'] ?? [], self::POST_TEXT);
            }
        }
        unset($resource);

        return $doc;
    }

    /**
     * @param array<mixed> $attributes
     * @param list<string> $text
     * @return array<mixed>
     */
    private function keep(array $attributes, array $text): array
    {
        return array_filter(
            $attributes,
            fn ($value, $key) => $value === null || is_bool($value) || is_int($value) || is_float($value)
                || (is_string($value) && (in_array($key, $text, true) || preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d(\.\d+)?([+-]\d\d:\d\d|Z)$/', $value))),
            ARRAY_FILTER_USE_BOTH
        );
    }
}
