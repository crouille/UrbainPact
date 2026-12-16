/**
 * @file compte.js
 * @brief Pages de compte (connexion, inscription) : bouton « œil » des champs mot de passe,
 *        règles du mot de passe cochées pendant la frappe et vérification de la confirmation.
 */
'use strict';

/* ---------- Bouton « œil » : affiche ou masque le mot de passe ---------- */
document.querySelectorAll('[data-oeil]').forEach(function (bouton) {
    const champ = document.getElementById(bouton.dataset.oeil);
    bouton.addEventListener('click', function () {
        const visible = champ.type === 'password';
        champ.type = visible ? 'text' : 'password';
        bouton.querySelector('.material-symbols-rounded').textContent = visible ? 'visibility_off' : 'visibility';
        bouton.setAttribute('aria-label', visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
    });
});

/* ---------- Inscription : règles du mot de passe et confirmation ---------- */
// Mêmes règles que le pattern du champ ; le serveur les vérifie de nouveau (ControllerUtilisateur)
const criteres = document.getElementById('aide-mot-de-passe');
if (criteres) {
    const champ = document.getElementById('mot_de_passe');
    const confirmation = document.getElementById('confirmation');
    const accord = document.getElementById('accord-mdp');
    const REGLES = {
        longueur: function (v) { return v.length >= 12 && v.length <= 72; },
        majuscule: function (v) { return /\p{Lu}/u.test(v); },
        minuscule: function (v) { return /\p{Ll}/u.test(v); },
        chiffre: function (v) { return /\d/.test(v); },
        special: function (v) { return /[^\p{L}\p{N}]/u.test(v); }
    };

    /** @brief Coche chaque règle respectée et dit si la confirmation est identique. */
    function verifier() {
        criteres.querySelectorAll('[data-critere]').forEach(function (li) {
            const ok = REGLES[li.dataset.critere](champ.value);
            li.classList.toggle('ok', ok);
            li.querySelector('.material-symbols-rounded').textContent = ok ? 'check_circle' : 'radio_button_unchecked';
        });
        accord.hidden = confirmation.value === '';
        const pareil = confirmation.value === champ.value;
        accord.classList.toggle('ok', pareil);
        accord.textContent = pareil ? 'Les mots de passe sont identiques.' : 'Les deux mots de passe ne sont pas identiques.';
    }

    champ.addEventListener('input', verifier);
    confirmation.addEventListener('input', verifier);
    verifier();
}