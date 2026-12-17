/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+

Client-side validation of the QuickForm forms in the Twig layout
(lib/templates/twig/form/form.html.twig), replacing jquery.validate and
ox.form.js. The rules come from OA_Admin_UI_Component_Form::
getClientValidationRules() in the form's data-rv-rules attribute, with the
semantics the legacy jQuery adaptors gave them:

  required, minlength, maxlength, email, numeric (digits), nonzero (>= 1),
  decimal (a number), min, max, decimalplaces, unique, compare (equal to),
  url (starts with http:// or https://, as the settings forms checked)

As with jquery.validate, rules other than "required" accept an empty value,
and disabled or hidden fields are not validated. A rule with "when"
({name, value}, see OA_Admin_UI_Component_Form::addClientRule()) applies
only while that field has that value. Errors show under the field
and in the form's #errors_{id} box; after the first submit, fields are
validated again as they change.

Page modules can validate a form themselves with RVForm.validate(form).

Classes written here end up in the generated stylesheet: write them out in full.
*/
(function () {
    'use strict';

    if (window.RVForm) { return; }

    var NUMBER = /^-?(?:\d+|\d{1,3}(?:,\d{3})+)?(?:\.\d+)?$/;
    var EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    var ERROR_CLASS = { INPUT: 'input-error', SELECT: 'select-error', TEXTAREA: 'textarea-error' };

    function controls(form, name) {
        var field = form.elements.namedItem(name);
        if (!field) { return []; }
        return field instanceof Element ? [field] : Array.prototype.slice.call(field);
    }

    function isActive(el) {
        return !el.disabled && el.type !== 'hidden' && el.getClientRects().length > 0;
    }

    function valueOf(els) {
        var el = els[0];
        if (el.type === 'checkbox' || el.type === 'radio') {
            var checked = els.filter(function (c) { return c.checked; });
            return checked.length ? checked[0].value : '';
        }
        return el.value;
    }

    var checks = {
        required: function (value, els) {
            if (els[0].type === 'checkbox' || els[0].type === 'radio') {
                return els.some(function (c) { return c.checked; });
            }
            return value.trim().length > 0;
        },
        minlength: function (value, els, format) { return value.length >= Number(format); },
        maxlength: function (value, els, format) { return value.length <= Number(format); },
        email: function (value) { return EMAIL.test(value.trim()); },
        url: function (value) { return /^https?:\/\//i.test(value.trim()); },
        numeric: function (value) { return /^\d+$/.test(value); },
        nonzero: function (value) { return NUMBER.test(value) && parseFloat(value.replace(/,/g, '')) >= 1; },
        decimal: function (value) { return NUMBER.test(value); },
        min: function (value, els, format) { return parseFloat(value) >= Number(format); },
        max: function (value, els, format) { return parseFloat(value) <= Number(format); },
        decimalplaces: function (value, els, format) {
            return new RegExp('^\\d+(\\.\\d{1,' + Number(format) + '})?$').test(value);
        },
        unique: function (value, els, format) { return (format || []).indexOf(value) === -1; },
        compare: function (value, els, format, rule, form) {
            var other = controls(form, (rule.dependent || [])[0]);
            return !other.length || value === valueOf(other);
        }
    };

    // The rules that fail for a field, given its current value
    function fieldErrors(form, name, rules) {
        var els = controls(form, name).filter(isActive);
        if (!els.length) { return []; }
        var value = valueOf(els);
        var empty = !checks.required(value, els);
        return rules.filter(function (rule) {
            var check = checks[rule.type];
            if (!check || (empty && rule.type !== 'required')) { return false; }
            if (rule.when) {
                var other = controls(form, rule.when.name);
                if (!other.length || valueOf(other) !== rule.when.value) { return false; }
            }
            return !check(value, els, rule.format, rule, form);
        });
    }

    function errorBox(form, el) {
        var box = form.querySelector('[data-rv-error-for="' + CSS.escape(el.id) + '"]');
        if (!box) {
            box = document.createElement('p');
            box.className = 'mt-1 text-[13px] text-error';
            box.setAttribute('data-rv-error-for', el.id);
            (el.closest('label') || el).insertAdjacentElement('afterend', box);
        }
        return box;
    }

    function show(form, name, failed) {
        controls(form, name).forEach(function (el, i) {
            var cls = ERROR_CLASS[el.tagName];
            if (cls && el.type !== 'checkbox' && el.type !== 'radio') { el.classList.toggle(cls, failed.length > 0); }
            if (failed.length) { el.setAttribute('aria-invalid', 'true'); } else { el.removeAttribute('aria-invalid'); }
            // One message per field: under its first control
            if (i === 0 && el.id) {
                var box = errorBox(form, el);
                box.textContent = failed.length ? failed[0].message : '';
                box.hidden = !failed.length;
                if (failed.length) { el.setAttribute('aria-describedby', box.id || (box.id = el.id + '-error')); }
            }
        });
    }

    function rulesOf(form) {
        if (!form._rvRules) {
            var byName = {};
            JSON.parse(form.getAttribute('data-rv-rules') || '[]').forEach(function (rule) {
                (byName[rule.name] = byName[rule.name] || []).push(rule);
            });
            form._rvRules = byName;
        }
        return form._rvRules;
    }

    // Validates the whole form, shows the errors and returns the first invalid control, or null
    function validate(form) {
        var rules = rulesOf(form);
        var first = null;
        Object.keys(rules).forEach(function (name) {
            var failed = fieldErrors(form, name, rules[name]);
            show(form, name, failed);
            if (failed.length && !first) { first = controls(form, name).filter(isActive)[0] || null; }
        });
        var summary = document.getElementById('errors_' + form.id);
        if (summary) { summary.hidden = !first; }
        return first;
    }

    function init(form) {
        var rules = rulesOf(form);
        if (!Object.keys(rules).length) { return; }
        var submitted = false;

        form.addEventListener('submit', function (e) {
            submitted = true;
            var invalid = validate(form);
            if (invalid) {
                e.preventDefault();
                e.stopImmediatePropagation();
                invalid.focus();
            }
        });

        var recheck = function (e) {
            var name = e.target.name;
            if (!submitted || !name) { return; }
            // The field, and the fields whose rules depend on its value
            Object.keys(rules).forEach(function (other) {
                if (other === name || rules[other].some(function (rule) { return rule.when && rule.when.name === name; })) {
                    show(form, other, fieldErrors(form, other, rules[other]));
                }
            });
            var summary = document.getElementById('errors_' + form.id);
            if (summary) { summary.hidden = !form.querySelector('[aria-invalid="true"]'); }
        };
        form.addEventListener('input', recheck);
        form.addEventListener('change', recheck);
    }

    window.RVForm = { validate: validate };

    var start = function () { document.querySelectorAll('form[data-rv-rules]').forEach(init); };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
}());
