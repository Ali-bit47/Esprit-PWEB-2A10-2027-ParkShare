const carteElement = document.querySelector('#carte-evenements');
const lieu = document.querySelector('#lieu-evenement');
const etatCarte = document.querySelector('#etat-carte');
const resultatsCarte = document.querySelector('#resultats-evenements');
const villes = [
    ['Ariana', 36.8625, 10.1956], ['Tunis', 36.8065, 10.1815],
    ['La Marsa', 36.878, 10.325], ['Sidi Bou Saïd', 36.87, 10.341],
    ['Carthage', 36.852, 10.323], ['Ben Arous', 36.754, 10.218],
    ['Manouba', 36.808, 10.096], ['Bizerte', 37.274, 9.873],
    ['Nabeul', 36.453, 10.737], ['Hammamet', 36.399, 10.614],
    ['Zaghouan', 36.402, 10.142], ['Béja', 36.725, 9.182],
    ['Jendouba', 36.501, 8.78], ['Le Kef', 36.174, 8.704],
    ['Siliana', 36.085, 9.37], ['Sousse', 35.8256, 10.6369],
    ['Monastir', 35.777, 10.827], ['Mahdia', 35.504, 11.063],
    ['Kairouan', 35.679, 10.101], ['Kasserine', 35.167, 8.836],
    ['Sidi Bouzid', 35.038, 9.485], ['Sfax', 34.74, 10.76],
    ['Gafsa', 34.425, 8.784], ['Tozeur', 33.92, 8.133],
    ['Kébili', 33.705, 8.969], ['Gabès', 33.881, 10.098],
    ['Médenine', 33.354, 10.505], ['Djerba', 33.807, 10.845],
    ['Tataouine', 32.93, 10.451]
];

const normaliser = texte => texte.trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
const choisirVille = nom => {
    lieu.value = nom;
    lieu.dispatchEvent(new Event('input', {bubbles:true}));
};
let localitesCarte = [];
const cleLieuCarte = texte => normaliser(texte).replace(/[^\p{L}\p{N}]+/gu, '');
const trouverLocaliteCarte = texte => localitesCarte.find(item => item.noms.includes(cleLieuCarte(texte)));
const suggestions = document.querySelector('#villes-tunisie');
function suggestionsCarte() {
    const texte = cleLieuCarte(lieu.value);
    const noms = texte && localitesCarte.length
        ? localitesCarte.filter(item => item.noms.some(nom => nom.includes(texte))).slice(0,12).map(item => item.nom)
        : villes.map(([nom]) => nom);
    suggestions.replaceChildren(...noms.map(nom => new Option(nom)));
}
lieu.addEventListener('input', suggestionsCarte);
for (const [nom] of villes) {
    const option = document.createElement('option');
    option.value = nom;
    suggestions.append(option);
}

if (!window.L) {
    etatCarte.textContent = 'Carte indisponible. La recherche par lieu reste accessible.';
} else {
    const carte = L.map(carteElement, {scrollWheelZoom:false, zoomControl:false, zoomSnap:0.25});
    const tunisie = [[30.1, 7.5], [37.7, 11.7]];
    carte.fitBounds(tunisie);
    L.control.zoom({position:'topleft', zoomInTitle:'Zoom avant', zoomOutTitle:'Zoom arrière'}).addTo(carte);
    const fond = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom:19,
        attribution:'© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(carte);
    fond.on('load', () => { etatCarte.textContent = 'Repères au centre des villes.'; });
    fond.on('tileerror', () => { etatCarte.textContent = 'Certaines tuiles sont indisponibles.'; });
    const reperes = L.layerGroup().addTo(carte);

    function afficherReperes() {
        reperes.clearLayers();
        const cartes = [...resultatsCarte.querySelectorAll('[data-lieu]')];
        const reperesVisibles = new Map(villes.map(ville => [cleLieuCarte(ville[0]), ville]));
        for (const texte of [lieu.value, ...cartes.map(item => item.dataset.lieu)]) {
            const localite = trouverLocaliteCarte(texte);
            if (localite) reperesVisibles.set(cleLieuCarte(localite.nom), [localite.nom,localite.lat,localite.lng]);
        }
        for (const [nom, lat, lng] of reperesVisibles.values()) {
            const ville = normaliser(nom);
            const evenements = cartes.filter(item => {
                const localite = trouverLocaliteCarte(item.dataset.lieu);
                if (localite) return cleLieuCarte(localite.nom) === cleLieuCarte(nom);
                const adresse = normaliser(item.dataset.lieu);
                return adresse.split(/[^a-z0-9]+/).join(' ').includes(ville.split(/[^a-z0-9]+/).join(' '));
            });
            const popup = document.createElement('div');
            const titre = document.createElement('strong');
            titre.textContent = nom;
            popup.append(titre);
            for (const evenement of evenements) {
                const lien = document.createElement('a');
                lien.href = evenement.dataset.detail;
                lien.textContent = evenement.dataset.titre + ' → Voir l’événement';
                popup.append(document.createElement('br'), lien);
            }
            const bouton = document.createElement('button');
            bouton.type = 'button';
            bouton.textContent = 'Filtrer ici';
            bouton.addEventListener('click', () => choisirVille(nom));
            popup.append(document.createElement('br'), bouton);
            const selectionnee = cleLieuCarte(lieu.value) === cleLieuCarte(nom);
            if (!evenements.length && !selectionnee && carte.getZoom() < 11) continue;
            const pastille = document.createElement('span');
            pastille.className = evenements.length ? 'repere-pastille avec-evenements' : 'repere-pastille';
            pastille.textContent = evenements.length === 1 ? evenements[0].dataset.titre
                : evenements.length ? evenements.length + ' événements' : nom;
            const icone = L.divIcon({className:'repere-evenement', html:pastille, iconSize:[0,0]});
            L.marker([lat, lng], {icon:icone, alt:nom, title:nom})
                .bindPopup(popup, {offset:[0,-20]}).addTo(reperes);
        }
    }

    function centrerLieu() {
        const selection = villes.find(([nom]) => normaliser(nom) === normaliser(lieu.value));
        const localite = trouverLocaliteCarte(lieu.value);
        if (localite) carte.setView([localite.lat,localite.lng], 12);
        else if (selection) carte.setView(selection.slice(1), 12);
        else if (!lieu.value.trim()) carte.fitBounds(tunisie);
    }
    lieu.addEventListener('input', centrerLieu);
    carte.on('zoomend', afficherReperes);
    new MutationObserver(afficherReperes).observe(resultatsCarte, {childList:true});
    afficherReperes();

    centrerLieu();
    fetch('lieux-tunisie.json').then(reponse => reponse.json()).then(localites => {
        localitesCarte = localites.map(item => ({
            ...item,noms:[item.nom,...item.alias].map(cleLieuCarte).filter(Boolean)
        }));
        suggestionsCarte();
        afficherReperes();
        centrerLieu();
    }).catch(() => {});
}

document.querySelector('#effacer-lieu').addEventListener('click', () => {
    choisirVille('');
    lieu.focus();
});
