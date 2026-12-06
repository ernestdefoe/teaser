import app from 'flarum/forum/app';
import Component from 'flarum/common/Component';

export interface TeaserConfig {
  enabled: boolean;
  heading: string;
  message: string;
  bullets: string[];
  guest: { text: string; url: string };
  member: { text: string; url: string };
}

/**
 * The card that closes a premium discussion for a reader who is not a member.
 *
 * Its copy lives in the admin settings, so the customer can rewrite it without
 * touching code. Guests and logged-in non-members get the same card with their
 * own call to action — a guest is asked to log in or sign up, a member to join
 * the premium group.
 */
export default class TeaserBox extends Component {
  view() {
    const box = app.forum.attribute<TeaserConfig>('lrTeaser');

    if (!box || !box.enabled) {
      return null;
    }

    const cta = app.session.user ? box.member : box.guest;
    const hasCta = !!(cta.text && cta.url);

    return (
      <div className="LrTeaser">
        <div className="LrTeaser-inner">
          {box.heading && <h3 className="LrTeaser-heading">{box.heading}</h3>}
          {box.message && <p className="LrTeaser-message">{box.message}</p>}
          {box.bullets.length > 0 && (
            <ul className="LrTeaser-bullets">
              {box.bullets.map((bullet, i) => (
                <li key={i}>{bullet}</li>
              ))}
            </ul>
          )}
          {hasCta && (
            <a className="Button Button--primary LrTeaser-button" href={cta.url}>
              {cta.text}
            </a>
          )}
        </div>
      </div>
    );
  }
}
