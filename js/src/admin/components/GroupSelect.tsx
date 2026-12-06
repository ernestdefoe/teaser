import app from 'flarum/admin/app';
import Component from 'flarum/common/Component';
import LoadingIndicator from 'flarum/common/components/LoadingIndicator';
import Select from 'flarum/common/components/Select';
import Group from 'flarum/common/models/Group';
import type Stream from 'flarum/common/utils/Stream';

export interface GroupSelectAttrs {
  stream: Stream<string>;
  label?: Mithril.Children;
  help?: Mithril.Children;
}

/**
 * A group picker for the settings form.
 *
 * Groups are not in the store while extension initializers run, which is when
 * a plain `select` setting would fix its options — leaving only "No group".
 * Here the options are built at render time, and the list is fetched if it is
 * not there yet.
 */
export default class GroupSelect extends Component<GroupSelectAttrs> {
  protected groups: Group[] | null = null;

  oninit(vnode: Mithril.Vnode<GroupSelectAttrs, this>) {
    super.oninit(vnode);

    const loaded = app.store.all<Group>('groups');

    if (loaded.length) {
      this.groups = loaded;
      return;
    }

    app.store.find<Group[]>('groups', {}).then(() => {
      this.groups = app.store.all<Group>('groups');
      m.redraw();
    });
  }

  view() {
    const stream = this.attrs.stream;
    const options: Record<string, string> = {
      '': app.translator.trans('linkrobins-lr-teaser.admin.settings.choose_group') as string,
    };

    (this.groups ?? [])
      .filter((group) => [Group.GUEST_ID, Group.MEMBER_ID].indexOf(group.id()!) === -1)
      .forEach((group) => {
        options[group.id()!] = group.namePlural();
      });

    return (
      <div className="Form-group">
        <label>{this.attrs.label}</label>
        {this.attrs.help && <p className="helpText">{this.attrs.help}</p>}
        {this.groups ? (
          <Select options={options} value={stream()} onchange={(value: string) => stream(value)} />
        ) : (
          <LoadingIndicator display="inline" size="small" />
        )}
      </div>
    );
  }
}
