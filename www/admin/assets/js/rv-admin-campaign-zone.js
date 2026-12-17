/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+

Linking zones to a campaign (campaign-zone.html.twig), replacing the jQuery
of admin/campaign-zone.html with the same requests:

- each panel ("available", "linked") loads from campaign-zone-zones.php
  (clientid, campaignid, status, text), or from its pager links, and is
  searched as you type;
- a website checkbox selects its zones; "Select / Unselect All" selects the
  page, then offers to select all the matching zones (allSelected);
- Link / Unlink post the checked names to campaign-zone-link.php, which
  returns both panels, the result and a new CSRF token; then the priority
  engine runs if it updates instantly.

A response without a panel (the session ended: login page) reloads the page.
*/
(function () {
    'use strict';

    var root = document.getElementById('rv-campaign-zone');
    if (!root) { return; }

    var $$ = function (sel, el) { return Array.prototype.slice.call((el || document).querySelectorAll(sel)); };
    var $ = function (sel, el) { return (el || document).querySelector(sel); };
    var strings = JSON.parse(document.getElementById('rv-campaign-zone-strings').textContent);
    var panels = ['available', 'linked'];
    var allSelected = { available: false, linked: false };
    var pages = { available: '', linked: '' };
    var requests = { available: 0, linked: 0 };

    var search = function (panel) { return $('[data-rv-zone-search="' + panel + '"]').value.trim(); };
    var container = function (panel) { return $('[data-rv-zone-container="' + panel + '"]'); };
    var loading = function (panel, on) { $('[data-rv-zone-loading="' + panel + '"]').hidden = !on; };
    var showError = function (on) { $('[data-rv-zone-error]').hidden = !on; };

    function parse(html) {
        return new DOMParser().parseFromString(html, 'text/html');
    }

    // Puts a panel from a response in place; false when the response has none
    function update(doc, panel) {
        var fresh = $('[data-rv-zone-panel="' + panel + '"]', doc);
        if (!fresh) { return false; }
        var box = container(panel);
        box.replaceChildren(document.importNode(fresh, true));
        var el = box.firstElementChild;
        pages[panel] = el.getAttribute('data-rv-page') || '';
        $('[data-rv-zone-counts="' + panel + '"]').textContent =
            (panel === 'linked' ? strings.linked : strings.available) + ': ' + el.getAttribute('data-rv-total') +
            ' · ' + strings.showing + ': ' + el.getAttribute('data-rv-showing');
        allSelected[panel] = false;
        refresh(panel);
        // Just linked or unlinked rows fade back to normal
        var fresh2 = $$('[data-rv-zone-just-linked]', box);
        if (fresh2.length) {
            setTimeout(function () { fresh2.forEach(function (tr) { tr.classList.remove('bg-success/10'); }); }, 2000);
        }
        return true;
    }

    function load(panel, url) {
        var id = ++requests[panel];
        url = url || 'campaign-zone-zones.php?' + new URLSearchParams({
            clientid: root.getAttribute('data-rv-advertiser'),
            campaignid: root.getAttribute('data-rv-campaign'),
            status: panel,
            text: search(panel)
        });
        loading(panel, true);
        showError(false);
        fetch(url, { credentials: 'same-origin', cache: 'no-store' })
            .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.text(); })
            .then(function (html) {
                if (id !== requests[panel]) { return; }
                if (!update(parse(html), panel)) { window.location.reload(); }
            })
            .catch(function () { showError(true); })
            .then(function () { if (id === requests[panel]) { loading(panel, false); } });
    }

    // Checkbox states, the select-all notice and the buttons of a panel
    function refresh(panel) {
        var box = container(panel);
        var zones = $$('input[data-rv-zone-of]', box);
        var checked = zones.filter(function (c) { return c.checked; });

        $$('input[data-rv-zone-website]', box).forEach(function (site) {
            var own = zones.filter(function (c) { return c.getAttribute('data-rv-zone-of') === site.getAttribute('data-rv-zone-website'); });
            var n = own.filter(function (c) { return c.checked; }).length;
            site.checked = own.length > 0 && n === own.length;
            site.indeterminate = n > 0 && n < own.length;
        });
        zones.forEach(function (c) { c.closest('tr').classList.toggle('bg-primary/5', c.checked); });

        var all = $('[data-rv-zone-all]', box);
        if (all) {
            all.checked = zones.length > 0 && checked.length === zones.length;
            all.indeterminate = checked.length > 0 && checked.length < zones.length;
        }

        var notice = $('[data-rv-zone-select-matching]', box);
        if (notice) {
            var pageSelected = all && all.checked;
            if (!pageSelected) { allSelected[panel] = false; }
            notice.hidden = !pageSelected;
            $('[data-rv-zone-page-selected]', notice).hidden = allSelected[panel];
            $('[data-rv-zone-all-selected]', notice).hidden = !allSelected[panel];
        }

        var count = allSelected[panel] ? box.firstElementChild.getAttribute('data-rv-matching') : checked.length;
        $('[data-rv-zone-selected="' + panel + '"]').textContent = count > 0 ? count + ' ✓' : '';
        $('[data-rv-zone-action="' + (panel === 'available' ? 'link' : 'unlink') + '"]').disabled = checked.length === 0;
    }

    panels.forEach(function (panel) {
        var box = container(panel);

        box.addEventListener('change', function (e) {
            var input = e.target;
            if (input.hasAttribute('data-rv-zone-all')) {
                $$('input[data-rv-zone-of]', box).forEach(function (c) { c.checked = input.checked; });
            } else if (input.hasAttribute('data-rv-zone-website')) {
                $$('input[data-rv-zone-of="' + input.getAttribute('data-rv-zone-website') + '"]', box)
                    .forEach(function (c) { c.checked = input.checked; });
            }
            refresh(panel);
        });

        box.addEventListener('click', function (e) {
            var page = e.target.closest('.rv-pager a[href]');
            if (page) {
                e.preventDefault();
                load(panel, page.getAttribute('href'));
            } else if (e.target.closest('[data-rv-zone-select-matching-link]')) {
                allSelected[panel] = true;
                refresh(panel);
            } else if (e.target.closest('[data-rv-zone-clear-selection]')) {
                $$('input[type=checkbox]', box).forEach(function (c) { c.checked = false; });
                refresh(panel);
            }
        });

        var timer;
        $('[data-rv-zone-search="' + panel + '"]').addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(function () { load(panel); }, 500);
        });

        load(panel);
    });

    $$('[data-rv-zone-action]').forEach(function (button) {
        button.addEventListener('click', function () {
            var action = button.getAttribute('data-rv-zone-action');
            var from = action === 'link' ? 'available' : 'linked';
            var other = action === 'link' ? 'linked' : 'available';
            var searches = { available: search('available'), linked: search('linked') };

            // The other panel's search is cleared unless it is the same, as before
            if (searches[other] !== '' && searches[other] !== searches[from]) {
                searches[other] = '';
                $('[data-rv-zone-search="' + other + '"]').value = '';
            }

            var data = new URLSearchParams();
            data.append('token', root.getAttribute('data-rv-token'));
            data.append('clientid', root.getAttribute('data-rv-advertiser'));
            data.append('campaignid', root.getAttribute('data-rv-campaign'));
            data.append('text-linked', searches.linked);
            data.append('text-available', searches.available);
            data.append('action', action);
            $$('input[type=checkbox][name]:checked', container(from)).forEach(function (c) { data.append('ids[]', c.name); });
            data.append('allSelected', allSelected[from] ? 'true' : 'false');
            data.append('page-linked', pages.linked);
            data.append('page-available', pages.available);

            $$('[data-rv-zone-action]').forEach(function (b) { b.disabled = true; });
            button.setAttribute('aria-busy', 'true');
            panels.forEach(function (p) { requests[p]++; loading(p, true); });
            showError(false);
            $('[data-rv-zone-result]').hidden = true;

            fetch('campaign-zone-link.php', { method: 'POST', body: data, credentials: 'same-origin', cache: 'no-store' })
                .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.text(); })
                .then(function (html) {
                    var doc = parse(html);
                    if (!update(doc, 'available') || !update(doc, 'linked')) { window.location.reload(); return; }
                    var token = $('[data-rv-zone-token]', doc);
                    if (token) { root.setAttribute('data-rv-token', token.value); }
                    var result = $('[data-rv-zone-result-text]', doc);
                    if (result && result.hasAttribute('data-rv-zone-failed')) {
                        showError(true);
                    } else if (result && result.textContent) {
                        var box = $('[data-rv-zone-result]');
                        box.textContent = result.textContent;
                        box.hidden = false;
                        setTimeout(function () { box.hidden = true; }, 5000);
                    }
                    var mpe = root.getAttribute('data-rv-mpe');
                    if (mpe) { fetch(mpe, { credentials: 'same-origin' }).catch(function () {}); }
                })
                .catch(function () { showError(true); panels.forEach(function (p) { refresh(p); }); })
                .then(function () {
                    button.removeAttribute('aria-busy');
                    panels.forEach(function (p) { loading(p, false); });
                });
        });
    });
}());
