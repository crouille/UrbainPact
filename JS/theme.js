/**
 * @file theme.js
 * @brief Thème clair / sombre : appliqué avant l'affichage (chargé dans <head>), basculé par les boutons [data-bouton-theme].
 *
 * Choix mémorisé dans le navigateur ; à la première visite, on suit le réglage du système.
 */
(function () {
    'use strict';

    var CLE = 'urbainpact-theme';

    /** @brief Lit le thème mémorisé (null si absent ou stockage indisponible). */
    function lire() {
        try { return localStorage.getItem(CLE); } catch (e) { return null; }
    }

    /** @brief Mémorise le thème, sans erreur si le stockage est bloqué. */
    function ecrire(theme) {
        try { localStorage.setItem(CLE, theme); } catch (e) { /* navigation privée : le choix ne sera pas gardé */ }
    }

    var systemeSombre = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
    var theme = lire() || (systemeSombre ? 'dark' : 'light');
    document.documentElement.setAttribute('data-bs-theme', theme);

    /** @brief Le bouton montre l'action possible : la lune en clair, le soleil en sombre. */
    function majBouton(bouton) {
        var sombre = theme === 'dark';
        bouton.querySelector('.material-symbols-rounded').textContent = sombre ? 'light_mode' : 'dark_mode';
        bouton.setAttribute('aria-label', sombre ? 'Passer au thème clair' : 'Passer au thème sombre');
        bouton.title = bouton.getAttribute('aria-label');
    }

    // Un bouton dans le rail (grand écran) et un dans l'en-tête (petit écran)
    document.addEventListener('DOMContentLoaded', function () {
        var boutons = document.querySelectorAll('[data-bouton-theme]');
        boutons.forEach(function (bouton) {
            majBouton(bouton);
            bouton.addEventListener('click', function () {
                theme = theme === 'dark' ? 'light' : 'dark';
                document.documentElement.setAttribute('data-bs-theme', theme);
                ecrire(theme);
                boutons.forEach(majBouton);
            });
        });
    });
})();
