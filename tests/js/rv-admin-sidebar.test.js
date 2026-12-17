/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+

The button that collapses the sidebar to its icons (rv-admin.js).
*/
'use strict';

const { test } = require('node:test');
const assert = require('node:assert/strict');
const { load } = require('./helpers/dom');

test('the sidebar is collapsed and expanded', async () => {
    const { window } = await load(
        '<div class="rv-drawer">'
        + '<button data-rv-sidebar aria-expanded="true" title="Collapse" data-rv-title="Expand"></button>'
        + '<div class="rv-notice"></div></div>',
        ['rv-admin.js'],
    );
    const { document } = window;
    const button = document.querySelector('button');
    const state = () => [
        document.querySelector('.rv-drawer').classList.contains('rv-rail'),
        button.getAttribute('aria-expanded'),
        button.title,
        document.querySelector('.rv-notice').hasAttribute('tabindex'),
    ];

    button.click();
    assert.deepEqual(state(), [true, 'false', 'Expand', true]);

    button.click();
    assert.deepEqual(state(), [false, 'true', 'Collapse', false]);
});
