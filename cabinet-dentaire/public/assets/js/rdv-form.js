/* Formulaire de rendez-vous : vérifie la disponibilité du créneau via l'API JSON (fetch). */
(function () {
    'use strict';
    var form = document.getElementById('rdv-form');
    var box = document.getElementById('availability');
    if (!form || !box) { return; }

    var names = ['praticien_id', 'date', 'heure', 'duree'];
    var timer = null;
    var controller = null;

    names.forEach(function (name) {
        form.elements[name].addEventListener('change', check);
    });
    check();

    function check() {
        clearTimeout(timer);
        timer = setTimeout(run, 150);
    }

    function run() {
        var params = new URLSearchParams();
        params.set('patient_id', form.elements['patient_id'].value || '1'); // non utilisé pour la disponibilité
        for (var i = 0; i < names.length; i++) {
            var value = form.elements[names[i]].value;
            if (!value) { return; } // formulaire incomplet : on n'interroge pas le serveur
            params.set(names[i], value);
        }
        var exclude = form.getAttribute('data-exclude');
        if (exclude) { params.set('exclude_id', exclude); }

        if (controller) { controller.abort(); }
        controller = new AbortController();
        fetch(form.getAttribute('data-api') + '?' + params.toString(), { signal: controller.signal, credentials: 'same-origin' })
            .then(function (response) { return response.json(); })
            .then(function (data) {
                var text = data.message || data.error || 'Vérification impossible.';
                if (data.busy && data.busy.length) {
                    text += ' Créneaux déjà pris ce jour : ' + data.busy.map(function (b) { return b.debut + '–' + b.fin; }).join(', ') + '.';
                }
                box.textContent = text;
                box.className = 'availability ' + (data.available ? 'ok' : 'ko');
            })
            .catch(function (error) {
                if (error.name !== 'AbortError') {
                    box.textContent = 'Vérification de disponibilité impossible pour le moment.';
                    box.className = 'availability';
                }
            });
    }
})();
