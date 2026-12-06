# Link Robins Teaser

Premium discussions stay visible in lists and tag pages, but only members read
them in full. Everyone else — guests included, and Google, which gets exactly
what a guest gets — sees the opening lines of the first post fading into an
editable box, and no replies.

No payment provider is involved. A member is someone in a group you assign by
hand.

## What it does

- **Premium tags.** Discussions carrying any tag you select in the admin are
  premium. Titles, excerpts and list entries stay public: the discussion is not
  hidden.
- **Teaser.** A non-member opening a premium discussion sees the first post
  truncated to a configurable length (default 280 characters, about two to
  three lines) and the post fades out into the box. The rest of the first post
  and every reply carry no body in the API response.
- **No replies.** Non-members cannot reply; the API refuses the post, not just
  the button. Premium members, admins and anyone granted the bypass permission
  (give it to moderators) can read and reply normally.
- **The box.** Heading, message, bullet points, and two call-to-action buttons:
  one for guests (log in or sign up) and one for logged-in non-members (join).
  All of it is edited on the extension's admin page.
- **Same for everyone.** There is no crawler branch, no user-agent check and no
  hidden field a crawler sees. Guests and search engines receive identical
  responses.

## Requirements

- Flarum 2.0 or newer
- `flarum/tags` to pick premium tags (the extension is inert without it)

## Install

```sh
composer require linkrobins/lr-teaser
php flarum extension:enable linkrobins-lr-teaser
```

Then open the extension's page in the admin:

1. Pick the **premium tags**.
2. Pick the **premium group**. Create it first if needed; membership is manual.
3. Optionally grant **Bypass the premium teaser** to moderators.
4. Write the box copy and the two buttons.
5. Save.

## Does the content leak?

The body is removed server-side, in the post serializer, so it is absent from

- the post index and every post response,
- the discussion payload and its `firstPost` include,
- the page Flarum preloads into the HTML, and
- any extension that includes posts.

Reply bodies are empty strings for non-members. The forum UI never draws the
hidden part of the stream; the empty payload is the backstop for direct API
use.

## Markdown and formatting in the teaser

The teaser is plain text: tags are stripped and entities decoded before the
cut, so a truncated `<a>` or `<strong>` can never break the page. Links, bold
and images are therefore not part of the teaser. That is deliberate — the
teaser is a taste, not a copy of the post.

## Development

```sh
cd js && npm install && npm run build
```

`js/dist` is committed: installs from Packagist need the built bundles.

The excerpt logic has unit tests:

```sh
composer install
vendor/bin/phpunit --testsuite unit
```

The rest of the behaviour is API- and browser-verified on a bench: guest,
logged-in non-member, premium member and admin each see the expected payload
and page.
