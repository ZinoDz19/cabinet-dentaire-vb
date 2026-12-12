/* Récupère les statistiques (JSON) via fetch() puis dessine les graphiques présents dans la page. */
(function () {
    'use strict';
    var container = document.getElementById('charts');
    if (!container) { return; }

    var data = null;

    function canvas(id) { return document.getElementById(id); }

    function draw() {
        if (!data) { return; }
        var labels = { prevu: 'Prévus', realise: 'Réalisés', annule: 'Annulés' };
        var colors = { prevu: '#2b7de9', realise: '#16a34a', annule: '#dc2626' };

        if (canvas('chart-statuts')) {
            Charts.doughnut(canvas('chart-statuts'), Object.keys(labels).map(function (key) {
                return { label: labels[key], value: data.statuts[key], color: colors[key] };
            }));
        }
        if (canvas('chart-ca')) {
            Charts.bar(canvas('chart-ca'), data.ca_mensuel.map(function (m) {
                return { label: m.label, value: m.montant, color: '#2b7de9' };
            }));
        }
        if (canvas('chart-praticiens')) {
            Charts.hbar(canvas('chart-praticiens'), data.par_praticien.map(function (p, i) {
                return { label: 'Dr ' + p.praticien_nom, value: p.nb_rdv, color: Charts.palette[i % Charts.palette.length] };
            }));
        }
        if (canvas('chart-patients')) {
            Charts.hbar(canvas('chart-patients'), data.top_patients.map(function (p) {
                return { label: p.patient_nom, value: p.nb_rdv, color: '#0f766e' };
            }));
        }
    }

    fetch(container.getAttribute('data-api'), { credentials: 'same-origin' })
        .then(function (response) {
            if (!response.ok) { throw new Error('HTTP ' + response.status); }
            return response.json();
        })
        .then(function (json) { data = json; draw(); })
        .catch(function () {
            container.insertAdjacentHTML('afterbegin', '<p class="alert alert-error">Impossible de charger les graphiques.</p>');
        });

    var resizeTimer = null;
    window.addEventListener('resize', function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(draw, 150);
    });
})();
