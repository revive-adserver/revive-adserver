/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+

Client-side validation of the Twig layout's forms (rv-admin-form.js), with
rules as OA_Admin_UI_Component_Form::getClientValidationRules() gives them.
*/
'use strict';

const { test } = require('node:test');
const assert = require('node:assert/strict');
const { load, submit, type, check, errorOf, formMarkup } = require('./helpers/dom');

const rule = (name, type, message, extra = {}) => ({ name, type, format: null, message, dependent: null, ...extra });

async function page(rules, fields) {
    const dom = await load(formMarkup(rules, fields), ['rv-admin-form.js']);
    const doc = dom.window.document;
    return { window: dom.window, doc, form: doc.getElementById('test'), el: (id) => doc.getElementById(id) };
}

test('a required field blocks the submission and shows its message', async () => {
    const { doc, form, el } = await page(
        [rule('name', 'required', 'Name is required')],
        '<input id="name" name="name" class="input">',
    );

    assert.equal(submit(form), true);
    assert.equal(errorOf(el('name')), 'Name is required');
    assert.equal(el('name').getAttribute('aria-invalid'), 'true');
    assert.ok(el('name').classList.contains('input-error'));
    assert.equal(doc.getElementById('errors_test').hidden, false);
    assert.equal(doc.activeElement, el('name'));

    // After the first submission, fields are checked again as they change
    type(el('name'), 'Example');
    assert.equal(errorOf(el('name')), null);
    assert.equal(el('name').hasAttribute('aria-invalid'), false);
    assert.equal(doc.getElementById('errors_test').hidden, true);
    assert.equal(submit(form), false);
});

test('fields are not checked as they change before the first submission', async () => {
    const { form, el } = await page(
        [rule('email', 'email', 'Bad email')],
        '<input id="email" name="email">',
    );

    type(el('email'), 'nope');
    assert.equal(errorOf(el('email')), null);
    assert.equal(submit(form), true);
    assert.equal(errorOf(el('email')), 'Bad email');
});

test('rules other than required accept an empty value', async () => {
    const { form } = await page(
        [rule('email', 'email', 'Bad email'), rule('home', 'url', 'Bad URL'), rule('limit', 'numeric', 'Bad number')],
        '<input id="email" name="email"><input id="home" name="home"><input id="limit" name="limit">',
    );

    assert.equal(submit(form), false);
});

test('each rule type has the legacy semantics', async () => {
    const cases = [
        ['minlength', 3, 'ab', 'abc'],
        ['maxlength', 3, 'abcd', 'abc'],
        ['email', null, 'user@example', 'user@example.com'],
        ['url', null, 'example.com', 'https://example.com'],
        ['numeric', null, '1.5', '15'],
        ['nonzero', null, '0', '1,000'],
        ['decimal', null, '1.2.3', '-1.25'],
        ['min', 5, '4', '5'],
        ['max', 5, '6', '5'],
        ['decimalplaces', 2, '1.234', '1.23'],
        ['unique', ['taken'], 'taken', 'free'],
    ];
    for (const [ruleType, format, bad, good] of cases) {
        const { form, el } = await page([rule('f', ruleType, `${ruleType} failed`, { format })], '<input id="f" name="f">');
        el('f').value = bad;
        assert.equal(submit(form), true, `${ruleType} accepts ${bad}`);
        assert.equal(errorOf(el('f')), `${ruleType} failed`);
        el('f').value = good;
        assert.equal(submit(form), false, `${ruleType} rejects ${good}`);
    }
});

test('compare checks the value against the dependent field', async () => {
    const { form, el } = await page(
        [rule('pwd2', 'compare', 'Not the same', { dependent: ['pwd'] })],
        '<input id="pwd" name="pwd" type="password" value="secret1"><input id="pwd2" name="pwd2" type="password" value="secret2">',
    );

    assert.equal(submit(form), true);
    assert.equal(errorOf(el('pwd2')), 'Not the same');
    type(el('pwd2'), 'secret1');
    assert.equal(errorOf(el('pwd2')), null);
});

test('disabled and hidden fields are not validated', async () => {
    const { form } = await page(
        [rule('off', 'required', 'Off'), rule('gone', 'required', 'Gone'), rule('styled', 'required', 'Styled')],
        '<input id="off" name="off" disabled><div hidden><input id="gone" name="gone"></div><input id="styled" name="styled" style="display: none">',
    );

    assert.equal(submit(form), false);
});

test('a required radio group needs one choice, with the message under its first radio', async () => {
    const { form, el } = await page(
        [rule('mode', 'required', 'Pick a mode')],
        '<label><input type="radio" id="mode_a" name="mode" value="a"> A</label><label><input type="radio" id="mode_b" name="mode" value="b"> B</label>',
    );

    assert.equal(submit(form), true);
    assert.equal(errorOf(el('mode_a')), 'Pick a mode');
    // Under the label, not inside it
    assert.equal(el('mode_a').closest('label').nextElementSibling.getAttribute('data-rv-error-for'), 'mode_a');
    assert.equal(el('mode_a').classList.contains('input-error'), false);

    check(el('mode_b'));
    assert.equal(errorOf(el('mode_a')), null);
});

test('a rule with a condition applies only while the other field has that value', async () => {
    const { form, el } = await page(
        [rule('server', 'required', 'Server is required', { when: { name: 'delivery', value: 'streaming' } })],
        '<input type="radio" id="d_p" name="delivery" value="progressive" checked>'
        + '<input type="radio" id="d_s" name="delivery" value="streaming">'
        + '<input id="server" name="server">',
    );

    assert.equal(submit(form), false);

    check(el('d_s'));
    assert.equal(submit(form), true);
    assert.equal(errorOf(el('server')), 'Server is required');

    // Changing the other field checks the dependent one again
    check(el('d_p'));
    assert.equal(errorOf(el('server')), null);
});

test('a single message per field, the first failing rule', async () => {
    const { form, el } = await page(
        [rule('code', 'minlength', 'Too short', { format: 4 }), rule('code', 'numeric', 'Digits only')],
        '<input id="code" name="code" value="ab">',
    );

    submit(form);
    assert.equal(errorOf(el('code')), 'Too short');
    assert.equal(el('code').getAttribute('aria-describedby'), 'code-error');
});

test('RVForm.validate() returns the first invalid control', async () => {
    const { window, form, el } = await page(
        [rule('a', 'required', 'A'), rule('b', 'required', 'B')],
        '<input id="a" name="a" value="x"><input id="b" name="b">',
    );

    assert.equal(window.RVForm.validate(form), el('b'));
    el('b').value = 'y';
    assert.equal(window.RVForm.validate(form), null);
});

test('forms without rules are left alone', async () => {
    const dom = await load('<form id="plain" data-rv-rules="[]"><input name="x"></form>', ['rv-admin-form.js']);

    assert.equal(submit(dom.window.document.getElementById('plain')), false);
});
