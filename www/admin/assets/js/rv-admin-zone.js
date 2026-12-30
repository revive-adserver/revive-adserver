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
    // Whether the size comes from the type of the zone, rather than from the user
    var hasOwnSizes = false;
    var show = function (id, on) { var box = document.getElementById(id); if (box) { box.hidden = !on; } };

    var chainZone = document.getElementById('chaintype-z');
    if (chainZone) {
        var chain = function () { show('chain-zone-select', chainZone.checked); };
        Array.prototype.forEach.call(form.querySelectorAll('input[name="chaintype"]'), function (radio) {
            radio.addEventListener('change', chain);
        });
        chain();
    }

    function setSize(size) {
        var parts = size.split('x');
        el.width.value = parts[0] === '-1' ? '*' : parts[0];
        el.height.value = parts[1] === '-1' ? '*' : parts[1];
    }

    // The types added by plugins can have their own sizes: custom ones are not for them
    function setCustomAllowed(allowed) {
        if (sizeTypes[0]) { sizeTypes[0].closest('label').hidden = !allowed; }
        if (sizeTypes[1]) { sizeTypes[1].closest('.flex').hidden = !allowed; }
    }

    function setSizes(sizes, custom) {
        var current = [el.width.value, el.height.value].join('x').replace(/\*/g, '-1');
        el.size.replaceChildren.apply(el.size, sizes.map(function (size) { return new Option(size[1], size[0]); }));
        el.size.value = current;
        if (el.size.selectedIndex < 0) { el.size.value = custom ? '-' : sizes[0][0]; }
        if (sizeTypes[1]) { sizeTypes[el.size.value === '-' ? 1 : 0].checked = true; }
        if (el.size.value !== '-') { setSize(el.size.value); }
    }

    // Some zone types have a fixed size, or none, e.g. text ads and video (see zone-edit.php)
    function setZoneType(radio) {
        var fixed = radio.getAttribute('data-rv-fixed-size');
        var sizes = radio.getAttribute('data-rv-sizes');
        sizeTypes.concat([el.width, el.height, el.size]).forEach(function (c) { if (c) { c.disabled = fixed !== null; } });
        if (!el.size || !el.width || !el.height) { return; }
        if (fixed) { setSize(fixed); }
        if (sizes || fixed || hasOwnSizes) {
            setSizes(JSON.parse(sizes || el.size.getAttribute('data-rv-standard-sizes')), !sizes);
        }
        hasOwnSizes = Boolean(sizes || fixed);
        setCustomAllowed(!sizes);
        sizeChangeMessage();
    }

    function sizeChangeMessage() {
        if (savedWidth === null || savedHeight === null || !el.width || !el.height) { return; }
        show('warning_change_zone_size', savedWidth !== el.width.value || savedHeight !== el.height.value);
    }

    Array.prototype.forEach.call(form.querySelectorAll('input[name="delivery"]'), function (radio) {
        radio.addEventListener('change', function () { setZoneType(radio); });
        if (radio.checked && radio.hasAttribute('data-rv-sizes')) {
            hasOwnSizes = true;
            setCustomAllowed(false);
        }
        radio.addEventListener('change', function () { show('warning_change_zone_type', false); });
    });

    if (el.size) {
        el.size.addEventListener('change', function () {
            var size = el.size.value;
            if (size !== '-') {
                setSize(size);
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
