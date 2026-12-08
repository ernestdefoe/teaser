import app from 'flarum/forum/app';
import Component from 'flarum/common/Component';
import Button from 'flarum/common/components/Button';
import LinkButton from 'flarum/common/components/LinkButton';
import type Mithril from 'mithril';

interface Audience {
  heading: string;
  message: string;
  text: string;
  url: string;
  text2: string;
  url2: string;
}

export interface TeaserConfig {
  heading: string;
  message: string;
  bullets: string[];
  lines: number;
  guest: Audience;
  member: Audience;
}

/** Only an https/http address or a path on this forum: never javascript: or data:. */
function safeUrl(url: string): string | null {
  const value = url.trim();
  if (/^https?:\/\//i.test(value)) return value;
  if (value.startsWith('/') && !value.startsWith('//')) return app.forum.attribute<string>('baseUrl') + value;
  return null;
}

/**
 * The box that closes a premium discussion for a reader outside the premium
 * group (Karl's card, restyled like Kiosk's teaser). Every word is edited in
 * the admin; a guest and a logged-in member each get their own heading,
 * message and up to two buttons ("Purchase now" and "Browse all benefits"),
 * falling back to the shared heading and message.
 */
export default class TeaserBox extends Component {
  view() {
    const box = app.forum.attribute<TeaserConfig>('lrTeaser');
    if (!box) return null;

    const guest = !app.session.user;
    const who = guest ? box.guest : box.member;
    const heading = who.heading || box.heading;
    const message = who.message || box.message;
    const action = this.action(who, guest);

    return (
      <aside className="LrTeaser" aria-label={heading || undefined}>
        <div className="LrTeaser-icon" aria-hidden="true">
          <i className="fas fa-crown" />
        </div>
        {heading ? <h3 className="LrTeaser-heading">{heading}</h3> : null}
        {message ? <p className="LrTeaser-message">{message}</p> : null}
        {box.bullets.length ? (
          <ul className="LrTeaser-bullets">
            {box.bullets.map((bullet) => (
              <li>
                <i className="fas fa-check" aria-hidden="true" />
                <span>{bullet}</span>
              </li>
            ))}
          </ul>
        ) : null}
        {action ? <div className="LrTeaser-actions">{action}</div> : null}
      </aside>
    );
  }

  /** The buttons: the main one, then the optional second one in a quieter style. */
  action(who: Audience, guest: boolean): Mithril.Children {
    const main = this.main(who, guest);
    const second = this.link(who.text2, who.url2, 'Button LrTeaser-button LrTeaser-button--second');
    if (!main && !second) return null;

    return [main, second];
  }

  link(text: string, raw: string, className: string): Mithril.Children {
    const url = safeUrl(raw);
    if (!text || !url) return null;

    return (
      <LinkButton className={className} href={url} external={/^https?:/i.test(raw.trim())}>
        {text}
      </LinkButton>
    );
  }

  /** The admin's link, or for a guest with no link, the log-in window and a sign-up link. */
  main(who: Audience, guest: boolean): Mithril.Children {
    const link = this.link(who.text, who.url, 'Button Button--primary LrTeaser-button');
    if (link) return link;

    if (guest && who.text) {
      // No link set: log in where they are, then the page reloads as them.
      return [
        <Button className="Button Button--primary LrTeaser-button" onclick={() => app.modal.show(() => import('flarum/forum/components/LogInModal'))}>
          {who.text}
        </Button>,
        app.forum.attribute('allowSignUp') ? (
          <Button className="Button Button--link LrTeaser-signUp" onclick={() => app.modal.show(() => import('flarum/forum/components/SignUpModal'))}>
            {app.translator.trans('linkrobins-lr-teaser.forum.teaser.sign_up')}
          </Button>
        ) : null,
      ];
    }

    return null;
  }
}
