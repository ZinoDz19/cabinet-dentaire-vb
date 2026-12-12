/* Recherche de patients "en direct" : fetch() renvoie le fragment HTML du tableau, sans recharger la page. */
(function () {
    'use strict';
    var input = document.getElementById('patient-search');
    var results = document.getElementById('results');
    if (!input || !results) { return; }

    var timer = null;
    var controller = null;

    input.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(search, 300); // "debounce" : on attend 300 ms après la dernière frappe
    });

    function search() {
        if (controller) { controller.abort(); } // annule la requête précédente devenue inutile
        controller = new AbortController();
        var query = input.value.trim();
        var url = input.getAttribute('data-endpoint') + '?partial=1&q=' + encodeURIComponent(query);

        fetch(url, { signal: controller.signal, headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' })
            .then(function (response) {
                if (!response.ok) { throw new Error('HTTP ' + response.status); }
                return response.text();
            })
            .then(function (html) {
                results.innerHTML = html;
                history.replaceState(null, '', query ? '?q=' + encodeURIComponent(query) : location.pathname);
            })
            .catch(function (error) {
                if (error.name !== 'AbortError') {
                    results.innerHTML = '<p class="empty">Erreur de recherche. Veuillez réessayer.</p>';
                }
            });
    }
})();
