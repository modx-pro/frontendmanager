import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import vm from 'node:vm';

const source = readFileSync(new URL('../../assets/components/frontendmanager/js/web/frontend.js', import.meta.url), 'utf8')
  .replace(/frontendManager\.initialize\(\);\s*$/, '');

// A minimal cookie jar with the browser's path ordering (longer paths first).
function createJar() {
  const jar = new Map();
  const document = {
    get cookie() {
      return [...jar.entries()]
        .toSorted((a, b) => b[0].split('|')[1].length - a[0].split('|')[1].length)
        .map(([key, value]) => key.split('|')[0] + '=' + value)
        .join('; ');
    },
    set cookie(str) {
      const parts = str.split(';').map((part) => part.trim());
      const pair = parts.shift();
      const eq = pair.indexOf('=');
      const name = pair.slice(0, eq);
      const value = pair.slice(eq + 1);
      let path = '/';
      let expired = false;
      for (const attr of parts) {
        const [key, val] = attr.split('=');
        if (key.toLowerCase() === 'path') path = val;
        if (key.toLowerCase() === 'max-age' && Number(val) <= 0) expired = true;
        if (key.toLowerCase() === 'expires' && /1970/.test(val)) expired = true;
      }
      const cookieKey = name + '|' + path;
      if (expired) jar.delete(cookieKey);
      else jar.set(cookieKey, value);
    },
  };
  const window = { location: { pathname: '/' } };
  return { jar, document, window };
}

function load(jar) {
  const context = vm.createContext({ document: jar.document, window: jar.window, console });
  vm.runInContext(source + '\n;frontendManager;', context);
  return vm.runInContext('frontendManager', context);
}

test('reads and expires the fm-hide cookie', () => {
  const jar = createJar();
  const fm = load(jar);
  assert.equal(fm.getCookie('fm-hide'), undefined);

  fm.setCookie('fm-hide', '1');
  assert.equal(fm.getCookie('fm-hide'), '1');

  fm.setCookie('fm-hide', '');
  assert.equal(fm.getCookie('fm-hide'), undefined);
});

test('drops a legacy cookie scoped to the current directory', () => {
  const jar = createJar();
  jar.window.location.pathname = '/blog/article/';
  jar.jar.set('fm-hide|/blog/article/', '1');
  const fm = load(jar);

  assert.equal(fm.getCookie('fm-hide'), '1');
  fm.setCookie('fm-hide', '1');
  assert.equal(jar.jar.has('fm-hide|/blog/article/'), false);
  assert.equal(fm.getCookie('fm-hide'), '1');
});

test('does not match a cookie that only ends with the name', () => {
  const jar = createJar();
  jar.jar.set('xfm-hide|/', '1');
  const fm = load(jar);

  assert.equal(fm.getCookie('fm-hide'), undefined);
});
