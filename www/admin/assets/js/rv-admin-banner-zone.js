/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+

Linked Zones tab of a banner (banner-zone.html.twig), replacing the legacy
toggleAffiliate(), toggleZones() and toggleAllZones():

  [data-rv-tree-all]       checks or clears every zone
  [data-rv-tree-parent=X]  checks or clears the zones of website X, and
                           shows whether all, some or none are checked
  [data-rv-tree-child=X]   a zone of website X
*/
(function () {
    'use strict';

    var form = document.querySelector('form[data-rv-zone-tree]');
    if (!form) { return; }

    var $$ = function (sel) { return Array.prototype.slice.call(form.querySelectorAll(sel)); };
    var all = form.querySelector('[data-rv-tree-all]');
    var children = $$('[data-rv-tree-child]');
    var parents = $$('[data-rv-tree-parent]');

    var mark = function (box, list) {
        var n = list.filter(function (c) { return c.checked; }).length;
        box.checked = list.length > 0 && n === list.length;
        box.indeterminate = n > 0 && n < list.length;
    };
    var childrenOf = function (parent) {
        var id = parent.getAttribute('data-rv-tree-parent');
        return children.filter(function (c) { return c.getAttribute('data-rv-tree-child') === id; });
    };
    var update = function () {
        parents.forEach(function (p) { mark(p, childrenOf(p)); });
        if (all) { mark(all, children); }
        children.forEach(function (c) { c.closest('tr').classList.toggle('bg-primary/5', c.checked); });
    };

    form.addEventListener('change', function (e) {
        var box = e.target;
        if (box === all) {
            children.forEach(function (c) { c.checked = all.checked; });
        } else if (box.hasAttribute('data-rv-tree-parent')) {
            childrenOf(box).forEach(function (c) { c.checked = box.checked; });
        }
        update();
    });

    update();
}());
