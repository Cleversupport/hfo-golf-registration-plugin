const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const code = fs.readFileSync(require('node:path').join(__dirname, '../hfo-golf-registration/assets/js/hfo-golf-registration-recaptcha-submit.js'), 'utf8');
function setup(captcha, validate) {
  let listener, timer, submitted = 0, errors = 0;
  const tokenField = {value: 'old'};
  const submitButton = {disabled: false};
  const form = {
    getAttribute: name => name.endsWith('key') ? 'test-key' : 'test-action',
    addEventListener: (name, fn) => { listener = fn; }
  };
  const window = {
    grecaptcha: captcha,
    setTimeout: fn => { timer = fn; return 1; },
    clearTimeout: () => { timer = null; },
    HTMLFormElement: {prototype: {submit: function () { submitted++; assert.equal(this, form); }}}
  };
  vm.runInNewContext(code, {window, Promise});
  window.HFOGolfRecaptcha.bind(form, {tokenField, submitButton, validate, onError: () => errors++});
  return {
    submit: () => { let prevented = false; listener({preventDefault: () => { prevented = true; }}); assert.ok(prevented); },
    timeout: () => timer(),
    tokenField, submitButton,
    counts: () => ({submitted, errors})
  };
}
const flush = () => new Promise(resolve => setImmediate(resolve));
test('fresh token, duplicate submit blocked during verification and after success', async () => {
  let resolve, calls = 0;
  const u = setup({ready: fn => fn(), execute: () => { calls++; return new Promise(r => {resolve = r;}); }});
  u.submit(); u.submit();
  assert.equal(calls, 1); assert.equal(u.tokenField.value, ''); assert.ok(u.submitButton.disabled);
  resolve('fresh'); await flush();
  u.submit();
  assert.equal(u.tokenField.value, 'fresh'); assert.deepEqual(u.counts(), {submitted: 1, errors: 0});
});
test('missing API blocks submission', () => {
  const u = setup(undefined); u.submit();
  assert.deepEqual(u.counts(), {submitted: 0, errors: 1});
  assert.equal(u.tokenField.value, '');
});
test('rejection and retry', async () => {
  let calls = 0;
  const u = setup({ready: fn => fn(), execute: () => ++calls === 1 ? Promise.reject(Error()) : Promise.resolve('fresh')});
  u.submit(); await flush(); assert.equal(u.submitButton.disabled, false);
  u.submit(); await flush(); assert.deepEqual(u.counts(), {submitted: 1, errors: 1});
});
test('timeout ignores late token and enables retry', async () => {
  let resolve;
  const u = setup({ready: fn => fn(), execute: () => new Promise(r => {resolve = r;})});
  u.submit(); u.timeout(); resolve('late'); await flush();
  assert.equal(u.tokenField.value, ''); assert.equal(u.submitButton.disabled, false);
  assert.deepEqual(u.counts(), {submitted: 0, errors: 1});
});
test('synchronous exception is handled', () => {
  const u = setup({ready: () => {throw Error();}, execute: () => {}});
  u.submit(); assert.deepEqual(u.counts(), {submitted: 0, errors: 1}); assert.equal(u.submitButton.disabled, false);
});
test('validation preserves normal form behavior', () => {
  const u = setup({ready: () => {throw Error('unexpected');}, execute: () => {}}, () => false);
  u.submit(); assert.deepEqual(u.counts(), {submitted: 0, errors: 0});
});
test('empty token is rejected', async () => {
  const u = setup({ready: fn => fn(), execute: () => Promise.resolve('')});
  u.submit(); await flush(); assert.deepEqual(u.counts(), {submitted: 0, errors: 1});
});
