<?php

namespace LinkRobins\Teaser\Api;

use Flarum\Api\Schema;
use Flarum\Settings\SettingsRepositoryInterface;
use LinkRobins\Teaser\Gate;

/**
 * The box's copy travels on the forum payload (Karl's design), so opening a
 * premium discussion costs no extra request, and Google's rendered view is
 * the guest's. Nothing here is secret: it is the box everyone outside sees.
 */
class ForumFields
{
    public function __construct(
        private readonly SettingsRepositoryInterface $settings,
        private readonly Gate $gate,
    ) {
    }

    /** @return list<Schema\Arr> */
    public function __invoke(): array
    {
        return [
            Schema\Arr::make('lrTeaser')
                ->visible(fn () => $this->gate->active())
                ->get(fn () => $this->box()),
        ];
    }

    /** @return array<string, mixed> */
    private function box(): array
    {
        $text = function (string $key): string {
            $value = $this->settings->get('lr-teaser.'.$key);

            return is_string($value) ? trim($value) : '';
        };
        $bullets = preg_split('/\R/', $text('bullets'));
        $bullets = $bullets === false ? [] : $bullets;

        return [
            'heading' => $text('heading'),
            'message' => $text('message'),
            'bullets' => array_values(array_filter(array_map('trim', $bullets), fn ($line) => $line !== '')),
            'guest' => ['heading' => $text('guest_heading'), 'message' => $text('guest_message'), 'text' => $text('guest_button_text'), 'url' => $text('guest_button_url')],
            'member' => ['heading' => $text('member_heading'), 'message' => $text('member_message'), 'text' => $text('member_button_text'), 'url' => $text('member_button_url')],
        ];
    }
}
