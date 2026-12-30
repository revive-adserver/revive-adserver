/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+

The sizes of the zone form (rv-admin-zone.js), which depend on the type of
the zone, with the data-rv-sizes and data-rv-fixed-size of zone-edit.php.
*/
'use strict';

const { test } = require('node:test');
const assert = require('node:assert/strict');
const { load, type, check } = require('./helpers/dom');

const attr = (value) => JSON.stringify(value).replace(/"/g, '&quot;');
const STANDARD = [['468x60', 'Full'], ['300x250', 'Rectangle'], ['-', 'Custom']];
const OWN = [['300x250', 'Medium'], ['-1x90', 'Any width']];

async function page(checked = 'banner', width = '468', height = '60') {
    const radio = (id, extra = '') => `<input type="radio" name="delivery" id="${id}" value="${id}" ${extra}${id === checked ? ' checked' : ''}>`;
    const options = (checked === 'own' ? OWN : STANDARD).map(([value, label]) => `<option value="${value}"${value === `${width}x${height}` ? ' selected' : ''}>${label}</option>`).join('');
    const dom = await load(
        `<div id="warning_change_zone_size" hidden></div><span id="rv-zone-size" data-rv-zone-width="${width}" data-rv-zone-height="${height}"></span>
        <form id="zoneform">
        ${radio('banner')}${radio('own', `data-rv-sizes="${attr(OWN)}"`)}${radio('text', 'data-rv-fixed-size=""')}${radio('fixed', 'data-rv-fixed-size="300x250"')}
        <div class="flex"><label><input type="radio" name="sizetype" id="size-d" value="default" checked></label>
        <select name="size" id="size" data-rv-standard-sizes="${attr(STANDARD)}">${options}</select></div>
        <div class="flex" id="custom"><label><input type="radio" name="sizetype" id="size-c" value="custom"></label>
        <input name="width" id="width" value="${width}"><input name="height" id="height" value="${height}"></div>
        </form>`,
        ['rv-admin-zone.js'],
    );
    const el = (id) => dom.window.document.getElementById(id);
    return { el, size: () => [el('size').value, el('width').value, el('height').value], options: () => Array.from(el('size').options, (o) => o.value) };
}

test('a type with its own sizes replaces the standard ones', async () => {
    const { el, size, options } = await page();
    check(el('own'));
    assert.deepEqual(options(), ['300x250', '-1x90']);
    assert.deepEqual(size(), ['300x250', '300', '250']);
    assert.equal(el('custom').hidden, true);
    assert.equal(el('warning_change_zone_size').hidden, false);

    type(el('size'), '-1x90');
    assert.deepEqual(size(), ['-1x90', '*', '90']);

    // Not a standard size: it becomes a custom one
    check(el('banner'));
    assert.deepEqual(options(), ['468x60', '300x250', '-']);
    assert.deepEqual(size(), ['-', '*', '90']);
    assert.equal(el('size-c').checked, true);
    assert.equal(el('custom').hidden, false);
});

test('custom sizes are hidden from the start for a type with its own', async () => {
    const { el, size } = await page('own', '300', '250');
    assert.equal(el('custom').hidden, true);
    assert.deepEqual(size(), ['300x250', '300', '250']);
});

test('a fixed size is shown and can not be changed', async () => {
    const { el, size } = await page();
    check(el('fixed'));
    assert.deepEqual(size(), ['300x250', '300', '250']);
    assert.equal(el('size').disabled, true);
    assert.equal(el('width').disabled, true);

    check(el('banner'));
    assert.equal(el('size').disabled, false);
});

test('types without a size leave the fields as they are', async () => {
    const { el, size } = await page();
    check(el('size-c'));
    check(el('text'));
    assert.equal(el('size').disabled, true);
    check(el('banner'));
    assert.deepEqual(size(), ['468x60', '468', '60']);
    assert.equal(el('size-c').checked, true);
});
