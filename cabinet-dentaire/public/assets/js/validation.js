/*
 * Validation côté client des formulaires <form data-validate>.
 * Règles lues dans les attributs des champs : data-required, data-maxlength, data-type (email|phone|date|time|decimal),
 * data-max="today", data-label (texte du message). IMPORTANT : le serveur revalide toujours tout.
 */
(function () {
    'use strict';

    var rules = {
        email: { test: function (v) { return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v); }, msg: "n'est pas une adresse e-mail valide." },
        phone: { test: function (v) { return /^\+?[0-9 .\-]{8,20}$/.test(v); }, msg: "n'est pas un numéro valide (8 à 20 chiffres)." },
        date: { test: function (v) { return /^\d{4}-\d{2}-\d{2}$/.test(v) && !isNaN(Date.parse(v)); }, msg: "n'est pas une date valide." },
        time: { test: function (v) { return /^([01]\d|2[0-3]):[0-5]\d$/.test(v); }, msg: "n'est pas une heure valide." },
        decimal: { test: function (v) { return /^\d+([.,]\d{1,2})?$/.test(v); }, msg: "doit être un nombre (2 décimales maximum)." }
    };

    function errorFor(field) {
        var value = field.value.trim();
        var label = field.getAttribute('data-label') || 'Ce champ';
        if (field.hasAttribute('data-required') && value === '') { return label + ' est obligatoire.'; }
        if (value === '') { return ''; }
        var max = parseInt(field.getAttribute('data-maxlength'), 10);
        if (max && value.length > max) { return label + ' ne doit pas dépasser ' + max + ' caractères.'; }
        var rule = rules[field.getAttribute('data-type')];
        if (rule && !rule.test(value)) { return label + ' ' + rule.msg; }
        if (field.getAttribute('data-max') === 'today' && value > new Date().toISOString().slice(0, 10)) {
            return label + ' ne peut pas être dans le futur.';
        }
        return '';
    }

    function show(field, message) {
        var holder = field.form.querySelector('[data-error-for="' + field.name + '"]');
        if (holder) { holder.textContent = message; }
        field.classList.toggle('is-invalid', message !== '');
        field.setAttribute('aria-invalid', message !== '' ? 'true' : 'false');
    }

    document.querySelectorAll('form[data-validate]').forEach(function (form) {
        var fields = form.querySelectorAll('input[name], select[name], textarea[name]');
        fields.forEach(function (field) {
            field.addEventListener('blur', function () { show(field, errorFor(field)); });
            field.addEventListener('input', function () { if (field.classList.contains('is-invalid')) { show(field, errorFor(field)); } });
        });
        form.addEventListener('submit', function (event) {
            var firstInvalid = null;
            fields.forEach(function (field) {
                var message = errorFor(field);
                show(field, message);
                if (message && !firstInvalid) { firstInvalid = field; }
            });
            if (firstInvalid) { event.preventDefault(); firstInvalid.focus(); }
        });
    });
})();
