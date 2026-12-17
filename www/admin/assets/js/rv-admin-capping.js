/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+

Delivery capping fields (lib/max/other/capping/lib-capping.inc.php) in the
Twig layout: the behaviour of the legacy _echoDeliveryCappingJs(), with no
dependencies.

- the capping fields take digits only, show "-" when not set, and enable
  the "reset counters after" fields only when a cap is set;
- the reset time fields are normalised as the legacy phpAds_formLimitUpdate()
  and phpAds_formLimitBlur() do.
*/
(function () {
    'use strict';

    var byId = function (id) { return document.getElementById(id); };
    var caps = ['session_capping', 'cap'].map(byId).filter(Boolean);
    var hour = byId('timehour');
    var minute = byId('timeminute');
    var second = byId('timesecond');

    ['session_capping', 'cap', 'min_impressions'].map(byId).filter(Boolean).forEach(function (field) {
        field.addEventListener('beforeinput', function (e) {
            if (e.data && /\D/.test(e.data)) { e.preventDefault(); }
        });
        field.addEventListener('focus', function () {
            if (field.value === '-') { field.value = ''; }
        });
    });

    caps.forEach(function (field) {
        field.addEventListener('blur', function () {
            var cappingSet = false;
            caps.forEach(function (cap) {
                if (cap.value === '-' || cap.value === '' || cap.value === '0') {
                    cap.value = '-';
                } else {
                    cappingSet = true;
                }
            });
            [hour, minute, second].forEach(function (el) { if (el) { el.disabled = !cappingSet; } });
        });
    });

    if (!hour || !minute || !second) { return; }

    function limitUpdate() {
        if (minute.value === '-' && hour.value !== '-') { minute.value = '0'; }
        if (second.value === '-' && minute.value !== '-') { second.value = '0'; }
        if (hour.value === '0') { hour.value = '-'; }
        if (hour.value === '-' && minute.value === '0') { minute.value = '-'; }
        if (minute.value === '-' && second.value === '0') { second.value = '-'; }
    }

    [hour, minute, second].forEach(function (el) { el.addEventListener('keyup', limitUpdate); });
    second.addEventListener('blur', function () {
        [hour, minute, second].forEach(function (el) { if (el.value === '') { el.value = '0'; } });
        limitUpdate();
    });
}());
