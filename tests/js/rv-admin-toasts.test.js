/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+

The queued messages that go away after a while (rv-admin.js).
*/
'use strict';

const { test } = require('node:test');
const assert = require('node:assert/strict');
const { load } = require('./helpers/dom');

const TOAST = '<div data-rv-toast data-rv-timeout="50"><a href="#">Link</a>'
    + '<button data-rv-dismiss></button></div>';
const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

test('a toast goes away after its timeout', async () => {
    const { window } = await load(TOAST, ['rv-admin.js']);
    assert.ok(window.document.querySelector('[data-rv-toast]'));
    await wait(150);
    assert.equal(window.document.querySelector('[data-rv-toast]'), null);
});

test('a toast stays while it is pointed at or focused', async () => {
    const { window } = await load(TOAST, ['rv-admin.js']);
    const toast = window.document.querySelector('[data-rv-toast]');

    toast.dispatchEvent(new window.MouseEvent('mouseenter'));
    await wait(150);
    assert.ok(toast.isConnected);

    toast.querySelector('a').focus();
    toast.dispatchEvent(new window.MouseEvent('mouseleave'));
    await wait(150);
    assert.ok(toast.isConnected);

    // Moving the focus within the toast does not start the timeout
    toast.querySelector('button').focus();
    await wait(150);
    assert.ok(toast.isConnected);

    toast.querySelector('button').blur();
    await wait(150);
    assert.equal(toast.isConnected, false);
});

test('a toast is closed with its button', async () => {
    const { window } = await load(TOAST, ['rv-admin.js']);
    window.document.querySelector('[data-rv-dismiss]').click();
    assert.equal(window.document.querySelector('[data-rv-toast]'), null);
});
