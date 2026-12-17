/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+

The security check page (lib/templates/twig/maintenance/security.html.twig):
runs RVSecurity.check() (rv-admin.js) and shows its result, listing the
private files that can be fetched over HTTP.
*/
(function () {
    'use strict';

    var root = document.querySelector('[data-rv-security-results]');
    if (!root || !window.RVSecurity) { return; }

    window.RVSecurity.check(root.getAttribute('data-rv-security-results')).then(function (exposed) {
        root.querySelector('[data-rv-security-pending]').hidden = true;
        if (!exposed.length) {
            root.querySelector('[data-rv-security-ok]').hidden = false;
            return;
        }
        var list = root.querySelector('[data-rv-security-files]');
        exposed.forEach(function (file) {
            var li = document.createElement('li');
            li.textContent = file;
            list.appendChild(li);
        });
        root.querySelector('[data-rv-security-ko]').hidden = false;
    });
}());
