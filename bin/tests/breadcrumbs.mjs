// Editor panel „Rodzic w okruszkach” (assets/breadcrumbs.js) with stand-ins for the WordPress packages: shown for a page, absent for a post.
// Usage: node bin/tests/breadcrumbs.mjs
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const source = readFileSync(new URL('../../plugin/zhr-okreg-ustawienia/assets/breadcrumbs.js', import.meta.url), 'utf8');
function panel(postType) {
  let plugin;
  const store = { getCurrentPostType: () => postType, getCurrentPostId: () => 7, getEntityRecords: () => [{ id: 7, title: { rendered: 'Ta strona' } }, { id: 8, title: { rendered: 'Dla rodziców' } }] };
  const wp = {
    element: { createElement: (type, props, ...children) => ({ props, children }) },
    editor: { PluginDocumentSettingPanel: 'panel' }, components: { SelectControl: 'select' }, htmlEntities: { decodeEntities: s => s },
    plugins: { registerPlugin: (name, settings) => { plugin = settings; } },
    data: { useSelect: select => select(() => store) },
    coreData: { useEntityProp: (kind, name, prop, id) => [id ? { _zhr_okreg_rodzic_okruszkow: 8 } : undefined, () => {}] },
  };
  new Function('window', source)({ wp });
  return plugin.render();
}
const field = panel('page')?.children[0].props;
assert.ok(field, 'page: the panel is shown');
assert.equal(field.value, '8', 'page: saved parent selected');
assert.deepEqual(field.options.map(o => o.value), ['0', '8'], 'page: other pages listed, not the page itself');
assert.equal(panel('post'), null, 'post: no panel');
console.log('OK 4');
