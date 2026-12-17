/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+

The installer's steps (lib/templates/twig/install), as the legacy
ox.install.js and ox.jobs.js, without jQuery:

  - while a step's form is sent, an overlay says what is going on
    ([data-rv-install-overlay]);
  - "More fields" (#showMoreFields) shows the advanced settings (#moreFields)
    and remembers it in #moreFieldsShown; they are also shown when one of
    their fields has an error;
  - database settings ([data-rv-install-db]): the socket or the host and
    port, as "Use local socket" says, and the default port and table type
    of the database type;
  - system check ([data-rv-syscheck]): only the errors and warnings;
  - jobs ([data-rv-install-jobs]): each job in turn, POSTed by id to
    install-job.php (data-rv-install-endpoint), which answers in JSON; then
    the form is sent, with the errors of the requests that failed
    altogether (jobError[job id]);
  - the finish step's "error list" link (.show-errors) shows #error-details.
*/
(function () {
    'use strict';

    var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };
    var overlay = document.querySelector('[data-rv-install-overlay]');

    var showOverlay = function (message) {
        if (!overlay) { return; }
        if (message) { overlay.querySelector('[data-rv-install-overlay-message]').textContent = message; }
        overlay.classList.remove('hidden');
        overlay.classList.add('grid');
    };

    /* Overlay once the submission goes ahead (a validator may cancel it) */
    $$('main form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            setTimeout(function () {
                if (!e.defaultPrevented && overlay.querySelector('[data-rv-install-overlay-message]').textContent.trim()) {
                    showOverlay();
                }
            }, 0);
        });
    });
    window.addEventListener('pageshow', function (e) {
        if (e.persisted && overlay) { overlay.classList.add('hidden'); overlay.classList.remove('grid'); }
    });

    /* More fields */
    var moreLink = document.getElementById('showMoreFields');
    var moreFields = document.getElementById('moreFields');
    var moreShown = document.getElementById('moreFieldsShown');
    if (moreLink && moreFields) {
        var linkRow = moreLink.closest('.grid') || moreLink.parentNode;
        var showMore = function () {
            moreFields.hidden = false;
            linkRow.hidden = true;
            if (moreShown) { moreShown.value = '1'; }
        };
        moreLink.addEventListener('click', function (e) { e.preventDefault(); showMore(); });
        if ((moreShown && moreShown.value === '1') || moreFields.querySelector('[aria-invalid="true"], .input-error, .select-error')) {
            showMore();
        }
    }

    /* Database settings */
    var db = document.querySelector('[data-rv-install-db]');
    if (db && !db.hasAttribute('data-rv-install-frozen')) {
        var field = function (id) { return document.getElementById(id); };
        var type = field('dbType'), local = field('dbLocal'), host = field('dbHost'),
            port = field('dbPort'), socket = field('dbSocket'), tableType = field('dbTableType');
        var isMysql = function () { return type && (type.value === 'mysql' || type.value === 'mysqli'); };
        // What the socket and port mean depends on the type (DbForm::dbHint())
        var showHints = function () {
            var dbType = isMysql() ? 'mysqli' : (type ? type.value : '');
            var useSocket = local && local.checked;
            db.querySelectorAll('[data-rv-db-hint]').forEach(function (hint) {
                hint.hidden = hint.getAttribute('data-rv-db-hint') !== dbType ||
                    (hint.hasAttribute('data-rv-db-hint-socket') && !useSocket);
            });
            if (socket && socket.dataset.rvDbPlaceholder) {
                socket.placeholder = JSON.parse(socket.dataset.rvDbPlaceholder)[dbType] || '';
            }
        };
        var toggleSocket = function () {
            showHints();
            if (!local || local.disabled) { return; }
            var useSocket = local.checked;
            if (host) { host.disabled = useSocket; }
            // MySQL connects to a socket without a port, PostgreSQL needs it
            // for the name of the socket file
            if (port) { port.disabled = useSocket && isMysql(); }
            if (socket) { socket.disabled = !useSocket; }
            // Required while enabled (DbForm::validate()): the asterisk follows
            [host, port, socket].forEach(function (input) {
                var label = input && db.querySelector('label[for="' + input.id + '"]');
                var star = label && label.querySelector('.text-error');
                if (star) { star.hidden = input.disabled; }
            });
        };
        var switchType = function () {
            if (port) { port.value = isMysql() ? '3306' : (type && type.value === 'pgsql' ? '5432' : port.value); }
            if (tableType) { tableType.disabled = !isMysql(); }
            toggleSocket();
        };
        if (local) { local.addEventListener('change', toggleSocket); }
        if (type) {
            type.addEventListener('change', switchType);
            if (tableType) { tableType.disabled = !isMysql(); }
        }
        toggleSocket();
    }

    /* System check: only the errors and warnings */
    $$('[data-rv-syscheck]').forEach(function (list) {
        var toggle = list.querySelector('[data-rv-syscheck-short]');
        if (!toggle) { return; }
        toggle.addEventListener('change', function () {
            $$('[data-rv-syscheck-item="ok"]', list).forEach(function (item) { item.hidden = toggle.checked; });
        });
    });

    /* Jobs */
    var jobsForm = document.querySelector('[data-rv-install-jobs]');
    if (jobsForm) {
        var jobs = JSON.parse(jobsForm.getAttribute('data-rv-install-jobs') || '[]');
        var endpoint = jobsForm.getAttribute('data-rv-install-endpoint');
        var progress = overlay && overlay.querySelector('[data-rv-install-progress]');
        var message = jobsForm.getAttribute('data-rv-install-message');
        var timeout = 30000;
        var failures = [];

        var fail = function (job, text) {
            var field = document.createElement('textarea');
            field.hidden = true;
            field.name = 'jobError[' + job.id + ']';
            field.value = text;
            jobsForm.appendChild(field);
            failures.push(job.id);
        };

        var run = function (index) {
            if (progress) { progress.value = index; }
            if (index >= jobs.length) {
                jobsForm.submit();
                return;
            }
            var job = jobs[index];
            var controller = new AbortController();
            var timer = setTimeout(function () { controller.abort(); }, timeout);
            var next = function () {
                clearTimeout(timer);
                run(index + 1);
            };

            fetch(endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
                body: JSON.stringify({id: job.id}),
                signal: controller.signal
            })
                .then(function (response) {
                    return response.text().then(function (text) {
                        var result = null;
                        try { result = JSON.parse(text); } catch (err) { result = null; }
                        if (!result || typeof result !== 'object' || typeof result.ok !== 'boolean') {
                            // A PHP error, most likely: what the server said
                            fail(job, text || ('Server returned: ' + response.status + ' ' + response.statusText));
                            return;
                        }
                        // The job's own errors are kept by install-job.php for the finish step
                        showOverlay(job.label + '\n' + result.status);
                    });
                })
                .catch(function (err) {
                    fail(job, err && err.name === 'AbortError' ? 'Request timed out' : String(err));
                })
                .then(next);
        };

        showOverlay(message);
        if (progress) {
            progress.max = Math.max(jobs.length, 1);
            progress.classList.remove('hidden');
        }
        run(0);
    }

    /* Finish: the tasks that failed */
    $$('.show-errors').forEach(function (link) {
        link.addEventListener('click', function (e) {
            e.preventDefault();
            var details = document.getElementById('error-details');
            if (details) { details.hidden = !details.hidden; }
        });
    });
}());
