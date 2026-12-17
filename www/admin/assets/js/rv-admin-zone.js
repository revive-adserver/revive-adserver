/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+

Zone properties (zone-edit.php) in the Twig layout: the behaviour of the
legacy inline handlers of the zone form (phpAds_formEnableSize(),
phpAds_formSelectSize(), oa_sizeChangeUpdateMessage(), …), with no
dependencies. The zone's saved size comes from the data-rv-zone-width and
data-rv-zone-height attributes of #rv-zone-size.

Advanced zone settings (zone-advanced.php): the chained zone is shown only
while "deliver another zone" is chosen, as admin/zone-advanced.html did.
*/
(function () {
    'use strict';

    var form = document.getElementById('zoneform');
    if (!form) { return; }

    var el = form.elements;
    var sizeTypes = el.sizetype ? Array.prototype.slice.call(el.sizetype.length ? el.sizetype : [el.sizetype]) : [];
    var saved = document.getElementById('rv-zone-size');
    var savedWidth = saved ? saved.getAttribute('data-rv-zone-width') : null;
    var savedHeight = saved ? saved.getAttribute('data-rv-zone-height') : null;
    var show = function (id, on) { var box = document.getElementById(id); if (box) { box.hidden = !on; } };

    var chainZone = document.getElementById('chaintype-z');
    if (chainZone) {
        var chain = function () { show('chain-zone-select', chainZone.checked); };
        Array.prototype.forEach.call(form.querySelectorAll('input[name="chaintype"]'), function (radio) {
            radio.addEventListener('change', chain);
        });
        chain();
    }

    // Text ads and video zones have no size
    var sizeless = ['delivery-t', 'delivery-vi', 'delivery-vo'];
    function setSizeEnabled(enabled) {
        sizeTypes.concat([el.width, el.height, el.size]).forEach(function (c) { if (c) { c.disabled = !enabled; } });
    }

    function sizeChangeMessage() {
        if (savedWidth === null || savedHeight === null || !el.width || !el.height) { return; }
        show('warning_change_zone_size', savedWidth !== el.width.value || savedHeight !== el.height.value);
    }

    Array.prototype.forEach.call(form.querySelectorAll('input[name="delivery"]'), function (radio) {
        radio.addEventListener('click', function () { setSizeEnabled(sizeless.indexOf(radio.id) === -1); });
        radio.addEventListener('change', function () { show('warning_change_zone_type', false); });
    });

    if (el.size) {
        el.size.addEventListener('change', function () {
            var size = el.size.value;
            if (size !== '-') {
                var parts = size.split('x');
                el.height.value = parts.pop();
                el.width.value = parts.pop();
                if (sizeTypes[0]) { sizeTypes[0].checked = true; }
            } else if (sizeTypes[1]) {
                sizeTypes[1].checked = true;
            }
            sizeChangeMessage();
        });
    }

    [el.width, el.height].forEach(function (field) {
        if (!field) { return; }
        // Typing a size selects "custom"
        field.addEventListener('keydown', function () {
            if (sizeTypes[1]) { sizeTypes[1].checked = true; }
            if (el.size) { el.size.selectedIndex = el.size.options.length - 1; }
        });
        field.addEventListener('change', sizeChangeMessage);
    });
}());
