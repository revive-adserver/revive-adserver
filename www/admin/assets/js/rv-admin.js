/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+

Behaviour for the Twig admin layout (lib/templates/twig/layout).
Plain JavaScript, no dependencies. It shares nothing with the legacy
(Smarty) layout's scripts: the hooks the legacy layout ran through xajax and
its own scripts are read from data-rv-* attributes on <body>.

Classes written here end up in the generated stylesheet (see
scripts/admin-css/rv-admin.css): write them out in full.
*/
(function () {
    'use strict';

    var body = document.body;
    var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

    // Some language strings carry a literal "\n" meant for a JS string literal
    var question = function (el) { return el.getAttribute('data-rv-confirm').replace(/\\n/g, '\n'); };
    var warnBeforeDelete = function () { return body.hasAttribute('data-rv-warn-delete'); };

    /* Dropdowns (<details data-rv-dropdown>): one open at a time, closed by an
       outside click or Escape; a search field inside gets the focus */
    var dropdowns = $$('details[data-rv-dropdown]');
    var closeDropdowns = function (except) {
        dropdowns.forEach(function (dd) { if (dd !== except) { dd.open = false; } });
    };
    /* A menu that opens past the edge of a narrow window (a breadcrumb's switcher
       on a phone) is moved back in, with a small margin */
    var keepInWindow = function (dd) {
        var menu = dd.querySelector('.dropdown-content');
        if (!menu) { return; }
        menu.style.translate = '';
        var rect = menu.getBoundingClientRect();
        var margin = 8;
        var width = document.documentElement.clientWidth;
        var shift = 0;
        if (rect.right > width - margin) { shift = width - margin - rect.right; }
        if (rect.left + shift < margin) { shift = margin - rect.left; }
        if (shift) { menu.style.translate = shift + 'px 0'; }
    };
    dropdowns.forEach(function (dd) {
        dd.addEventListener('toggle', function () {
            if (!dd.open) { return; }
            closeDropdowns(dd);
            keepInWindow(dd);
            var search = dd.querySelector('[data-rv-account-search], [data-rv-filter-list]');
            if (search) { search.focus(); }
        });
    });

    document.addEventListener('click', function (e) {
        closeDropdowns(e.target.closest('details[data-rv-dropdown]'));

        var dismiss = e.target.closest('[data-rv-dismiss]');
        if (dismiss) { (dismiss.closest('[data-rv-toast]') || dismiss.closest('[role=status], [role=alert], .alert')).remove(); }
    });

    /* Section tabs scroll sideways when they don't fit (phones): the current one is
       brought into view, without moving the page */
    $$('.tabs.overflow-x-auto').forEach(function (tabs) {
        var active = tabs.querySelector('.tab-active');
        if (active && tabs.scrollWidth > tabs.clientWidth) {
            var start = active.getBoundingClientRect().left - tabs.getBoundingClientRect().left + tabs.scrollLeft;
            tabs.scrollLeft = start - (tabs.clientWidth - active.offsetWidth) / 2;
        }
    });

    /* The menu of small screens opens under the top bar, which a custom header
       pushes down until the page is scrolled; wide screens show no open menu */
    var nav = document.getElementById('rv-nav');
    if (nav) {
        nav.addEventListener('change', function () {
            var bar = document.querySelector('.rv-topbar');
            if (nav.checked && bar) {
                nav.parentNode.style.setProperty('--rv-nav-top', bar.getBoundingClientRect().bottom + 'px');
            }
        });
        window.matchMedia('(min-width: 64rem)').addEventListener('change', function () {
            nav.checked = false;
            nav.parentNode.style.removeProperty('--rv-nav-top');
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            var open = dropdowns.filter(function (dd) { return dd.open; });
            closeDropdowns(null);
            if (open.length) { open[0].querySelector('summary').focus(); }
            if (nav) { nav.checked = false; }
        }
        var tag = document.activeElement && document.activeElement.tagName;
        if (e.key === '/' && !e.ctrlKey && !e.metaKey && !e.altKey && !/INPUT|TEXTAREA|SELECT/.test(tag)) {
            var search = document.querySelector('[data-rv-search] input');
            if (search && search.offsetParent !== null) { e.preventDefault(); search.focus(); }
        }
    });

    /* Inventory search: the admin-search.php pop-up, as the legacy search_window() */
    $$('form[data-rv-search]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var url = form.action + '?keyword=' + encodeURIComponent(form.elements.keyword.value) + '&compact=t';
            var win = window.open(url, 'Search', 'width=800,height=600,scrollbars=yes,resizable=yes');
            if (win) { win.focus(); } else { window.location = url; }
        });
    });

    /* Links opening a sized pop-up (data-rv-popup="width=…,height=…"), as the legacy openWindow() */
    document.addEventListener('click', function (e) {
        var link = e.target.closest('a[data-rv-popup]');
        if (!link) { return; }
        var win = window.open(link.href, '', 'status=no,scrollbars=no,resizable=no,' + link.getAttribute('data-rv-popup'));
        if (win) { e.preventDefault(); win.focus(); }
    });

    /* Banner previews (MAX_bannerPreview()): the sandboxed frames of banners
       without a size (data-revive-preview-autosize) fit their content, whose
       size banner-preview.php reports through postMessage, as the legacy
       ox.bannerpreview.js. Only the frame that sent the message is resized,
       within bounds; the banner-htmlpreview.php pop-up
       (data-rv-preview-popup) grows to fit the frame. */
    window.addEventListener('message', function (event) {
        var data = event.data;
        if (event.origin !== 'null' || !data || data.type !== 'revive-banner-preview-size') { return; }
        var frame = $$('iframe[data-revive-preview-autosize]').filter(function (f) { return f.contentWindow === event.source; })[0];
        if (!frame) { return; }
        var clamp = function (value) {
            value = Math.ceil(Number(value));
            return isFinite(value) && value >= 1 ? Math.min(value, 1200) : null;
        };
        var width = clamp(data.width), height = clamp(data.height);
        if (width !== null) { frame.width = width; }
        if (height !== null) { frame.height = height; }
        if (window.opener && body.hasAttribute('data-rv-preview-popup')) {
            // Frames can report several sizes in a row: aim at an absolute size,
            // the browser chrome around the page staying the same
            var root = document.documentElement;
            var targetWidth = root.scrollWidth + (window.outerWidth - window.innerWidth);
            var targetHeight = root.scrollHeight + (window.outerHeight - window.innerHeight);
            if (targetWidth > window.outerWidth || targetHeight > window.outerHeight) {
                try {
                    window.resizeTo(Math.max(targetWidth, window.outerWidth), Math.max(targetHeight, window.outerHeight));
                } catch (e) { /* Not resizable, e.g. opened as a tab */ }
            }
        }
    });

    /* Pages that go on to another while showing they are busy
       (data-rv-redirect="url"), like the update check */
    var redirect = document.querySelector('[data-rv-redirect]');
    if (redirect) { window.location.replace(redirect.getAttribute('data-rv-redirect')); }

    /* Switches that are links (data-rv-href), like "Hide inactive" on lists
       and statistics: switching one opens its link */
    document.addEventListener('change', function (e) {
        var input = e.target.closest ? e.target.closest('input[data-rv-href]') : null;
        if (input) { window.location.href = input.getAttribute('data-rv-href'); }
    });

    /* Theme buttons of the user menu and the standalone pages: light, dark or
       the system's (the default). Kept per browser in the rv_theme cookie, read
       by RV\Admin\Template to render data-theme. The cookie is limited to the
       admin pages (the folder above assets/js/), not to go with ad delivery */
    var themeButtons = $$('[data-rv-theme]');
    var cookiePath = new URL('../../', document.currentScript.src).pathname;
    var setCookie = function (name, value, maxAge) {
        document.cookie = name + '=' + value + '; Path=' + cookiePath + '; Max-Age=' + maxAge + '; SameSite=Lax'
            + (window.location.protocol === 'https:' ? '; Secure' : '');
    };
    themeButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            var value = button.getAttribute('data-rv-theme');
            if (value === 'system') {
                setCookie('rv_theme', '', 0);
                document.documentElement.removeAttribute('data-theme');
            } else {
                setCookie('rv_theme', value, 31536000);
                document.documentElement.setAttribute('data-theme', value === 'dark' ? 'revive-dark' : 'revive');
            }
            themeButtons.forEach(function (b) {
                var on = b === button;
                b.setAttribute('aria-checked', on ? 'true' : 'false');
                b.classList.toggle('btn-active', on);
                b.classList.toggle('btn-primary', on);
                b.classList.toggle('btn-ghost', !on);
                b.classList.toggle('border-base-300', !on);
            });
        });
    });

    /* Collapses the sidebar of wide screens to its icons, and back. Kept per
       browser in the rv_sidebar cookie, read by RV\Admin\UI\Layout. The notices
       of plugins can then get the focus, to pop out without a mouse */
    $$('[data-rv-sidebar]').forEach(function (button) {
        button.addEventListener('click', function () {
            var collapsed = button.closest('.rv-drawer').classList.toggle('rv-rail');
            setCookie('rv_sidebar', collapsed ? 'collapsed' : '', collapsed ? 31536000 : 0);
            button.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            var title = button.title;
            button.title = button.getAttribute('data-rv-title');
            button.setAttribute('data-rv-title', title);
            $$('.rv-notice').forEach(function (notice) {
                if (collapsed) { notice.tabIndex = 0; } else { notice.removeAttribute('tabindex'); }
            });
        });
    });

    /* Selects and radios that send their form when changed
       (data-rv-autosubmit), like the legacy onchange='this.form.submit()' */
    document.addEventListener('change', function (e) {
        var field = e.target.closest ? e.target.closest('select[data-rv-autosubmit], input[data-rv-autosubmit]') : null;
        if (field && field.form) { field.form.submit(); }
    });

    /* Generated code: selected when focused (data-rv-select), copied by a
       button naming its id (data-rv-copy), which shows a tick for a moment */
    $$('textarea[data-rv-select]').forEach(function (area) {
        area.addEventListener('focus', function () { area.select(); });
    });
    $$('[data-rv-copy]').forEach(function (button) {
        var area = document.getElementById(button.getAttribute('data-rv-copy'));
        if (!area) { return; }
        button.addEventListener('click', function () {
            var done = function () {
                button.classList.add('btn-success');
                window.setTimeout(function () { button.classList.remove('btn-success'); }, 1500);
            };
            area.select();
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(area.value).then(done, function () {});
            } else if (document.execCommand('copy')) {
                done();
            }
        });
    });

    /* Buttons closing a page opened in a new window (data-rv-close-window) */
    $$('[data-rv-close-window]').forEach(function (button) {
        button.addEventListener('click', function () { window.close(); });
    });

    /* Loading overlay, as the legacy FreezeUI: covers a page left for one
       that takes longer than the "loader delay" of the User Interface
       settings (data-rv-loader-delay, in milliseconds). Links that do not
       replace the page (downloads, mailto:) leave it out. */
    if (body.hasAttribute('data-rv-loader-delay')) {
        var loaderDelay = parseInt(body.getAttribute('data-rv-loader-delay'), 10) || 0;
        var loader = null, loaderTimer = null, loaderSkip = false;
        var hideLoader = function () {
            clearTimeout(loaderTimer);
            if (loader) { loader.remove(); loader = null; }
        };
        document.addEventListener('click', function (e) {
            var link = e.target.closest('a[href]');
            loaderSkip = !!link && (link.hasAttribute('download') || /^(mailto|tel|javascript):/i.test(link.getAttribute('href')));
        }, true);
        window.addEventListener('beforeunload', function () {
            if (loaderSkip) { loaderSkip = false; return; }
            hideLoader();
            loaderTimer = setTimeout(function () {
                loader = document.createElement('div');
                loader.className = 'fixed inset-0 z-[1000] flex items-center justify-center bg-base-100/80';
                loader.setAttribute('role', 'status');
                loader.setAttribute('aria-live', 'polite');
                loader.innerHTML = '<span class="loading loading-ring loading-xl text-primary"></span>';
                body.appendChild(loader);
                body.setAttribute('aria-busy', 'true');
            }, loaderDelay);
        });
        // Back to a page from the browser's cache: it is usable again
        window.addEventListener('pageshow', function (e) {
            if (e.persisted) { hideLoader(); body.removeAttribute('aria-busy'); }
        });
    }

    /* Account switcher search, backed by account-switch-search.php */
    $$('[data-rv-account-search]').forEach(function (input) {
        var results = input.parentNode.querySelector('[data-rv-account-results]');
        var initial = Array.prototype.slice.call(results.children);
        var timer;
        input.addEventListener('input', function () {
            clearTimeout(timer);
            var q = input.value.trim();
            if (!q) { results.replaceChildren.apply(results, initial); return; }
            timer = setTimeout(function () {
                fetch(input.getAttribute('data-rv-account-search') + '?format=fragment&q=' + encodeURIComponent(q), { credentials: 'same-origin' })
                    .then(function (r) { return r.ok ? r.text() : Promise.reject(r.status); })
                    .then(function (html) {
                        if (input.value.trim() !== q) { return; }
                        // The items of layout/_account-list.html.twig
                        var tpl = document.createElement('template');
                        tpl.innerHTML = html;
                        results.replaceChildren(tpl.content);
                    })
                    .catch(function () {});
            }, 200);
        });
    });

    /* Period fields (partials/period-fields.html.twig, in an element with
       data-rv-period): picking a preset fills in its dates and sends the form
       at once, unless data-rv-period is "manual"; changing a date switches to
       "Specific dates" and shows the button that applies them */
    $$('[data-rv-period]').forEach(function (box) {
        var form = box.tagName === 'FORM' ? box : box.closest('form');
        var preset = box.querySelector('[data-rv-period-preset]');
        var start = box.querySelector('input[name="period_start"]');
        var end = box.querySelector('input[name="period_end"]');
        var apply = box.querySelector('[data-rv-period-apply]');
        var manual = box.getAttribute('data-rv-period') === 'manual';
        if (!form || !preset || !start || !end) { return; }

        var filling = false;
        var showApply = function () { if (apply) { apply.hidden = preset.value !== 'specific'; } };
        var setDate = function (input, value) {
            input.value = value;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        };

        showApply();

        preset.addEventListener('change', function () {
            showApply();
            if (preset.value === 'specific') {
                (start.rvDisplay || start).focus();
                return;
            }
            var option = preset.options[preset.selectedIndex];
            filling = true;
            setDate(start, option.getAttribute('data-start') || '');
            setDate(end, option.getAttribute('data-end') || '');
            filling = false;
            if (!manual) { form.submit(); }
        });

        [start, end].forEach(function (input) {
            input.addEventListener('change', function () {
                if (filling || preset.value === 'specific') { return; }
                preset.value = 'specific';
                showApply();
            });
        });

        // Dates the wrong way round are swapped rather than refused
        form.addEventListener('submit', function () {
            if (start.value && end.value && start.value > end.value) {
                var value = start.value;
                setDate(start, end.value);
                setDate(end, value);
            }
        });
    });

    /* A form whose result is a file (data-rv-download, e.g. the reports):
       fetched in the background, with the button busy meanwhile, and saved
       under the name the server gives; a page instead of a file (an error)
       is shown */
    $$('form[data-rv-download]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var button = form.querySelector('button[type="submit"]');
            var url = form.action + (form.action.indexOf('?') < 0 ? '?' : '&') +
                new URLSearchParams(new FormData(form)).toString();
            var busy = function (on) {
                if (!button) { return; }
                button.disabled = on;
                button.classList.toggle('btn-disabled', on);
                if (on) { button.setAttribute('aria-busy', 'true'); } else { button.removeAttribute('aria-busy'); }
            };
            busy(true);
            fetch(url, { credentials: 'same-origin' }).then(function (response) {
                var disposition = response.headers.get('content-disposition') || '';
                if (!response.ok || disposition.indexOf('attachment') < 0) {
                    window.location.href = response.url || url;
                    return null;
                }
                var utf8 = disposition.match(/filename\*=UTF-8''([^;]+)/i);
                var ascii = disposition.match(/filename="([^"]+)"/i);
                var name = utf8 ? decodeURIComponent(utf8[1]) : (ascii ? ascii[1] : 'download');
                return response.blob().then(function (blob) {
                    var link = document.createElement('a');
                    link.href = URL.createObjectURL(blob);
                    link.download = name;
                    link.hidden = true;
                    document.body.appendChild(link);
                    link.click();
                    setTimeout(function () { URL.revokeObjectURL(link.href); link.parentNode.removeChild(link); }, 1000);
                });
            }).catch(function () {
                window.location.href = url;
            }).then(function () { busy(false); }, function () { busy(false); });
        });
    });

    /* Entity switcher: filter a long list as you type */
    $$('[data-rv-filter-list]').forEach(function (input) {
        var items = $$('[data-rv-filter-items] > li', input.parentNode);
        input.addEventListener('input', function () {
            var q = input.value.trim().toLowerCase();
            items.forEach(function (li) { li.hidden = q !== '' && li.textContent.toLowerCase().indexOf(q) === -1; });
        });
    });

    /* Queued messages: dismissed after their timeout, as the legacy queueMessage(), but
       not while they are pointed at or focused: they may have links */
    $$('[data-rv-timeout]').forEach(function (toast) {
        var timeout = parseInt(toast.getAttribute('data-rv-timeout'), 10);
        var timer;
        var hovered = false;
        function start() {
            clearTimeout(timer);
            if (!hovered && !toast.contains(document.activeElement)) {
                timer = setTimeout(function () { toast.remove(); }, timeout);
            }
        }
        if (!(timeout > 0)) { return; }
        toast.addEventListener('mouseenter', function () { hovered = true; clearTimeout(timer); });
        toast.addEventListener('mouseleave', function () { hovered = false; start(); });
        toast.addEventListener('focusin', function () { clearTimeout(timer); });
        // The focus has not moved yet when focusout is fired
        toast.addEventListener('focusout', function () { setTimeout(start, 0); });
        start();
    });

    /* Password fields: show/hide toggle and Caps Lock hint */
    $$('[data-rv-password-toggle]').forEach(function (btn) {
        var input = document.getElementById(btn.getAttribute('data-rv-password-toggle'));
        btn.addEventListener('click', function () {
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            input.focus();
        });
    });
    $$('[data-rv-capslock]').forEach(function (hint) {
        var input = document.getElementById(hint.getAttribute('data-rv-capslock'));
        var check = function (e) {
            if (e.getModifierState) { hint.hidden = !e.getModifierState('CapsLock'); }
        };
        input.addEventListener('keyup', check);
        input.addEventListener('keydown', check);
        input.addEventListener('blur', function () { hint.hidden = true; });
    });

    /* Action bars (.rv-action-bar, sticky at the bottom): drawn as a floating
       bar only while stuck over content that goes on below them, i.e. while
       a marker at their place in the page is below the window */
    if ('IntersectionObserver' in window) {
        $$('.rv-action-bar').forEach(function (bar) {
            var marker = document.createElement('div');
            marker.setAttribute('aria-hidden', 'true');
            bar.parentNode.insertBefore(marker, bar.nextSibling);
            new IntersectionObserver(function (entries) {
                var entry = entries[entries.length - 1];
                bar.toggleAttribute('data-rv-stuck', !entry.isIntersecting && entry.boundingClientRect.top > 0);
            }).observe(marker);
        });
    }

    /* Forms: no double submits; the submit button shows a spinner once the
       submission goes ahead (a validator may cancel the event) */
    $$('form[data-rv-busy]').forEach(function (form) {
        var btn = null;
        form.addEventListener('submit', function (e) {
            // Already on its way: ignore further clicks, and Enter in a field
            if (form.rvSubmitting) { e.preventDefault(); return; }
            form.rvSubmitting = true;
            setTimeout(function () {
                if (e.defaultPrevented) { form.rvSubmitting = false; return; }
                btn = e.submitter || form.querySelector('[type=submit]');
                if (btn) { btn.setAttribute('aria-busy', 'true'); }
            }, 0);
        });
        // Back to the page from the browser history: usable again
        window.addEventListener('pageshow', function (e) {
            if (!e.persisted) { return; }
            form.rvSubmitting = false;
            if (btn) { btn.removeAttribute('aria-busy'); btn = null; }
        });
    });

    /* Single-item delete links and buttons: the confirmation of
       phpAds_DelConfirm(), honouring the warningBeforeDelete preference,
       unless data-rv-confirm-always is set */
    document.addEventListener('click', function (e) {
        var link = e.target.closest('a[data-rv-confirm], button[data-rv-confirm]');
        if (!link) { return; }
        var warn = link.hasAttribute('data-rv-confirm-always') || warnBeforeDelete();
        if (warn && !window.confirm(question(link))) { e.preventDefault(); }
    });

    /* Links of the search window that open in the window it was opened from,
       as the legacy GoOpener(): data-rv-opener="reload" also reloads the
       results (after a delete). After the confirmation above, which can
       cancel them; without an opener they open here. */
    document.addEventListener('click', function (e) {
        var link = e.target.closest('a[data-rv-opener]');
        if (!link || e.defaultPrevented || !window.opener || window.opener.closed) { return; }
        e.preventDefault();
        window.opener.location.href = link.href;
        window.opener.focus();
        if (link.getAttribute('data-rv-opener') === 'reload') {
            setTimeout(function () { window.location.reload(); }, 500);
        }
    });

    /* Fields that do not apply while another field of the form has a value
       (data-rv-disabled-when="name=value"), e.g. a margin while "Limited"
       is No, or a color while its checkbox "Transparent" is ticked */
    $$('[data-rv-disabled-when]').forEach(function (field) {
        var rule = field.getAttribute('data-rv-disabled-when');
        var at = rule.indexOf('='), name = rule.slice(0, at), value = rule.slice(at + 1);
        var form = field.form;
        if (!form) { return; }
        var update = function () {
            var other = form.elements[name];
            if (!other) { return; }
            var current = other.type === 'checkbox' ? (other.checked ? other.value : null) : other.value;
            field.disabled = current === value;
        };
        form.addEventListener('change', update);
        update();
    });

    /* Fields that only apply while a checkbox is ticked, e.g. the status of
       a link. The "check all" box sets the boxes without a change event of
       theirs, so the form's change events update them too. */
    $$('[data-rv-enabled-by]').forEach(function (field) {
        var box = document.getElementById(field.getAttribute('data-rv-enabled-by'));
        if (!box) { return; }
        var update = function () { field.disabled = !box.checked; };
        (box.form || box).addEventListener('change', update);
        update();
    });

    /* List pages: row selection and bulk delete, as the legacy toggleAll/activeIfSelected */
    $$('[data-rv-list]').forEach(function (list) {
        var all = list.querySelector('[data-rv-check-all]');
        var boxes = $$('[data-rv-row-check]', list);
        var whenSelected = $$('[data-rv-when-selected]', list);
        var whenNone = $$('[data-rv-when-none]', list);
        var count = list.querySelector('[data-rv-sel-count]');
        var selected = function () { return boxes.filter(function (b) { return b.checked; }); };
        var update = function () {
            var n = selected().length;
            boxes.forEach(function (b) { b.closest('tr').classList.toggle('bg-primary/5', b.checked); });
            if (all) {
                all.checked = n > 0 && n === boxes.length;
                all.indeterminate = n > 0 && n < boxes.length;
            }
            whenSelected.forEach(function (el) { el.hidden = n === 0; });
            whenNone.forEach(function (el) { el.hidden = n > 0; });
            if (count) { count.textContent = n; }
        };
        if (all) {
            all.addEventListener('change', function () {
                boxes.forEach(function (b) { b.checked = all.checked; });
                update();
            });
        }
        boxes.forEach(function (b) { b.addEventListener('change', update); });

        var clear = list.querySelector('[data-rv-clear-selection]');
        if (clear) {
            clear.addEventListener('click', function () {
                boxes.forEach(function (b) { b.checked = false; });
                update();
            });
        }

        var del = list.querySelector('[data-rv-bulk-delete]');
        if (del) {
            del.addEventListener('click', function () {
                var ids = selected().map(function (b) { return b.value; });
                if (!ids.length) { return; }
                if (!warnBeforeDelete() || window.confirm(question(del))) {
                    window.location = del.getAttribute('data-rv-bulk-delete') + ids.join(',');
                }
            });
        }
        update();
    });

    var autofocus = document.querySelector('[data-rv-autofocus]');
    if (autofocus) { autofocus.focus(); }

    /* Maintenance run on login, as the legacy layout's OA_runMPE() through xajax */
    var mpe = body.getAttribute('data-rv-run-mpe');
    if (mpe) { new Image().src = mpe; }

    /* Security check, as the legacy ox.security.js: if any of these private
       files can be fetched over HTTP the installation is exposed.
       RVSecurity.check(adminUrl) resolves to the list of files exposed; the
       layout sends the administrator to maintenance-security.php, which
       lists them (rv-admin-security.js) */
    window.RVSecurity = {
        check: function (adminUrl) {
            var root = new URL('../../', new URL(adminUrl, window.location.href));
            var files = ['var/INSTALLED', 'var/cache/README.txt', 'etc/database_action.xml',
                'plugins/etc/openXDeliveryLog.xml', 'lib/RV.php'];
            return Promise.all(files.map(function (file) {
                return fetch(new URL(file, root), { credentials: 'omit', cache: 'no-store' })
                    .then(function (r) { return r.ok ? file : null; })
                    .catch(function () { return null; });
            })).then(function (exposed) {
                return exposed.filter(Boolean);
            });
        }
    };

    var adminUrl = body.getAttribute('data-rv-security-check');
    if (adminUrl && window.fetch && !document.querySelector('[data-rv-security-results]')) {
        window.RVSecurity.check(adminUrl).then(function (exposed) {
            if (exposed.length) {
                window.location = new URL('maintenance-security.php', new URL(adminUrl, window.location.href));
            }
        });
    }
}());
