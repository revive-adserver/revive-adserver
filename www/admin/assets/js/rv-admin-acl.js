/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+

Delivery rules editor (acl-edit.html.twig, acl/rules.html.twig), with no
dependencies. Every change to the rules still posts back to the page; this
only adds:

- the AND/OR joiner takes the colour of its value;
- fields with data-rv-acl-hide-on="op" are hidden and disabled (so not sent)
  while their rule's comparison is op (e.g. the browser version for "is not");
- lists with data-rv-acl-removelist take out the entries of their second
  textarea;
- after a post-back, the rule acted on (added, moved) is scrolled to and
  flashed.
*/
(function () {
    'use strict';

    var form = document.querySelector('form[data-rv-acl]');
    if (!form) { return; }

    var STORE = 'rv-acl-focus';

    /* AND/OR joiners */
    form.querySelectorAll('.rv-joiner select').forEach(function (select) {
        select.addEventListener('change', function () { select.dataset.logical = select.value; });
    });

    /* Fields depending on the comparison of their rule */
    form.querySelectorAll('[data-rv-acl-rule]').forEach(function (card) {
        var comparison = card.querySelector('select[name$="[comparison]"]');
        var dependent = card.querySelectorAll('[data-rv-acl-hide-on]');
        if (!comparison || !dependent.length) { return; }
        var update = function () {
            dependent.forEach(function (el) {
                var hide = comparison.value === el.dataset.rvAclHideOn;
                el.hidden = hide;
                el.querySelectorAll('input, select, textarea').forEach(function (f) { f.disabled = hide; });
            });
        };
        comparison.addEventListener('change', update);
        update();
    });

    /* Lists with entries to remove */
    form.querySelectorAll('[data-rv-acl-removelist]').forEach(function (box) {
        var list = box.querySelector('[data-rv-acl-list]');
        var remove = box.querySelector('[data-rv-acl-remove]');
        var result = box.querySelector('[data-rv-acl-remove-result]');
        box.querySelector('[data-rv-acl-remove-button]').addEventListener('click', function () {
            var entries = list.value.split('\n');
            var removed = [];
            var notRemoved = [];
            remove.value.split('\n').forEach(function (value) {
                if (!value.length) { return; }
                var i = entries.indexOf(value);
                if (i !== -1) {
                    entries.splice(i, 1);
                    removed.push(value);
                } else {
                    notRemoved.push(value);
                }
            });
            list.value = entries.join('\n');

            result.textContent = '';
            [[removed, result.dataset.removed], [notRemoved, result.dataset.notRemoved]].forEach(function (pair) {
                if (!pair[0].length) { return; }
                var title = document.createElement('p');
                title.className = 'font-semibold';
                title.textContent = pair[1];
                var ul = document.createElement('ul');
                ul.className = 'mb-2 list-disc ps-5';
                pair[0].sort().forEach(function (value) {
                    var li = document.createElement('li');
                    li.textContent = value;
                    ul.appendChild(li);
                });
                result.append(title, ul);
            });
        });
    });

    /* Remember the rule acted on, to bring it into view after the post-back */
    form.addEventListener('submit', function (e) {
        var btn = e.submitter;
        var action = btn && btn.dataset.rvAclAction;
        var target = null;
        if (action === 'new') {
            target = 'last';
        } else if (action === 'up' || action === 'down' || action === 'none') {
            var card = btn.closest('[data-rv-acl-rule]');
            var n = card ? parseInt(card.dataset.rvAclRule, 10) : NaN;
            if (!isNaN(n)) {
                target = String(action === 'up' ? n - 1 : (action === 'down' ? n + 1 : n));
            }
        }
        try {
            if (target === null) {
                sessionStorage.removeItem(STORE);
            } else {
                sessionStorage.setItem(STORE, target);
            }
        } catch (err) { /* storage unavailable */ }
    });

    var focus = null;
    try {
        focus = sessionStorage.getItem(STORE);
        sessionStorage.removeItem(STORE);
    } catch (err) { /* storage unavailable */ }
    if (focus !== null) {
        var cards = form.querySelectorAll('[data-rv-acl-rule]');
        var card = 'last' === focus ? cards[cards.length - 1] : form.querySelector('[data-rv-acl-rule="' + focus + '"]');
        if (card) {
            card.scrollIntoView({ block: 'center' });
            card.classList.add('rv-rule-flash');
            var field = card.querySelector('.flex.flex-col input:not([type=hidden]), .flex.flex-col select, .flex.flex-col textarea');
            if ('last' === focus && field) { field.focus({ preventScroll: true }); }
        }
    }
})();
