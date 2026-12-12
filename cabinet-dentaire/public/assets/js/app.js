/* Comportements communs : menu mobile, alertes, confirmations (modale native <dialog>), auto-soumission des filtres. */
(function () {
    'use strict';

    // Menu latéral (mobile / tablette)
    var toggle = document.getElementById('menu-toggle');
    var overlay = document.getElementById('sidebar-overlay');
    if (toggle) {
        toggle.addEventListener('click', function () { document.body.classList.toggle('sidebar-open'); });
    }
    if (overlay) {
        overlay.addEventListener('click', function () { document.body.classList.remove('sidebar-open'); });
    }

    // Fermeture des alertes
    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-dismiss]');
        if (button && button.parentElement) { button.parentElement.remove(); }
    });

    // Confirmation avant action destructrice : <form data-confirm="Message">
    var dialog = document.getElementById('confirm-dialog');
    var pendingForm = null;
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form.hasAttribute || !form.hasAttribute('data-confirm') || !dialog || typeof dialog.showModal !== 'function') {
            return; // sans <dialog> (très vieux navigateur) on soumet directement
        }
        event.preventDefault();
        pendingForm = form;
        document.getElementById('confirm-message').textContent = form.getAttribute('data-confirm');
        dialog.showModal();
    });
    if (dialog) {
        dialog.addEventListener('close', function () {
            if (dialog.returnValue === 'confirm' && pendingForm) {
                var form = pendingForm;
                pendingForm = null;
                form.submit(); // submit() ne redéclenche pas l'événement "submit" : pas de boucle
            }
            dialog.returnValue = '';
        });
    }

    // Filtres qui s'appliquent dès qu'on change la valeur : <select data-autosubmit>
    document.addEventListener('change', function (event) {
        if (event.target.hasAttribute('data-autosubmit') && event.target.form) {
            event.target.form.submit();
        }
    });
})();
