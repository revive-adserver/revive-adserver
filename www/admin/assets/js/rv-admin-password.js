/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+

New password fields of the Twig layout, as the legacy zxcvbn-check of
ox.ui.js, without jQuery:
  input[data-rv-password-strength]  JSON {minLength, tooShort, scores}: the
      zxcvbn score (rv-zxcvbn.js) under the field, in the element of its
      aria-describedby ([data-rv-strength-bar], [data-rv-strength-text]);
  input[data-rv-same-as]  must repeat the field with that id, else it is
      invalid with the data-rv-mismatch message.
*/
(function () {
    'use strict';

    // Score 0..4, written out in full for the stylesheet: the bar, and the
    // rating in the same colour, but for amber, too light to read as text on
    // the light theme
    var colours = ['bg-error', 'bg-warning', 'bg-warning', 'bg-info', 'bg-success'];
    var textColours = ['text-error', 'text-base-content', 'text-base-content', 'text-info', 'text-success'];
    var muted = 'text-base-content/70';
    var widths = ['w-1/5', 'w-2/5', 'w-3/5', 'w-4/5', 'w-full'];

    Array.prototype.forEach.call(document.querySelectorAll('input[data-rv-password-strength]'), function (input) {
        var opts = JSON.parse(input.getAttribute('data-rv-password-strength') || '{}');
        var meter = document.getElementById(input.getAttribute('aria-describedby'));
        if (!meter) { return; }
        var bar = meter.querySelector('[data-rv-strength-bar]');
        var text = meter.querySelector('[data-rv-strength-text]');

        var update = function () {
            var value = input.value;
            var score = null;
            if (value.length >= (opts.minLength || 0) && typeof window.zxcvbn === 'function') {
                score = window.zxcvbn(value).score;
            }
            bar.classList.remove('w-0');
            colours.concat(widths).forEach(function (c) { bar.classList.remove(c); });
            textColours.concat(muted).forEach(function (c) { text.classList.remove(c); });
            if (null === score) {
                bar.classList.add('w-0');
                text.classList.add(muted);
                text.textContent = value.length ? (opts.tooShort || '') : '';
                return;
            }
            bar.classList.add(colours[score], widths[score]);
            text.classList.add(textColours[score]);
            text.textContent = (opts.scores || [])[score] || '';
        };
        input.addEventListener('input', update);
        update();
    });

    Array.prototype.forEach.call(document.querySelectorAll('input[data-rv-same-as]'), function (input) {
        var other = document.getElementById(input.getAttribute('data-rv-same-as'));
        if (!other) { return; }
        var check = function () {
            input.setCustomValidity(input.value && input.value !== other.value ? input.getAttribute('data-rv-mismatch') || '' : '');
        };
        input.addEventListener('input', check);
        other.addEventListener('input', check);
    });
}());
