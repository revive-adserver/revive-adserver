/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+

Statistics pages of the Twig admin (stats/entity.html.twig, stats/history.html.twig):

- the period form (data-rv-period) is handled by rv-admin.js;
- selects with data-rv-autosubmit and switches with data-rv-href are
  handled by rv-admin.js;
- chart (data-rv-chart): bars of one column of the history table, picked
  with the tabs above it, with a dashed line at their average. Hovering a
  bar shows the row and highlights it in the table; clicking it opens the
  row's link (the hourly breakdown of a day).
*/
(function () {
    'use strict';

    var each = function (selector, fn, root) {
        Array.prototype.forEach.call((root || document).querySelectorAll(selector), fn);
    };

    /* ---------- Chart ---------- */
    var SVG = 'http://www.w3.org/2000/svg';
    // Revive language codes (it, pt_BR, zh_CN, …) as BCP 47 tags. Revive's "en" is British
    // English (10 December 2026), its "en_US" American: Intl's plain "en" is American.
    var locale = (document.documentElement.lang || 'en').replace('_', '-');
    if (locale === 'en') { locale = 'en-GB'; }
    try {
        if (!Intl.NumberFormat.supportedLocalesOf([locale]).length) { locale = 'en-GB'; }
    } catch (e) {
        locale = 'en-GB';
    }
    // Always the Gregorian calendar, which some languages (e.g. fa) don't default to
    locale += '-u-ca-gregory';
    var compactFormat = new Intl.NumberFormat(locale, { notation: 'compact', maximumFractionDigits: 1 });
    var dayFormat = new Intl.DateTimeFormat(locale, { day: 'numeric', month: 'short', timeZone: 'UTC' });
    var monthFormat = new Intl.DateTimeFormat(locale, { month: 'short', year: '2-digit', timeZone: 'UTC' });

    var niceStep = function (v) {
        var e = Math.pow(10, Math.floor(Math.log10(v))), f = v / e;
        return (f <= 1 ? 1 : f <= 2 ? 2 : f <= 2.5 ? 2.5 : f <= 5 ? 5 : 10) * e;
    };

    // Axis values: percentages are stored as ratios
    var axisValue = function (v, format) {
        if (format === 'percent') { return compactFormat.format(v * 100) + '%'; }
        return compactFormat.format(v);
    };

    // Short labels under the bars
    var shortLabel = function (row, breakdown) {
        var key = row.key;
        if (breakdown === 'day' && /^\d{4}-\d{2}-\d{2}$/.test(key)) { return dayFormat.format(new Date(key + 'T00:00:00Z')); }
        if (breakdown === 'month' && /^\d{4}-\d{2}$/.test(key)) { return monthFormat.format(new Date(key + '-01T00:00:00Z')); }
        if (breakdown === 'hour') { return ('0' + key).slice(-2); }
        return row.label;
    };

    var el = function (name, attrs, text) {
        var node = document.createElementNS(SVG, name);
        Object.keys(attrs).forEach(function (k) { node.setAttribute(k, attrs[k]); });
        if (text !== undefined) { node.textContent = text; }
        return node;
    };

    each('[data-rv-chart]', function (card) {
        var data;
        try {
            data = JSON.parse(card.querySelector('[data-rv-chart-data]').textContent);
        } catch (e) {
            return;
        }
        var svg = card.querySelector('[data-rv-chart-svg]');
        var wrap = card.querySelector('[data-rv-chart-wrap]');
        var tip = card.querySelector('[data-rv-chart-tip]');
        var title = card.querySelector('[data-rv-chart-title]');
        var tabs = card.querySelectorAll('[data-rv-metric]');
        var metric = data.metric;
        var layout = null;

        var seriesIndex = function () {
            for (var i = 0; i < data.series.length; i++) {
                if (data.series[i].key === metric) { return i; }
            }
            return 0;
        };

        var tableRows = function (key) {
            return document.querySelectorAll('[data-rv-row="' + (window.CSS && CSS.escape ? CSS.escape(key) : key) + '"]');
        };

        var draw = function () {
            var s = seriesIndex(), series = data.series[s], rows = data.rows;
            var W = svg.clientWidth || 800, H = svg.clientHeight || 260;
            var rtl = document.documentElement.dir === 'rtl';
            var L = rtl ? 8 : 52, R = rtl ? 52 : 8, T = 10, B = 24, iw = W - L - R, ih = H - T - B;
            var values = rows.map(function (r) { return r.raw[s] || 0; });
            var avg = values.length ? values.reduce(function (a, b) { return a + b; }, 0) / values.length : 0;
            var top = Math.max.apply(null, values.concat([avg])) * 1.04;
            var step = top > 0 ? niceStep(top / 4) : 1;
            var max = top > 0 ? Math.ceil(top / step) * step : 1;
            var n = rows.length, band = iw / Math.max(n, 1), bw = Math.min(Math.max(band - 2, 1), 28);
            var X = function (i) { return rtl ? L + iw - (i + 1) * band : L + i * band; };
            var Y = function (v) { return T + ih - (v / max) * ih; };

            title.textContent = series.label;
            svg.setAttribute('viewBox', '0 0 ' + W + ' ' + H);
            svg.setAttribute('aria-label', series.label);
            svg.textContent = '';

            var grid = el('g', { 'class': 'grid axis' });
            for (var v = 0; v <= max + step / 2; v += step) {
                var y = Y(v);
                grid.appendChild(el('line', { x1: L, x2: W - R, y1: y, y2: y }));
                grid.appendChild(el('text', { x: rtl ? W - R + 8 : L - 8, y: y + 4, 'text-anchor': rtl ? 'start' : 'end' }, axisValue(v, series.format)));
            }
            svg.appendChild(grid);
            svg.appendChild(el('line', { 'class': 'baseline', x1: L, x2: W - R, y1: T + ih, y2: T + ih }));

            var every = Math.ceil(n / Math.max(1, Math.floor(iw / 56)));
            var labels = el('g', { 'class': 'axis' });
            var hits = el('g', {});
            rows.forEach(function (row, i) {
                var value = values[i], x = X(i) + (band - bw) / 2, by = Y(value), h = T + ih - by, r = Math.min(4, bw / 2, h);
                if (h > 0.5) {
                    svg.appendChild(el('path', {
                        'class': 'bar', 'data-i': i,
                        d: 'M' + x + ',' + (T + ih) + 'V' + (by + r) + 'Q' + x + ',' + by + ' ' + (x + r) + ',' + by +
                           'H' + (x + bw - r) + 'Q' + (x + bw) + ',' + by + ' ' + (x + bw) + ',' + (by + r) + 'V' + (T + ih) + 'Z'
                    }));
                }
                if (i % every === 0 || n <= 12) {
                    labels.appendChild(el('text', { x: X(i) + band / 2, y: H - 6, 'text-anchor': 'middle' }, shortLabel(row, data.breakdown)));
                }
                hits.appendChild(el('rect', { 'class': 'hit' + (row.url ? ' link' : ''), 'data-i': i, x: X(i), y: T, width: band, height: ih }));
            });
            var ay = Y(avg);
            svg.appendChild(el('line', { 'class': 'avg', x1: L, x2: W - R, y1: ay, y2: ay }));
            svg.appendChild(labels);
            svg.appendChild(hits);
            layout = { X: X, band: band };
        };

        var hover = function (i) {
            each('.bar', function (bar) {
                var on = Number(bar.getAttribute('data-i'));
                bar.classList.toggle('hot', i !== null && on === i);
                bar.classList.toggle('dim', i !== null && on !== i);
            }, svg);
            each('[data-rv-row].rv-hot', function (row) { row.classList.remove('rv-hot'); });
            if (i === null) { tip.style.display = 'none'; return; }

            var row = data.rows[i], s = seriesIndex();
            Array.prototype.forEach.call(tableRows(row.key), function (tr) { tr.classList.add('rv-hot'); });

            tip.textContent = '';
            var head = document.createElement('b');
            head.className = 'mb-1 block';
            head.textContent = row.label;
            tip.appendChild(head);
            data.series.forEach(function (series, k) {
                var line = document.createElement('div');
                line.className = 'flex justify-between gap-4' + (k === s ? ' font-semibold' : ' opacity-75');
                var name = document.createElement('span');
                name.textContent = series.label;
                var value = document.createElement('span');
                value.textContent = row.values[k];
                line.appendChild(name);
                line.appendChild(value);
                tip.appendChild(line);
            });
            tip.style.display = 'block';

            var box = wrap.getBoundingClientRect(), svgBox = svg.getBoundingClientRect();
            var x = svgBox.left - box.left + layout.X(i) + layout.band / 2 + 12;
            if (x + tip.offsetWidth > box.width - 8) { x -= tip.offsetWidth + 24; }
            tip.style.left = Math.max(0, x) + 'px';
            tip.style.top = (svgBox.top - box.top + 8) + 'px';
        };

        var hitIndex = function (event) {
            var hit = event.target.closest ? event.target.closest('.hit') : null;
            return hit ? Number(hit.getAttribute('data-i')) : null;
        };

        svg.addEventListener('mousemove', function (event) { hover(hitIndex(event)); });
        svg.addEventListener('mouseleave', function () { hover(null); });
        svg.addEventListener('click', function (event) {
            var i = hitIndex(event);
            if (i !== null && data.rows[i].url) { window.location.href = data.rows[i].url; }
        });

        Array.prototype.forEach.call(tabs, function (tab) {
            tab.addEventListener('click', function () {
                metric = tab.getAttribute('data-rv-metric');
                Array.prototype.forEach.call(tabs, function (t) { t.setAttribute('aria-selected', String(t === tab)); });
                hover(null);
                draw();
            });
        });

        draw();
        if (window.ResizeObserver) {
            var width = card.clientWidth;
            new ResizeObserver(function () {
                if (card.clientWidth !== width) { width = card.clientWidth; draw(); }
            }).observe(card);
        }
    });
}());
