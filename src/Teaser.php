<?php

namespace LinkRobins\Teaser;

use Flarum\Discussion\Discussion;
use Flarum\Settings\SettingsRepositoryInterface;
use Flarum\User\User;

/**
 * Decides who is premium, which discussions are premium, and what a teaser
 * looks like. Every other class in the extension asks this one, so there is a
 * single definition of "premium" to reason about.
 *
 * Premium has two sides:
 *  - the discussion: it carries at least one tag listed in the settings;
 *  - the reader: a member of the premium group (or an admin, or anyone granted
 *    the bypass permission — the permission is how you let moderators in).
 *
 * No payment provider is involved anywhere. Membership is assigned by hand.
 */
class Teaser
{
    public const PERMISSION = 'lr-teaser.bypass';

    /** @var array<int, bool> discussion id => is premium */
    protected static array $premium = [];

    /** @var array<int, bool> user id => may see premium content */
    protected static array $sees = [];

    public static function isPremium(Discussion $discussion): bool
    {
        $id = (int) $discussion->id;

        if (array_key_exists($id, self::$premium)) {
            return self::$premium[$id];
        }

        return self::$premium[$id] = self::carriesPremiumTag($discussion);
    }

    /**
     * Whether this actor may read premium content. Admins always may; so does
     * anyone the bypass permission was granted to.
     */
    public static function canSee(User $actor): bool
    {
        $id = (int) $actor->id;

        if (array_key_exists($id, self::$sees)) {
            return self::$sees[$id];
        }

        if ($actor->isAdmin()) {
            return self::$sees[$id] = true;
        }

        $groupId = (int) self::settings()->get('lr-teaser.premium_group');

        if ($groupId > 0 && $actor->groups->contains(fn ($group) => (int) $group->id === $groupId)) {
            return self::$sees[$id] = true;
        }

        return self::$sees[$id] = $actor->hasPermission(self::PERMISSION);
    }

    /**
     * Premium discussion, reader not premium: body and replies are hidden.
     */
    public static function restricted(?User $actor, ?Discussion $discussion): bool
    {
        if (! $discussion || ! $actor) {
            return false;
        }

        return self::isPremium($discussion) && ! self::canSee($actor);
    }

    /**
     * Tag IDs that mark a discussion as premium, as strings, because the
     * settings store them as JSON and comparison must not depend on type.
     *
     * @return string[]
     */
    public static function premiumTagIds(): array
    {
        $raw = self::settings()->get('lr-teaser.premium_tags');
        $ids = is_string($raw) ? json_decode($raw, true) : $raw;

        if (! is_array($ids)) {
            return [];
        }

        return array_values(array_map('strval', $ids));
    }

    /**
     * How many characters of the first post survive as the teaser.
     */
    public static function teaserLength(): int
    {
        $length = (int) self::settings()->get('lr-teaser.teaser_length');

        return max(50, min(2000, $length ?: 280));
    }

    /**
     * The upsell box, as the forum payload carries it.
     *
     * @return array<string, mixed>
     */
    public static function box(): array
    {
        $bullets = preg_split('/\R/', (string) self::settings()->get('lr-teaser.bullets')) ?: [];

        return [
            'enabled' => self::premiumTagIds() !== [],
            'heading' => (string) self::settings()->get('lr-teaser.heading'),
            'message' => (string) self::settings()->get('lr-teaser.message'),
            'bullets' => array_values(array_filter(array_map('trim', $bullets), fn ($line) => $line !== '')),
            'guest' => [
                'text' => (string) self::settings()->get('lr-teaser.guest_button_text'),
                'url' => (string) self::settings()->get('lr-teaser.guest_button_url'),
            ],
            'member' => [
                'text' => (string) self::settings()->get('lr-teaser.member_button_text'),
                'url' => (string) self::settings()->get('lr-teaser.member_button_url'),
            ],
            'permission' => self::PERMISSION,
        ];
    }

    /**
     * Turn rendered post HTML into a plain-text excerpt.
     *
     * Plain text on purpose: truncating HTML opens elements it cannot close
     * (an <a> cut in half), and the teaser is meant to be a taste, not a
     * useful copy of the post. Entities are decoded before cutting so a cut
     * never lands inside one, then re-encoded for the response.
     */
    public static function excerpt(string $html, int $limit): string
    {
        // TextFormatter can emit inline <script> blocks (syntax highlighting).
        // Their source is text to strip_tags, so drop the blocks whole before
        // any tag stripping, or the teaser reads like broken JavaScript.
        $html = preg_replace('~<(script|style)\b[^>]*>.*?</\1>~is', ' ', $html) ?? $html;
        $html = preg_replace('~<!--.*?-->~s', ' ', $html) ?? $html;

        // Tags become a space, not nothing: "<p>a</p><p>b</p>" must not read
        // as "ab". Entities are decoded after, so "&amp;" survives the cut.
        $text = html_entity_decode(preg_replace('~<[^>]+>~u', ' ', $html) ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
        // A tag that stood between a word and punctuation leaves " ." behind.
        $text = preg_replace('/\s+([.,;:!?])/u', '$1', $text) ?? $text;

        if (mb_strlen($text) > $limit) {
            $cut = mb_substr($text, 0, $limit);
            $space = mb_strrpos($cut, ' ');

            // Only break on a word when that leaves most of the teaser usable.
            if ($space !== false && $space > (int) ($limit * 0.6)) {
                $cut = mb_substr($cut, 0, $space);
            }

            $text = rtrim($cut, " \t\n\r\0\x0B,.;:-–—") . '…';
        }

        return '<p>' . htmlspecialchars($text, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '</p>';
    }

    protected static function carriesPremiumTag(Discussion $discussion): bool
    {
        $tagIds = self::premiumTagIds();

        if ($tagIds === [] || ! class_exists(\Flarum\Tags\Tag::class)) {
            return false;
        }

        $tags = $discussion->tags;

        if (! $tags) {
            return false;
        }

        foreach ($tags as $tag) {
            if (in_array((string) $tag->id, $tagIds, true)) {
                return true;
            }
        }

        return false;
    }

    protected static function settings(): SettingsRepositoryInterface
    {
        return resolve(SettingsRepositoryInterface::class);
    }
}
