/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+

Adding and editing the users of an account in the Twig layout
(user-start.html.twig, user-edit.html.twig), replacing the jQuery
autocomplete of admin/user-link-start.html and the permission cascade
scripts of the *-user.php pages.

  [data-rv-user-search]  username field: suggestions from user-search.php
                         ("id|email|username" lines) in its <datalist>;
                         with data-rv-user-search-email the email is used
  [data-rv-requires]     submit button disabled, and the hint shown, while
                         the field with that id is empty
  [data-rv-depends-on]   checkbox disabled and cleared while the one with
                         that id is not checked
*/
(function () {
    'use strict';

    var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

    $$('[data-rv-user-search]').forEach(function (input) {
        var list = document.getElementById(input.getAttribute('list'));
        var url = input.getAttribute('data-rv-user-search');
        var byEmail = input.hasAttribute('data-rv-user-search-email');
        var timer, last = '';

        input.addEventListener('input', function () {
            clearTimeout(timer);
            var q = input.value.trim();
            if (q === last) { return; }
            last = q;
            if (!q) { list.replaceChildren(); return; }
            timer = setTimeout(function () {
                fetch(url + '?q=' + encodeURIComponent(q) + '&limit=10', { credentials: 'same-origin' })
                    .then(function (r) { return r.ok ? r.text() : ''; })
                    .then(function (text) {
                        if (input.value.trim() !== q) { return; }
                        // The script escapes the values for HTML
                        var decode = function (s) { return new DOMParser().parseFromString(s, 'text/html').documentElement.textContent; };
                        var options = text.split('\n').filter(Boolean).map(function (line) {
                            var row = line.split('|').map(decode);
                            var option = document.createElement('option');
                            option.value = byEmail ? row[1] : row[2];
                            if (!byEmail && row[1]) { option.label = row[2] + ' [' + row[1] + ']'; }
                            return option;
                        });
                        list.replaceChildren.apply(list, options);
                    })
                    .catch(function () {});
            }, 200);
        });
    });

    $$('[data-rv-requires]').forEach(function (button) {
        var field = document.getElementById(button.getAttribute('data-rv-requires'));
        var hint = document.getElementById('link-user-hint');
        if (!field) { return; }
        var update = function () {
            var empty = field.value.trim() === '';
            button.disabled = empty;
            if (hint) { hint.style.visibility = empty ? '' : 'hidden'; }
        };
        field.addEventListener('input', update);
        field.addEventListener('change', update);
        update();
    });

    $$('[data-rv-depends-on]').forEach(function (box) {
        var parent = document.getElementById(box.getAttribute('data-rv-depends-on'));
        if (!parent || parent.disabled) { return; }
        var update = function () {
            box.disabled = !parent.checked;
            if (!parent.checked) { box.checked = false; }
        };
        parent.addEventListener('change', update);
        update();
    });
}());
