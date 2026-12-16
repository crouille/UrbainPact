/**
 * @file compte.js
 * @brief Bouton « œil » des champs mot de passe : affiche ou masque la saisie.
 */
'use strict';

document.querySelectorAll('[data-oeil]').forEach(function (bouton) {
    const champ = document.getElementById(bouton.dataset.oeil);
    bouton.addEventListener('click', function () {
        const visible = champ.type === 'password';
        champ.type = visible ? 'text' : 'password';
        bouton.querySelector('.material-symbols-rounded').textContent = visible ? 'visibility_off' : 'visibility';
        bouton.setAttribute('aria-label', visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
    });
});