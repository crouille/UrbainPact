// Mêmes couleurs que le thème M3 : signalement = tertiaire, idée = primaire
const COULEURS = { signalement: '#224C58', idee: '#296A48' };
const CLASSES_ETAT = { 'signalé': 'm3-badge--signale', 'en cours': 'm3-badge--encours', 'résolu': 'm3-badge--resolu' };

const conteneur = document.getElementById('carte');
const points = JSON.parse(conteneur.dataset.points);

const carte = L.map(conteneur);
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
}).addTo(carte);

const marqueurs = points.map(point => L.circleMarker([point.latitude, point.longitude], {
    radius: 9,
    color: '#FFFFFF',
    weight: 2,
    fillColor: point.signalement ? COULEURS.signalement : COULEURS.idee,
    fillOpacity: 1
}).bindPopup(creerPopup(point)).addTo(carte));

// Cadre la carte sur tous les problèmes, ou sur la France s'il n'y en a aucun
if (marqueurs.length > 0) {
    carte.fitBounds(L.featureGroup(marqueurs).getBounds(), { padding: [40, 40], maxZoom: 16 });
} else {
    carte.setView([46.6, 2.4], 6);
}

/**
 * Construit le contenu de la popup d'un problème.
 * textContent et pas innerHTML : le titre et l'adresse sont saisis par les utilisateurs (XSS).
 */
function creerPopup(point) {
    const popup = document.createElement('div');

    const titre = document.createElement('strong');
    titre.textContent = point.titre;

    const type = document.createElement('p');
    type.className = 'm3-text-muted my-1';
    type.textContent = point.signalement ? 'Signalement' : 'Idée';

    const etat = document.createElement('span');
    etat.className = 'm3-badge ' + (CLASSES_ETAT[(point.etat ?? '').toLowerCase()] ?? 'm3-badge--resolu');
    etat.textContent = point.etat;

    popup.append(titre, type, etat);

    if (point.adresse) {
        const adresse = document.createElement('p');
        adresse.className = 'mb-0 mt-2';
        adresse.textContent = point.adresse;
        popup.append(adresse);
    }
    return popup;
}