/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+

Tracker variables (tracker-variables.html.twig), as the legacy
m3_updateVariableMethod, m3_updateVisibility and m3_setRadioCheckbox:
  - the code fields only apply to the custom variable method;
  - the website list only to "Some websites";
  - one variable at most is unique, and its window only shows while it is.
*/
(function () {
    'use strict';

    var form = document.querySelector('form[data-rv-tracker-variables]');
    if (!form) { return; }
    var all = function (sel) { return Array.prototype.slice.call(form.querySelectorAll(sel)); };

    var method = form.querySelector('#variablemethod');
    var updateMethod = function () {
        all('[data-rv-custom-code]').forEach(function (el) { el.hidden = method.value !== 'custom'; });
    };

    var updateVisibility = function () {
        all('[data-rv-visibility-some]').forEach(function (el) {
            var select = document.getElementById(el.getAttribute('data-rv-visibility-some'));
            el.hidden = !select || select.value !== 'some';
        });
    };

    var updateUnique = function (changed) {
        var boxes = all('input[data-rv-unique]');
        if (changed && changed.checked) {
            boxes.forEach(function (b) { if (b !== changed) { b.checked = false; } });
        }
        all('[data-rv-unique-window]').forEach(function (el) {
            var box = document.getElementById(el.getAttribute('data-rv-unique-window'));
            el.hidden = !box || !box.checked;
        });
    };

    form.addEventListener('change', function (e) {
        if (e.target === method) { updateMethod(); }
        if (e.target.hasAttribute('data-rv-visibility')) { updateVisibility(); }
        if (e.target.hasAttribute('data-rv-unique')) { updateUnique(e.target); }
    });

    if (method) { updateMethod(); }
    updateVisibility();
    updateUnique(null);
}());
