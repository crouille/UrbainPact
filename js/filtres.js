// Envoie le formulaire des filtres dès qu'un filtre change.
// Le bouton Appliquer ne reste utile que pour les visiteurs sans JavaScript : on le cache.
const formulaireFiltres = document.getElementById('form-filtres');
formulaireFiltres.addEventListener('change', () => formulaireFiltres.submit());
formulaireFiltres.querySelector('button[type="submit"]').hidden = true;
