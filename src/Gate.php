<?php

namespace LinkRobins\Teaser;

use Flarum\Discussion\Discussion;
use Flarum\Settings\SettingsRepositoryInterface;
use Flarum\User\User;
use Illuminate\Database\ConnectionInterface;

/**
 * The one definition of "premium" every other class asks.
 *
 *  - A discussion is premium when it carries at least one premium tag.
 *  - A reader sees premium content when they are an admin, in the premium
 *    group, or hold the bypass permission (moderators get it on install).
 *
 * Everyone else (guests and search engines included, with no special path
 * for either) is "restricted": they see the discussion in lists, its title
 * and the opening lines of its first post, never the rest or the replies.
 * People always see posts they wrote themselves.
 *
 * Asked while posts render and while post queries are built, so it costs
 * almost nothing: settings are read once per request, a reader's verdict is
 * memoised, and a page of discussions has its tags looked up in one query
 * (prime()), or read from the tags relation lists already load.
 */
class Gate
{
    public const PERMISSION = 'lr-teaser.bypass';

    /**
     * 🚨 A word search reads the whole first post, not its teaser: searching
     * for a word would tell a restricted reader whether the hidden part has
     * it. While a search runs, premium first posts aren't searchable either.
     */
    public bool $searching = false;

    /**
     * True only while core's queued email-notification job runs: its
     * recipients were already filtered (Listener\WithholdNotifications), so
     * the post it prints may be the whole post. Any other render without a
     * request is treated as a guest.
     */
    public bool $mailing = false;

    /** @var list<int>|null */
    private ?array $tags = null;

    /** @var array<int, list<int>> discussion id => tag ids */
    private array $tagsOf = [];

    /** @var array<int, bool> user id => sees premium content */
    private array $sees = [];

    public function __construct(
        private readonly SettingsRepositoryInterface $settings,
        private readonly ConnectionInterface $db,
    ) {
    }

    /** Whether any tag is premium at all: when none is, nothing here costs a query. */
    public function active(): bool
    {
        return $this->premiumTagIds() !== [];
    }

    /** @return list<int> */
    public function premiumTagIds(): array
    {
        if ($this->tags !== null) {
            return $this->tags;
        }

        $ids = json_decode((string) $this->settings->get('lr-teaser.premium_tags'), true);

        return $this->tags = is_array($ids)
            ? array_values(array_unique(array_filter(array_map('intval', $ids), fn (int $id) => $id > 0)))
            : [];
    }

    public function premiumGroupId(): int
    {
        return (int) $this->settings->get('lr-teaser.premium_group');
    }

    /** Admins, the premium group, and anyone granted the bypass permission. */
    public function canSee(User $actor): bool
    {
        if ($actor->isGuest()) {
            return false;
        }

        $id = (int) $actor->id;

        if (! array_key_exists($id, $this->sees)) {
            $group = $this->premiumGroupId();

            $this->sees[$id] = $actor->isAdmin()
                || ($group > 0 && $actor->groups->contains(fn ($g) => (int) $g->id === $group))
                || $actor->hasPermission(self::PERMISSION);
        }

        return $this->sees[$id];
    }

    /** Whether this reader sees only the outside of this discussion. */
    public function restricted(User $actor, int $discussionId): bool
    {
        if (! $this->active() || $discussionId <= 0 || $this->canSee($actor)) {
            return false;
        }

        return $this->isPremium($discussionId);
    }

    /** restricted() for a discussion model, using its tags when a list already loaded them. */
    public function restrictedDiscussion(User $actor, Discussion $discussion): bool
    {
        if ($this->active() && $discussion->relationLoaded('tags')) {
            $this->tagsOf[(int) $discussion->id] ??= $discussion->getRelation('tags')->pluck('id')->map(fn ($v) => (int) $v)->values()->all();
        }

        return $this->restricted($actor, (int) $discussion->id);
    }

    /**
     * Whether this post's text is withheld from this reader: any post in a
     * premium discussion except their own. (The first post still shows its
     * opening lines; see Formatter\TeaseContent.)
     */
    public function withholds(User $actor, int $discussionId, ?int $authorId): bool
    {
        if ($authorId !== null && ! $actor->isGuest() && $authorId === (int) $actor->id) {
            return false;
        }

        return $this->restricted($actor, $discussionId);
    }

    public function isPremium(int $discussionId): bool
    {
        return array_intersect($this->tagsOf($discussionId), $this->premiumTagIds()) !== [];
    }

    /**
     * The tags of a whole page of discussions (or posts) in one query, before
     * it is serialised: every per-row check after that is free.
     *
     * @param iterable<\Flarum\Database\AbstractModel|int> $models models, or bare discussion ids
     * @param string $key the attribute holding the discussion id
     */
    public function prime(iterable $models, string $key = 'id'): void
    {
        if (! $this->active()) {
            return;
        }

        $missing = [];
        foreach ($models as $model) {
            $id = is_int($model) ? $model : (int) $model->getAttribute($key);
            if ($id > 0 && ! isset($this->tagsOf[$id])) {
                $missing[$id] = $id;
            }
        }

        if (! $missing) {
            return;
        }

        foreach ($missing as $id) {
            $this->tagsOf[$id] = [];
        }
        foreach ($this->db->table('discussion_tag')->whereIn('discussion_id', array_values($missing))->get(['discussion_id', 'tag_id']) as $row) {
            $this->tagsOf[(int) $row->discussion_id][] = (int) $row->tag_id;
        }
    }

    /** @return list<int> */
    public function tagsOf(int $discussionId): array
    {
        if (! isset($this->tagsOf[$discussionId])) {
            $this->prime([$discussionId]);
        }

        return $this->tagsOf[$discussionId] ?? [];
    }

    /** Drop the memo (a queue worker, between jobs; settings may have changed). */
    public function flush(): void
    {
        $this->tags = null;
        $this->tagsOf = [];
        $this->sees = [];
        $this->searching = false;
    }
}
