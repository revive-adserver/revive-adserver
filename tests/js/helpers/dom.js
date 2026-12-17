/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+

Loads admin scripts (www/admin/assets/js) into a jsdom page, as the browser
would after parsing the given body.
*/
'use strict';

const fs = require('fs');
const path = require('path');
const { JSDOM } = require('jsdom');

const ASSETS = path.join(__dirname, '..', '..', '..', 'www', 'admin', 'assets', 'js');

/**
 * @param {string} body    The page's <body> markup
 * @param {string[]} scripts File names in www/admin/assets/js, run in order
 * @returns {Promise<JSDOM>}
 */
async function load(body, scripts) {
    const dom = new JSDOM(`<!DOCTYPE html><html><head></head><body>${body}</body></html>`, {
        url: 'http://localhost/www/admin/index.php',
        runScripts: 'outside-only',
        pretendToBeVisual: true,
    });
    const { window } = dom;
    if (window.document.readyState !== 'complete') {
        await new Promise((resolve) => window.addEventListener('load', resolve));
    }

    // jsdom does no layout: elements count as rendered unless they or an
    // ancestor are hidden, which is what the scripts check getClientRects() for
    window.Element.prototype.getClientRects = function () {
        for (let el = this; el; el = el.parentElement) {
            if (el.hidden || window.getComputedStyle(el).display === 'none') {
                return [];
            }
        }
        return [{ width: 1, height: 1 }];
    };
    if (!window.CSS || !window.CSS.escape) {
        window.CSS = Object.assign(window.CSS || {}, {
            escape: (value) => String(value).replace(/[^a-zA-Z0-9_-]/g, (c) => '\\' + c),
        });
    }

    // Run as <script src="assets/js/..."> would: some scripts read their own URL
    for (const script of scripts) {
        const element = window.document.createElement('script');
        element.src = new URL(`/www/admin/assets/js/${script}`, window.location.href).href;
        Object.defineProperty(window.document, 'currentScript', { configurable: true, get: () => element });
        window.eval(fs.readFileSync(path.join(ASSETS, script), 'utf8') + `\n//# sourceURL=${script}`);
        delete window.document.currentScript;
    }

    return dom;
}

/** Dispatches a cancelable submit event; true if a listener prevented it */
function submit(form) {
    const event = new form.ownerDocument.defaultView.Event('submit', { bubbles: true, cancelable: true });
    form.dispatchEvent(event);
    return event.defaultPrevented;
}

/** Sets a control's value as the user would, firing input and change */
function type(control, value) {
    const { Event } = control.ownerDocument.defaultView;
    control.value = value;
    control.dispatchEvent(new Event('input', { bubbles: true }));
    control.dispatchEvent(new Event('change', { bubbles: true }));
}

/** Checks a checkbox or radio as the user would */
function check(control, checked = true) {
    control.checked = checked;
    control.dispatchEvent(new control.ownerDocument.defaultView.Event('change', { bubbles: true }));
}

/** The error message shown under a control, or null when none is */
function errorOf(control) {
    const box = control.form.querySelector(`[data-rv-error-for="${control.id}"]`);
    return box && !box.hidden ? box.textContent : null;
}

/** A form with the rules rv-admin-form.js reads */
function formMarkup(rules, fields, id = 'test') {
    const json = JSON.stringify(rules).replace(/&/g, '&amp;').replace(/"/g, '&quot;');
    return `<div id="errors_${id}" hidden></div><form id="${id}" data-rv-rules="${json}">${fields}</form>`;
}

module.exports = { load, submit, type, check, errorOf, formMarkup };
