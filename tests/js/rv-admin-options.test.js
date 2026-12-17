/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+

Options enabled depending on others in the settings and preferences forms
(rv-admin-options.js), with the data-rv-enabled-when lists of
RV\Admin\UI\Form\OptionFormPresenter.
*/
'use strict';

const { test } = require('node:test');
const assert = require('node:assert/strict');
const { load, type, check } = require('./helpers/dom');

const when = (conditions) => JSON.stringify(conditions).replace(/"/g, '&quot;');

async function page(fields) {
    const dom = await load(`<form id="settingsform">${fields}</form>`, ['rv-admin-options.js']);
    return (id) => dom.window.document.getElementById(id);
}

test('a field follows a checkbox', async () => {
    const el = await page(
        '<input type="checkbox" id="enabled" name="enabled">'
        + `<div class="grid"><input id="host" name="host" data-rv-enabled-when="${when([['enabled', 'true']])}"></div>`,
    );

    assert.equal(el('host').disabled, true);
    assert.ok(el('host').closest('.grid').classList.contains('opacity-50'));

    check(el('enabled'));
    assert.equal(el('host').disabled, false);
    assert.equal(el('host').closest('.grid').classList.contains('opacity-50'), false);
});

test('selects compare their selected index and other fields their value', async () => {
    const el = await page(
        '<select id="mode" name="mode"><option>None</option><option>SMTP</option></select>'
        + '<input id="port" name="port" value="25">'
        + `<input id="smtp" name="smtp" data-rv-enabled-when="${when([['mode', '1']])}">`
        + `<input id="tls" name="tls" data-rv-enabled-when="${when([['port', '465']])}">`,
    );

    assert.equal(el('smtp').disabled, true);
    el('mode').selectedIndex = 1;
    const { Event } = el('mode').ownerDocument.defaultView;
    el('mode').dispatchEvent(new Event('change', { bubbles: true }));
    assert.equal(el('smtp').disabled, false);

    assert.equal(el('tls').disabled, true);
    type(el('port'), '465');
    assert.equal(el('tls').disabled, false);
});

test('every condition must hold, and a disabled field disables the ones depending on it', async () => {
    const el = await page(
        '<input type="checkbox" id="a" name="a" checked>'
        + '<input type="checkbox" id="b" name="b">'
        + `<input type="checkbox" id="c" name="c" checked data-rv-enabled-when="${when([['a', 'true'], ['b', 'false']])}">`
        + `<input id="d" name="d" data-rv-enabled-when="${when([['c', '1']])}">`,
    );

    assert.equal(el('c').disabled, false);
    assert.equal(el('d').disabled, false);

    check(el('b'));
    assert.equal(el('c').disabled, true);
    // c is still checked, but disabled
    assert.equal(el('d').disabled, true);
});

test('pages without dependencies or without the form are left alone', async () => {
    const el = await page('<input id="x" name="x">');
    assert.equal(el('x').disabled, false);

    await assert.doesNotReject(load('<p>No form</p>', ['rv-admin-options.js']));
});
