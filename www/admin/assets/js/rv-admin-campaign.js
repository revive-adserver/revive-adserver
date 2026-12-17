/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+

Campaign properties (campaign-edit.php) in the Twig layout: the behaviour of
the legacy initCampaignForm() and its helpers (ox.ui.js, datecheck.js), with
no dependencies. The page passes its constants and strings as JSON in
<script id="rv-campaign-config">.

Sections, rows and notes are shown and hidden through their hidden
attribute; their ids are the ones campaign-edit.php gives them.
*/
(function () {
    'use strict';

    var configEl = document.getElementById('rv-campaign-config');
    if (!configEl) { return; }
    var C = JSON.parse(configEl.textContent);
    var form = document.getElementById(C.formId);
    if (!form) { return; }

    var byId = function (id) { return document.getElementById(id); };
    var all = function (sel) { return Array.prototype.slice.call(document.querySelectorAll(sel)); };
    var show = function (els, on) {
        (Array.isArray(els) ? els : [els]).forEach(function (el) { if (el) { el.hidden = !on; } });
    };
    var ids = function () { return Array.prototype.map.call(arguments, byId).filter(Boolean); };
    var checked = function (id) { var el = byId(id); return !!(el && el.checked); };

    /* Numbers: booked figures are shown with thousands separators, as max_formatNumberIgnoreDecimals() */
    function toNumber(value) {
        var s = String(value).split(C.thousands).join('');
        if (C.decimal !== '.') { s = s.split(C.decimal).join('.'); }
        var n = parseFloat(s);
        return isNaN(n) ? null : n;
    }
    function formatInt(n) {
        var s = String(Math.trunc(Math.abs(n)));
        var out = s.replace(/\B(?=(\d{3})+(?!\d))/g, C.thousands);
        return (n < 0 ? '-' : '') + out;
    }
    function formFormat(field, allowZero) {
        if (!field) { return; }
        if (field.value === '' || (Number(toNumber(field.value)) === 0 && !allowZero)) { field.value = '-'; }
        if (field.value !== '-') {
            var n = toNumber(field.value);
            field.value = n === null ? '' : formatInt(n);
        }
    }
    function formUnFormat(field) {
        if (!field) { return; }
        if (field.value !== '-' && field.value !== '') {
            var n = toNumber(field.value);
            field.value = n === null ? '' : String(Math.trunc(n));
        } else {
            field.value = '';
        }
    }
    // Digits only, as maskNonNumeric()
    function maskNonNumeric(el) {
        if (!el) { return; }
        el.addEventListener('beforeinput', function (e) {
            if (e.data && /\D/.test(e.data)) { e.preventDefault(); }
        });
    }

    /* Campaign type, as getCampaignType() */
    function campaignType() {
        if (ids('priority-h', 'priority-e', 'priority-l').length) {
            if (checked('priority-h')) {
                var high = byId('high_priority_value');
                var p = high ? Number(high.value) : NaN;
                var contractEcpm = form.elements.contract_ecpm_enabled;
                return contractEcpm && contractEcpm.value == 1 && p >= C.PRIORITY_ECPM_FROM && p <= C.PRIORITY_ECPM_TO
                    ? C.CAMPAIGN_TYPE_CONTRACT_ECPM : C.CAMPAIGN_TYPE_CONTRACT_NORMAL;
            }
            if (checked('priority-e')) { return C.CAMPAIGN_TYPE_OVERRIDE; }
            if (checked('priority-l')) {
                var remnantEcpm = form.elements.remnant_ecpm_enabled;
                return remnantEcpm && remnantEcpm.value == 1 ? C.CAMPAIGN_TYPE_ECPM : C.CAMPAIGN_TYPE_REMNANT;
            }
            return null;
        }
        var type = byId('campaign_type');
        return type ? Number(type.value) : null;
    }
    var isType = function (type) { return Array.prototype.slice.call(arguments, 1).indexOf(type) !== -1; };

    var pricing = function () { var el = byId('pricing_revenue_type'); return el ? el.value : ''; };
    var pricingIs = function (model) { return model !== null && model !== undefined && String(model) === pricing(); };

    var limits = [
        { field: 'impressions', unlimited: 'impr_unlimited', note: 'impr-disabled-note', model: C.MODEL_CPM, rows: 'pricing_impr_booked' },
        { field: 'clicks', unlimited: 'click_unlimited', note: 'click-disabled-note', model: C.MODEL_CPC, rows: 'pricing_click_booked' },
        { field: 'conversions', unlimited: 'conv_unlimited', note: 'conv-disabled-note', model: C.MODEL_CPA, rows: 'pricing_conv_booked' }
    ];

    /* Booked figures */
    function unlimitedUpdate(unlimitedField, limitField, focus) {
        if (!unlimitedField || !limitField) { return; }
        if (unlimitedField.checked) {
            limitField.value = '-';
            limitField.disabled = true;
        } else {
            if (limitField.value === '-') { limitField.value = ''; }
            limitField.disabled = false;
            if (focus) { limitField.focus(); }
        }
    }

    function updateRemainingNote(field, unlimitedField) {
        if (!field) { return; }
        var span = byId(field.name + '_remaining_span');
        if (!span) { return; }
        var booked = field.value === '-' ? 0 : toNumber(field.value);
        var unlimited = unlimitedField && unlimitedField.checked;
        if (!unlimited && booked !== null && booked >= 0) {
            var count = byId(field.name + '_remaining_count');
            if (count) { count.textContent = formatInt(booked - (C.delivered[field.name] || 0)); }
            span.hidden = false;
        } else {
            span.hidden = true;
        }
    }

    function limitIsSet(field, unlimitedField) {
        return !!field && !!unlimitedField && !unlimitedField.checked && field.value !== '' && field.value !== '-';
    }

    function hasAnyLimitSet() {
        var model = pricing();
        if (model === '' || pricingIs(C.MODEL_MT)) { return false; }
        // CPM checks impressions, CPC adds clicks, CPA adds conversions
        var upTo = pricingIs(C.MODEL_CPM) ? 1 : pricingIs(C.MODEL_CPC) ? 2 : pricingIs(C.MODEL_CPA) ? 3 : 0;
        return limits.slice(0, upTo).some(function (l) { return limitIsSet(byId(l.field), byId(l.unlimited)); });
    }

    function showLimitDisabledNotes() {
        limits.forEach(function (l) { show(byId(l.note), pricingIs(l.model)); });
        if (pricingIs(C.MODEL_MT)) { limits.forEach(function (l) { show(byId(l.note), false); }); }
    }

    /* Sections */
    function updatePricingSection() {
        var revenueRows = all('[id^="pricing_revenue_row"]');
        limits.forEach(function (l) { show(all('[id^="' + l.rows + '"]'), false); });

        var upTo = pricingIs(C.MODEL_CPM) ? 1 : pricingIs(C.MODEL_CPC) ? 2 : pricingIs(C.MODEL_CPA) ? 3 : 0;
        limits.slice(0, upTo).forEach(function (l) {
            unlimitedUpdate(byId(l.unlimited), byId(l.field), false);
            updateRemainingNote(byId(l.field), byId(l.unlimited));
            show(all('[id^="' + l.rows + '"]'), true);
        });
        show(revenueRows, upTo > 0 || pricingIs(C.MODEL_MT));
    }

    function updateDateAndLimitsAndType() {
        var type = campaignType();
        var limitFields = limits.map(function (l) { return byId(l.field); }).filter(Boolean);
        var unlimitedBoxes = limits.map(function (l) { return byId(l.unlimited); }).filter(Boolean);
        var bothSetNotes = ids('excl-limit-date-both-set', 'low-limit-date-both-set', 'ecpm-limit-date-both-set');
        var limitNotes = ids('impr-disabled-note', 'click-disabled-note', 'conv-disabled-note');
        var endSpecific = byId('endSet_specific');
        var dateSet = !!(endSpecific && endSpecific.checked);
        var limitClicked = unlimitedBoxes.some(function (b) { return !b.checked; });

        if (isType(type, C.CAMPAIGN_TYPE_REMNANT, C.CAMPAIGN_TYPE_ECPM, C.CAMPAIGN_TYPE_OVERRIDE)) {
            show(bothSetNotes, false);
            if (dateSet) {
                limitFields.forEach(function (f) { f.value = ''; f.disabled = true; });
                unlimitedBoxes.forEach(function (b) { b.checked = true; b.disabled = true; });
                showLimitDisabledNotes();
            } else {
                unlimitedBoxes.forEach(function (b) { b.disabled = false; });
                show(limitNotes, false);
                if (endSpecific) { endSpecific.disabled = limitClicked; }
                show(byId('date-section-limit-date-set'), limitClicked);
            }
        } else {
            unlimitedBoxes.forEach(function (b) { b.disabled = false; });
            if (endSpecific) { endSpecific.disabled = false; }
            show(limitNotes, false);
            show(byId('date-section-limit-date-set'), false);

            // A contract campaign with both an end date and a limit cannot be override or remnant
            var both = isType(type, C.CAMPAIGN_TYPE_CONTRACT_NORMAL, C.CAMPAIGN_TYPE_CONTRACT_ECPM) && dateSet && limitClicked;
            show(bothSetNotes, both);
            ids('priority-e', 'priority-l').forEach(function (r) { r.disabled = both; });
        }
        updatePricingSection();
    }

    function updateDateSection() {
        show(byId('specificStartDateSpan'), !checked('startSet_immediate'));
        show(byId('specificEndDateSpan'), !checked('endSet_immediate'));
    }

    function updatePrioritySection() {
        var high = byId('sect_priority_high');
        var lowExcl = byId('sect_priority_low_excl');
        var type = campaignType();

        if (isType(type, C.CAMPAIGN_TYPE_REMNANT, C.CAMPAIGN_TYPE_ECPM)) {
            show(high, false);
            if (type === C.CAMPAIGN_TYPE_REMNANT) { show(lowExcl, true); }
        } else if (type === C.CAMPAIGN_TYPE_OVERRIDE) {
            show(high, false);
            show(lowExcl, true);
        } else if (isType(type, C.CAMPAIGN_TYPE_CONTRACT_NORMAL, C.CAMPAIGN_TYPE_CONTRACT_ECPM)) {
            show(lowExcl, false);
            // With an end date and a limit the distribution is automatic; otherwise ask for a daily limit
            show(byId('high_distribution_span'), !(checked('endSet_specific') && hasAnyLimitSet()));
            show(high, true);
        }
    }

    function updateTypeForm() {
        var type = campaignType();
        var sections = ids('sect_date', 'sect_pricing', 'sect_cap', 'sect_misc');

        updateDateAndLimitsAndType();

        if (isType(type, C.CAMPAIGN_TYPE_CONTRACT_NORMAL, C.CAMPAIGN_TYPE_OVERRIDE, C.CAMPAIGN_TYPE_CONTRACT_ECPM,
            C.CAMPAIGN_TYPE_REMNANT, C.CAMPAIGN_TYPE_ECPM)) {
            show(sections, true);
            updateDateSection();
            updatePricingSection();
            updatePrioritySection();
        } else {
            show(sections, false);
            show(ids('sect_priority_low_excl', 'sect_priority_high'), false);
        }

        var ecpm = isType(type, C.CAMPAIGN_TYPE_ECPM, C.CAMPAIGN_TYPE_CONTRACT_ECPM);
        if (ecpm) { show(byId('sect_priority_low_excl'), false); }
        show(all('[id^="sect_priority_ecpm"]'), ecpm);

        var remnantEcpm = type === C.CAMPAIGN_TYPE_ECPM;
        show(all('[id^="ecpm_min_row"]'), remnantEcpm);
        show(byId('remnant_ecpm_note'), remnantEcpm);
        show(byId('contract_ecpm_note'), !remnantEcpm);
    }

    // The description of the selected type, under its radio
    function updateTypeNotes() {
        var selected = ids('priority-h', 'priority-e', 'priority-l').filter(function (r) { return r.checked; })[0];
        if (!selected) { return; }
        all('[id^="info-priority"]').forEach(function (info) { info.hidden = info.id !== 'info-' + selected.id; });
    }

    /* eCPM, recalculated by campaign-edit.php?ajax=true */
    function updateEcpm(userTriggered) {
        var target = byId('ecpm_val');
        if (!target) { return; }
        var val = function (id) { var el = byId(id); return el ? el.value : ''; };
        var params = new URLSearchParams({
            ajax: 'true',
            clientid: form.elements.clientid ? form.elements.clientid.value : '',
            campaignid: form.elements.campaignid ? form.elements.campaignid.value : '',
            revenue_type: val('pricing_revenue_type'),
            revenue: val('revenue') || '0.0',
            impressions: C.delivered.impressions,
            clicks: C.delivered.clicks,
            conversions: C.delivered.conversions,
            start: val('start'),
            end: val('end')
        });
        fetch('campaign-edit.php?' + params.toString(), { credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.text() : Promise.reject(r.status); })
            .then(function (html) {
                target.textContent = html.trim();
                target.dispatchEvent(new CustomEvent('ecpmUpdate', { detail: { userTriggered: userTriggered } }));
            })
            .catch(function () {});
    }

    /* Submit checks, as campaignFormPriorityCheck() and campaignFormDatesRangeCheck() */
    function priorityCheck() {
        var type = campaignType();
        var weight = byId('weight');
        var noWeight = !parseInt(weight ? weight.value : '', 10);
        if (isType(type, C.CAMPAIGN_TYPE_CONTRACT_NORMAL, C.CAMPAIGN_TYPE_OVERRIDE, C.CAMPAIGN_TYPE_CONTRACT_ECPM)) {
            if (type === C.CAMPAIGN_TYPE_OVERRIDE && noWeight) {
                return window.confirm(C.strings.overrideNoWeight);
            }
            var target = byId('target_value');
            if (type !== C.CAMPAIGN_TYPE_OVERRIDE && (checked('endSet_immediate') || !hasAnyLimitSet())
                && !parseInt(target ? target.value : '', 10)) {
                return window.confirm(C.strings.noTarget);
            }
        }
        if (type === C.CAMPAIGN_TYPE_REMNANT && noWeight) {
            return window.confirm(C.strings.remnantNoWeight);
        }
        if (isType(type, C.CAMPAIGN_TYPE_ECPM, C.CAMPAIGN_TYPE_CONTRACT_ECPM)) {
            var revenue = parseFloat(byId('revenue') ? byId('revenue').value : '');
            if (!revenue || revenue <= 0) { return window.confirm(C.strings.ecpmNoRevenue); }
        }
        return true;
    }

    // The date inputs submit YYYY-MM-DD (native, or hidden behind rv-admin-date.js);
    // check that a chosen date is there and the range is right
    var focusDate = function (el) { (el.rvDisplay || el).focus(); };
    function datesRangeCheck() {
        var start = byId('start');
        var end = byId('end');
        var startOn = checked('startSet_specific');
        var endOn = checked('endSet_specific');
        if (startOn && start && !start.value) { window.alert(C.strings.invalidStart); focusDate(start); return false; }
        if (endOn && end && !end.value) { window.alert(C.strings.invalidEnd); focusDate(end); return false; }
        if (startOn && endOn && start && end && end.value < start.value) {
            window.alert(C.strings.endBeforeStart);
            focusDate(end);
            return false;
        }
        return true;
    }

    /* Wiring */
    ids('priority-h', 'priority-e', 'priority-l').forEach(function (radio) {
        radio.addEventListener('click', function () { updateTypeNotes(); updateTypeForm(); });
    });

    maskNonNumeric(byId('weight'));

    var revenueType = byId('pricing_revenue_type');
    if (revenueType) {
        revenueType.addEventListener('change', function () {
            updatePricingSection();
            updateDateAndLimitsAndType();
        });
    }

    limits.forEach(function (l) {
        var field = byId(l.field);
        var unlimited = byId(l.unlimited);
        if (!field || !unlimited) { return; }
        maskNonNumeric(field);
        field.addEventListener('focus', function () { formUnFormat(field); });
        field.addEventListener('keyup', function () { updateRemainingNote(field); updatePrioritySection(); });
        field.addEventListener('blur', function () {
            formFormat(field, true);
            updateRemainingNote(field);
            updatePrioritySection();
        });
        unlimited.addEventListener('click', function () {
            unlimitedUpdate(unlimited, field, true);
            updateRemainingNote(field, unlimited);
        });
    });

    ['pricing_revenue_type', 'revenue', 'start', 'end', 'high_priority_value'].forEach(function (id) {
        var el = byId(id);
        if (el) { el.addEventListener('change', function () { updateEcpm(true); }); }
    });
    all('input[id$="Set_immediate"]').forEach(function (el) {
        el.addEventListener('change', function () { updateEcpm(true); });
    });

    ids('priority-e', 'endSet_immediate', 'endSet_specific', 'impr_unlimited', 'click_unlimited', 'conv_unlimited')
        .forEach(function (el) {
            el.addEventListener('click', function () { updateDateAndLimitsAndType(); updatePrioritySection(); });
        });

    var highPriority = byId('high_priority_value');
    if (highPriority) { highPriority.addEventListener('change', updateTypeForm); }

    ids('startSet_immediate', 'startSet_specific', 'endSet_immediate', 'endSet_specific').forEach(function (el) {
        el.addEventListener('click', updateDateSection);
    });

    // "Start immediately" / "Don't expire" clear the date; picking a date selects "Set specific date"
    [['start', 'startSet'], ['end', 'endSet']].forEach(function (pair) {
        var date = byId(pair[0]);
        var immediate = byId(pair[1] + '_immediate');
        var specific = byId(pair[1] + '_specific');
        if (immediate && date) {
            immediate.addEventListener('click', function () {
                if (date.value === '') { return; }
                date.value = '';
                date.dispatchEvent(new Event('change', { bubbles: true }));
            });
        }
        if (date) {
            date.addEventListener('change', function () {
                if (date.value === '' && immediate) { immediate.checked = true; } else if (specific) { specific.checked = true; }
                updateDateSection();
                if (pair[0] === 'end') { updatePrioritySection(); }
            });
        }
    });

    form.addEventListener('submit', function (e) {
        if (e.defaultPrevented) { return; }
        limits.forEach(function (l) { formUnFormat(byId(l.field)); });
        if (!priorityCheck() || !datesRangeCheck()) {
            e.preventDefault();
            limits.forEach(function (l) { formFormat(byId(l.field), true); });
        }
    });

    // Initial state
    updateEcpm(false);
    limits.forEach(function (l) { formFormat(byId(l.field), true); });
    updateTypeForm();
    updateTypeNotes();
}());
