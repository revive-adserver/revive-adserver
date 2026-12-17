/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+

Date picker for the Twig admin forms, in the language of the admin user
rather than the browser's (native date inputs follow the browser).

The server renders native date inputs with data-rv-date, so dates still work
without JavaScript. Each one becomes a hidden input that keeps the name, id
and YYYY-MM-DD value that are submitted, next to a read-only text input that
shows the date in the page language (<html lang>) and opens the calendar
(vanilla-calendar-pro, loaded before this script).

- data-rv-first-weekday: 0 for Sunday, 1 for Monday (user preference);
- setting the hidden input's value from a script and dispatching "change"
  updates the shown date and the calendar;
- input.rvDisplay is the visible input, e.g. to focus it.
*/
(function () {
    'use strict';

    var VC = window.VanillaCalendarPro;
    if (!VC || !VC.Calendar) { return; }

    // Revive language codes (it, pt_BR, zh_CN, …) as BCP 47 tags. Revive's "en" is British
    // English (10 December 2026), its "en_US" American: Intl's plain "en" is American.
    var locale = (document.documentElement.lang || 'en').replace('_', '-');
    if (locale === 'en') { locale = 'en-GB'; }
    try {
        if (!Intl.DateTimeFormat.supportedLocalesOf([locale]).length) { locale = 'en-GB'; }
    } catch (e) {
        locale = 'en-GB';
    }
    // Always the Gregorian calendar, which some languages (e.g. fa) don't default to
    locale += '-u-ca-gregory';
    var format = new Intl.DateTimeFormat(locale, { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC' });

    // The calendar heads its columns with the short weekday names, which in some languages
    // (ar, fa, he, pt_PT) are whole words that run into each other: those get one letter, as
    // their calendars have, and keep the full name as the cell's label. The calendar has no
    // option for it and draws the row again on every change, so the row is fixed when drawn.
    var weekdays = function (style) {
        var f = new Intl.DateTimeFormat(locale, { weekday: style, timeZone: 'UTC' });
        // 1 January 1978 was a Sunday, the calendar's weekday 0
        return [0, 1, 2, 3, 4, 5, 6].map(function (n) { return f.format(new Date(Date.UTC(1978, 0, n + 1))); });
    };
    if (weekdays('short').some(function (name) { return name.replace('.', '').length > 5; })) {
        var narrow = weekdays('narrow');
        var fixWeekdays = function () {
            Array.prototype.forEach.call(document.querySelectorAll('[data-vc-week-day]'), function (cell) {
                var name = narrow[Number(cell.getAttribute('data-vc-week-day'))];
                if (name && cell.textContent !== name) { cell.textContent = name; }
            });
        };
        new MutationObserver(fixWeekdays).observe(document.body, { childList: true, subtree: true });
    }
    var isIso = function (v) { return /^\d{4}-\d{2}-\d{2}$/.test(v); };
    var show = function (v) { return isIso(v) ? format.format(new Date(v + 'T00:00:00Z')) : ''; };

    // Long dates (10 de dezembro de 2026) don't fit some fields: each one is made at least as
    // wide as the longest date of the language, the 28th of each month, in its own font
    var canvas = document.createElement('canvas').getContext('2d');
    var fitLongestDate = function (display) {
        var style = window.getComputedStyle(display);
        canvas.font = style.font;
        var widest = 0;
        for (var m = 1; m <= 12; m++) {
            widest = Math.max(widest, canvas.measureText(show('2026-' + (m < 10 ? '0' : '') + m + '-28')).width);
        }
        var extra = ['paddingLeft', 'paddingRight', 'borderLeftWidth', 'borderRightWidth'].reduce(function (sum, p) {
            return sum + (parseFloat(style[p]) || 0);
        }, 0);
        if (widest) { display.style.minWidth = Math.ceil(widest + extra + 2) + 'px'; }
    };

    Array.prototype.forEach.call(document.querySelectorAll('input[data-rv-date]'), function (input) {
        var display = document.createElement('input');
        display.type = 'text';
        display.readOnly = true;
        display.id = input.id ? input.id + '_display' : '';
        display.className = input.className + ' cursor-pointer';
        display.setAttribute('autocomplete', 'off');
        display.disabled = input.disabled;
        if (input.hasAttribute('aria-invalid')) { display.setAttribute('aria-invalid', input.getAttribute('aria-invalid')); }
        display.value = show(input.value);

        // Labels of the field now point to the visible input
        if (input.id) {
            Array.prototype.forEach.call(document.querySelectorAll('label[for="' + input.id + '"]'), function (label) {
                label.htmlFor = display.id;
            });
        }

        input.type = 'hidden';
        input.insertAdjacentElement('afterend', display);
        fitLongestDate(display);
        input.rvDisplay = display;

        var options = function (value) {
            var o = { selectedDates: isIso(value) ? [value] : [] };
            if (isIso(value)) {
                o.selectedMonth = Number(value.slice(5, 7)) - 1;
                o.selectedYear = Number(value.slice(0, 4));
            }
            return o;
        };

        var calendar = new VC.Calendar(display, Object.assign({
            inputMode: true,
            openOnFocus: true,
            positionToInput: 'auto',
            locale: locale,
            firstWeekday: Number(input.getAttribute('data-rv-first-weekday') || 1),
            themeAttrDetect: '',
            selectedTheme: 'light',
            selectedWeekends: [],
            enableDateToggle: false,
            onClickDate: function (self) {
                var value = self.context.selectedDates[0] || '';
                if (value === input.value) { self.hide(); return; }
                input.value = value;
                display.value = show(value);
                self.hide();
                input.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }, options(input.value)));
        calendar.init();

        // Value set by a page script (e.g. cleared by "Start immediately")
        input.addEventListener('change', function () {
            if (display.value === show(input.value)) { return; }
            display.value = show(input.value);
            calendar.set(options(input.value));
        });
    });
}());
