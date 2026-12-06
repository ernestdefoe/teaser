import app from 'flarum/forum/app';
import { extend, override } from 'flarum/common/extend';
import type Discussion from 'flarum/common/models/Discussion';
import type Mithril from 'mithril';
import TeaserBox from './components/TeaserBox';

app.initializers.add('linkrobins-lr-teaser', () => {
  /**
   * Replace the post stream with the opening post and the card.
   *
   * Overriding view() rather than adding to `afterFirstPostItems` is what
   * makes deep links work: with `?near=12`, the stream starts at a reply and
   * the first post is not rendered at all, so a per-first-post hook would
   * silently show nothing. Here the card is always present, and only the
   * first post survives the filter.
   *
   * The path form of override() is required: PostStream lives in a lazy
   * chunk, so a static import is undefined when this initializer runs.
   */
  override('flarum/forum/components/PostStream', 'view', function (this: any, orig: () => Mithril.Vnode, vnode: Mithril.Vnode) {
    const output = orig.call(this, vnode);
    const discussion: Discussion | undefined = this.discussion;

    if (!discussion?.attribute('lrTeaser')) {
      return output;
    }

    const children: Mithril.Vnode[] = Array.isArray((output as any).children) ? (output as any).children : [];
    const firstPost = children.filter((child) => child && (child as any).attrs?.['data-number'] === 1);

    (output as any).children = [...firstPost, <TeaserBox />];

    return output;
  });

  /**
   * No reply control on a premium discussion for someone who cannot reply.
   * Core offers guests "Log In to Reply" regardless of canReply(), which is a
   * dead end here: logging in does not make them a member. The card's button
   * is the action instead.
   *
   * DiscussionControls is a plain object, not a class, so the string form of
   * extend() (which reaches for `.prototype`) throws. Wait for the module and
   * extend the object itself.
   */
  flarum.reg.onLoad('core', 'forum/utils/DiscussionControls', (module: any) => {
    // The registry usually holds the default export; be tolerant of a module
    // namespace wrapper so a shape change cannot leave userControls undefined.
    const controls = module?.default ?? module;

    if (!controls?.userControls) {
      return;
    }

    extend(controls, 'userControls', function (this: any, items: ItemList<any>, discussion?: Discussion) {
      // Remove the reply control for a logged-in reader who cannot reply. For
      // guests it is the only item, and an empty SplitDropdown crashes, so
      // their whole controls dropdown is removed in sidebarItems below.
      if (discussion?.attribute('lrTeaser') && app.session.user) {
        items.remove('reply');
      }
    });
  });

  /**
   * Guests on a premium discussion: the controls dropdown would hold nothing
   * but the dead-end "Log In to Reply" button, and core's SplitDropdown
   * throws on an empty child list. Drop the control instead.
   */
  extend('flarum/forum/components/DiscussionPage', 'sidebarItems', function (this: any, items: ItemList<any>) {
    if (!app.session.user && this.discussion?.attribute('lrTeaser')) {
      items.remove('controls');
    }
  });
});
