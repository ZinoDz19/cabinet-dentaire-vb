/* Bouton "Imprimer" de la facture (pas de JavaScript inline à cause de la politique CSP). */
document.querySelectorAll('[data-print]').forEach(function (button) {
    button.addEventListener('click', function () { window.print(); });
});
