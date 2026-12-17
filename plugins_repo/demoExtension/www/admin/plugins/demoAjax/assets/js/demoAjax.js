/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+

Ajax demo: loads the JSON of the section's data-demo-ajax URL and shows it.
The reply is set as text, never as HTML.
*/
(function () {
    'use strict';

    document.querySelectorAll('[data-demo-ajax]').forEach(function (section) {
        var button = section.querySelector('[data-demo-ajax-load]');
        var message = section.querySelector('[data-demo-ajax-message]');
        var detail = section.querySelector('[data-demo-ajax-detail]');

        button.addEventListener('click', function () {
            button.disabled = true;
            message.textContent = '';
            detail.textContent = '';
            fetch(section.getAttribute('data-demo-ajax'), { credentials: 'same-origin', headers: { Accept: 'application/json' } })
                .then(function (response) {
                    if (!response.ok) { throw new Error(response.status + ' ' + response.statusText); }
                    return response.json();
                })
                .then(function (data) {
                    message.textContent = String(data.message);
                    detail.textContent = String(data.detail);
                })
                .catch(function (error) {
                    message.textContent = error.message;
                })
                .finally(function () {
                    button.disabled = false;
                });
        });
    });
}());
