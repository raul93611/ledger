// ============================================================
// Unit test — Install app (Android home screen), the top-bar button logic
// in assets/js/app.js.
//
// Run on the host (Node 22):
//   node --test "tests/*.test.js"
//
// Loads app.js into a sandbox with a stub window: matchMedia answers from a
// fixed device profile, the install button is a plain object, and
// beforeinstallprompt / appinstalled are fired by hand.
// ============================================================
const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const CODE = fs.readFileSync(path.join(__dirname, '../assets/js/app.js'), 'utf8');

const PHONE      = { phone: true,  standalone: false };
const DESKTOP    = { phone: false, standalone: false };
const STANDALONE = { phone: true,  standalone: true };

// Runs app.js in a stub page. `device` decides the media queries; `button`
// false leaves the install button out of the page (as on login.php).
function page(device, { button = true } = {}) {
  const listeners = {};
  const on = (map) => (type, fn) => { (map[type] ||= []).push(fn); };
  const btnListeners = {};
  const btn = button ? { hidden: true, addEventListener: on(btnListeners) } : null;
  const errors = [];

  const ctx = {
    console: { ...console, error: (...a) => errors.push(a) },
    document: {
      createElement: () => ({ textContent: '', innerHTML: '' }),
      getElementById: (id) => (id === 'install-btn' ? btn : null),
      documentElement: {},
    },
    getComputedStyle: () => ({ getPropertyValue: () => '' }),
    addEventListener: on(listeners),
    matchMedia: (q) => ({
      matches: q.includes('display-mode: standalone') ? device.standalone
             : q.includes('max-width: 767.98px') && q.includes('pointer: coarse') ? device.phone
             : false,
    }),
  };
  ctx.window = ctx;
  vm.createContext(ctx);
  vm.runInContext(CODE + '\n;this.__h = { installButtonVisible };', ctx);

  const fire = (type, ev = {}) => (listeners[type] || []).forEach((fn) => fn(ev));
  const click = async () => { for (const fn of btnListeners.click || []) await fn({}); };
  return { btn, fire, click, errors, h: ctx.__h };
}

// A stand-in for Chrome's BeforeInstallPromptEvent.
function promptEvent(outcome = 'accepted') {
  const ev = { prevented: false, prompted: 0 };
  ev.preventDefault = () => { ev.prevented = true; };
  ev.prompt = () => { ev.prompted++; return Promise.resolve(); };
  ev.userChoice = Promise.resolve({ outcome });
  return ev;
}

test('visibility rule: shown only with a stored prompt, on a phone, outside standalone', () => {
  const { installButtonVisible } = page(PHONE).h;
  assert.equal(installButtonVisible(true,  true,  false), true);
  assert.equal(installButtonVisible(false, true,  false), false);
  assert.equal(installButtonVisible(true,  false, false), false);
  assert.equal(installButtonVisible(true,  true,  true),  false);
});

test('1. phone: icon appears once Chrome fires beforeinstallprompt (mini-infobar suppressed)', () => {
  const p = page(PHONE);
  assert.equal(p.btn.hidden, true, 'hidden before Chrome offers install');
  const ev = promptEvent();
  p.fire('beforeinstallprompt', ev);
  assert.equal(ev.prevented, true);
  assert.equal(p.btn.hidden, false);
});

test('2. tapping the icon opens Chrome\'s native install dialog', async () => {
  const p = page(PHONE);
  const ev = promptEvent();
  p.fire('beforeinstallprompt', ev);
  await p.click();
  assert.equal(ev.prompted, 1);
});

test('3. accepting: appinstalled hides the icon', async () => {
  const p = page(PHONE);
  p.fire('beforeinstallprompt', promptEvent('accepted'));
  await p.click();
  p.fire('appinstalled');
  assert.equal(p.btn.hidden, true);
});

test('5. inside the installed app (standalone) the icon never shows', () => {
  const p = page(STANDALONE);
  p.fire('beforeinstallprompt', promptEvent());
  assert.equal(p.btn.hidden, true);
});

test('6. cancelling: no error, icon hidden until Chrome offers again, then usable', async () => {
  const p = page(PHONE);
  const first = promptEvent('dismissed');
  p.fire('beforeinstallprompt', first);
  await p.click();
  assert.equal(p.btn.hidden, true, 'used event cannot be replayed');
  await p.click();
  assert.equal(first.prompted, 1, 'a stale tap does not re-prompt');
  const second = promptEvent();
  p.fire('beforeinstallprompt', second);
  assert.equal(p.btn.hidden, false);
  await p.click();
  assert.equal(second.prompted, 1);
  assert.deepEqual(p.errors, []);
});

test('6. a rejected prompt() does not throw out of the click handler', async () => {
  const p = page(PHONE);
  const ev = promptEvent();
  ev.prompt = () => Promise.reject(new Error('NotAllowedError'));
  ev.userChoice = new Promise(() => {});
  p.fire('beforeinstallprompt', ev);
  await assert.doesNotReject(p.click());
  assert.equal(p.btn.hidden, true);
});

test('7. desktop Chrome: icon never shows and Chrome keeps its own install UI', () => {
  const p = page(DESKTOP);
  const ev = promptEvent();
  p.fire('beforeinstallprompt', ev);
  assert.equal(p.btn.hidden, true);
  assert.equal(ev.prevented, false);
});

test('7. Chrome never offers install: icon stays hidden', () => {
  const p = page(PHONE);
  assert.equal(p.btn.hidden, true);
});

test('8. page without the button (login): events are ignored without errors', () => {
  const p = page(PHONE, { button: false });
  const ev = promptEvent();
  assert.doesNotThrow(() => p.fire('beforeinstallprompt', ev));
  assert.doesNotThrow(() => p.fire('appinstalled'));
  assert.equal(ev.prevented, false);
});

test('7. browsers without matchMedia / addEventListener: app.js loads without throwing', () => {
  const ctx = {
    console,
    document: { createElement: () => ({}), getElementById: () => null, documentElement: {} },
    getComputedStyle: () => ({ getPropertyValue: () => '' }),
  };
  ctx.window = ctx;
  vm.createContext(ctx);
  assert.doesNotThrow(() => vm.runInContext(CODE, ctx));
});
