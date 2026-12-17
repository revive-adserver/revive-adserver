/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+

The banner previews' sizing (rv-admin.js): sandboxed frames report their
content's size through postMessage. Only messages from a sandboxed frame
(origin "null") that is one of the page's autosized previews count.
*/
'use strict';

const { test } = require('node:test');
const assert = require('node:assert/strict');
const { load } = require('./helpers/dom');

async function page() {
    const dom = await load(
        '<iframe id="a" data-revive-preview-autosize width="100" height="50"></iframe>'
        + '<iframe id="b" data-revive-preview-autosize width="100" height="50"></iframe>'
        + '<iframe id="fixed" width="100" height="50"></iframe>',
        ['rv-admin.js'],
    );
    const { window } = dom;
    const frame = (id) => window.document.getElementById(id);
    const send = (source, data, origin = 'null') => window.dispatchEvent(new window.MessageEvent('message', { data, origin, source }));

    return { window, frame, send };
}

const size = (frame) => [frame.width, frame.height].map(String);

test('the frame that reports its size is resized', async () => {
    const { frame, send } = await page();

    send(frame('a').contentWindow, { type: 'revive-banner-preview-size', width: 300.2, height: 250 });

    assert.deepEqual(size(frame('a')), ['301', '250']);
    assert.deepEqual(size(frame('b')), ['100', '50']);
});

test('messages from elsewhere are ignored', async () => {
    const { window, frame, send } = await page();
    const message = { type: 'revive-banner-preview-size', width: 300, height: 250 };

    // Not sandboxed
    send(frame('a').contentWindow, message, 'http://localhost');
    // Not a preview frame, or not a frame at all
    send(frame('fixed').contentWindow, message);
    send(window, message);
    // Other messages
    send(frame('a').contentWindow, { type: 'something-else', width: 300, height: 250 });
    send(frame('a').contentWindow, 'revive-banner-preview-size');

    assert.deepEqual(size(frame('a')), ['100', '50']);
    assert.deepEqual(size(frame('fixed')), ['100', '50']);
});

test('sizes are kept within bounds', async () => {
    const { frame, send } = await page();

    send(frame('a').contentWindow, { type: 'revive-banner-preview-size', width: 5000, height: 'tall' });
    assert.deepEqual(size(frame('a')), ['1200', '50']);

    send(frame('b').contentWindow, { type: 'revive-banner-preview-size', width: 0, height: -10 });
    assert.deepEqual(size(frame('b')), ['100', '50']);
});
