import app from 'flarum/admin/app';
import isExtensionEnabled from 'flarum/admin/utils/isExtensionEnabled';
import GroupSelect from './components/GroupSelect';

const trans = (key: string) => app.translator.trans(`linkrobins-lr-teaser.admin.settings.${key}`);

/**
 * The whole admin surface is core's settings page: registerSetting gives us
 * the form, the save button and the reset list for free, and flarum-tags
 * already ships a tag picker. A hand-built page would only duplicate that.
 */
app.initializers.add('linkrobins-lr-teaser', () => {
  const tagsInstalled = isExtensionEnabled('flarum-tags');

  const registry = app.registry.for('linkrobins-lr-teaser');

  registry.registerPermission(
    {
      icon: 'fas fa-scissors',
      label: trans('bypass_label'),
      permission: 'lr-teaser.bypass',
      help: trans('bypass_help'),
    },
    'reply'
  );

  // ItemList priority: higher renders first.
  registry
    .registerSetting(() => <h3 className="LrTeaser-sectionTitle">{trans('access_section')}</h3>, 100)
    .registerSetting(() => <p className="helpText">{trans('intro')}</p>, 99);

  if (tagsInstalled) {
    registry.registerSetting(
      {
        type: 'flarum-tags.select-tags',
        setting: 'lr-teaser.premium_tags',
        label: trans('premium_tags_label'),
        help: trans('premium_tags_help'),
      },
      95
    );
  } else {
    registry.registerSetting(() => <p className="helpText">{trans('no_tags')}</p>, 95);
  }

  // A function setting renders with the ExtensionPage as `this`, so it can
  // create the same bound stream the built-in fields get — and the save
  // button picks it up because the stream is registered on the page.
  registry
    .registerSetting(function (this: any) {
      return (
        <GroupSelect
          stream={this.setting('lr-teaser.premium_group', '')}
          label={trans('premium_group_label')}
          help={trans('premium_group_help')}
        />
      );
    }, 90)
    .registerSetting(
      {
        type: 'number',
        setting: 'lr-teaser.teaser_length',
        label: trans('teaser_length_label'),
        help: trans('teaser_length_help'),
      },
      85
    )
    .registerSetting(() => <h3 className="LrTeaser-sectionTitle">{trans('content_section')}</h3>, 80)
    .registerSetting(
      {
        type: 'text',
        setting: 'lr-teaser.heading',
        label: trans('heading_label'),
      },
      75
    )
    .registerSetting(
      {
        type: 'textarea',
        setting: 'lr-teaser.message',
        label: trans('message_label'),
      },
      70
    )
    .registerSetting(
      {
        type: 'textarea',
        setting: 'lr-teaser.bullets',
        label: trans('bullets_label'),
        help: trans('bullets_help'),
      },
      65
    )
    .registerSetting(() => <h3 className="LrTeaser-sectionTitle">{trans('guest_section')}</h3>, 60)
    .registerSetting(
      {
        type: 'text',
        setting: 'lr-teaser.guest_button_text',
        label: trans('guest_button_text_label'),
      },
      55
    )
    .registerSetting(
      {
        type: 'text',
        setting: 'lr-teaser.guest_button_url',
        label: trans('guest_button_url_label'),
      },
      50
    )
    .registerSetting(() => <h3 className="LrTeaser-sectionTitle">{trans('member_section')}</h3>, 45)
    .registerSetting(
      {
        type: 'text',
        setting: 'lr-teaser.member_button_text',
        label: trans('member_button_text_label'),
      },
      40
    )
    .registerSetting(
      {
        type: 'text',
        setting: 'lr-teaser.member_button_url',
        label: trans('member_button_url_label'),
      },
      35
    );
});
