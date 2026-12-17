/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+

Settings and preferences forms of the Twig layout (lib/templates/twig/
options.html.twig), replacing the phpAds_refreshEnabled() script that
OA_Admin_Option wrote for the "depends" of its options:

  [data-rv-enabled-when]  JSON list of [name, value] pairs: the field is
      enabled while every named field is enabled itself and matches the
      value, compared as the legacy script did: to a checkbox's checked
      state ("1" or "true" for checked), a select's selectedIndex or any
      other field's value. Its row is dimmed while disabled.

Fields depending on fields that depend on others are updated in order, as
the page lists them.

Classes written here end up in the generated stylesheet: write them out in full.
*/
(function () {
    'use strict';

    var form = document.getElementById('settingsform');
    if (!form) { return; }

    var fields = Array.prototype.slice.call(form.querySelectorAll('[data-rv-enabled-when]'));
    if (!fields.length) { return; }

    function matches(control, value) {
        if (!control || control.disabled) { return false; }
        if (control.type === 'checkbox') {
            return control.checked === (value === '1' || value === 'true');
        }
        if (control.tagName === 'SELECT') {
            return String(control.selectedIndex) === value;
        }
        return control.value === value;
    }

    function refresh() {
        fields.forEach(function (field) {
            var conditions = JSON.parse(field.getAttribute('data-rv-enabled-when') || '[]');
            var enabled = conditions.every(function (c) {
                return matches(form.elements.namedItem(c[0]), String(c[1]));
            });
            field.disabled = !enabled;
            var row = field.closest('.grid, tr');
            if (row) { row.classList.toggle('opacity-50', !enabled); }
        });
    }

    form.addEventListener('change', refresh);
    form.addEventListener('input', refresh);
    refresh();
}());
