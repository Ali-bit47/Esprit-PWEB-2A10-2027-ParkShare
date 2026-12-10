const champLieuParking = document.querySelector('#lieu-proposition');
const parkingPropose = document.querySelector('#parking-propose');
const apercuParking = document.querySelector('#apercu-parking');
const aideParking = document.querySelector('#parking-disponible');
const listeLocalites = document.querySelector('#localites-proposition');
const localiteId = document.querySelector('#localite-id');
const formulaireParking = parkingPropose.form;
const normaliserLieu = texte => texte.trim().toLowerCase().normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '').replaceAll('ariena', 'ariana').replace(/[^\p{L}\p{N}]+/gu,'');
let catalogueLocalites = [];
let chargementParkings;
let selectionInitiale = Number(parkingPropose.dataset.selection);
let villeCliquee;
let pointClique;
let carteLieu;
let repereLieu;
const aideCarteLieu = document.querySelector('#aide-carte-lieu');

function afficherLocaliteSurCarte(ville, zoomer) {
    if (!carteLieu || !ville) return;
    const position = pointClique ?? [ville.lat, ville.lng];
    if (repereLieu) repereLieu.setLatLng(position);
    else repereLieu = L.circleMarker(position, {
        radius:8, color:'#fff', weight:2, fillColor:'#e75c30', fillOpacity:1
    }).addTo(carteLieu);
    const etiquette = document.createElement('span');
    etiquette.textContent = ville.nom;
    repereLieu.unbindTooltip().bindTooltip(etiquette);
    if (zoomer) carteLieu.setView(position, 16);
    aideCarteLieu.textContent = 'Lieu sélectionné · ' + ville.nom;
}

function initialiserCarteLieu() {
    if (!window.L) {
        aideCarteLieu.textContent = 'Carte indisponible. Vous pouvez saisir le lieu.';
        return;
    }
    const limitesTunisie = L.latLngBounds([[30.2,7.5],[37.6,11.7]]);
    carteLieu = L.map('carte-lieu-proposition', {
        scrollWheelZoom:false,
        maxBounds:limitesTunisie,
        maxBoundsViscosity:1
    }).fitBounds(limitesTunisie);
    carteLieu.setMinZoom(carteLieu.getZoom());
    const fondCarteLieu = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom:19,
        attribution:'© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(carteLieu);
    fondCarteLieu.on('tileerror', () => {
        aideCarteLieu.textContent = 'Le fond de carte est indisponible. Vous pouvez saisir le lieu.';
    });
    carteLieu.on('click', ({latlng}) => selectionnerPoint(latlng));
}

function selectionnerPoint(position) {
    if (!carteLieu.options.maxBounds.contains(position)) {
        aideCarteLieu.textContent = 'Choisissez un lieu dans la zone de la Tunisie.';
        return;
    }
    if (!catalogueLocalites.length) {
        aideCarteLieu.textContent = 'Les localités sont en cours de chargement ou indisponibles.';
        return;
    }

    let distanceMin = Infinity;
    let proche;
    for (const ville of catalogueLocalites) {
        const distance = carteLieu.distance(position, [ville.lat,ville.lng]);
        if (distance < distanceMin) {
            proche = ville;
            distanceMin = distance;
        }
    }
    if (!proche || distanceMin > 30000) {
        aideCarteLieu.textContent = 'Aucune localité proche de ce point. Choisissez un lieu en Tunisie.';
        return;
    }

    choisirLocalite(proche, position);
}

const boutonMaPlace = document.querySelector('#ma-place');
boutonMaPlace.addEventListener('click', () => {
    if (!navigator.geolocation || !carteLieu) {
        aideCarteLieu.textContent = 'La localisation est indisponible. Vous pouvez saisir votre lieu.';
        return;
    }

    boutonMaPlace.disabled = true;
    aideCarteLieu.textContent = 'Recherche de votre position…';
    navigator.geolocation.getCurrentPosition(
        ({coords}) => {
            boutonMaPlace.disabled = false;
            selectionnerPoint([coords.latitude, coords.longitude]);
        },
        erreur => {
            boutonMaPlace.disabled = false;
            aideCarteLieu.textContent = erreur.code === 1
                ? 'Autorisez la localisation dans le navigateur, ou choisissez un lieu sur la carte.'
                : 'Position introuvable. Choisissez un lieu sur la carte.';
        },
        {timeout:10000, maximumAge:60000}
    );
});

function matchingLocalites(texte) {
    if (!texte) return [];
    return catalogueLocalites.filter(ville => ville.noms.some(nom => nom.includes(texte)));
}

function choisirLocalite(ville, position = null) {
    villeCliquee = ville;
    pointClique = position;
    champLieuParking.value = ville.nom;
    listeLocalites.hidden = true;
    actualiserParkings(true);
}

function suggestionsCarte() {
    const texte = normaliserLieu(champLieuParking.value);
    return matchingLocalites(texte).sort((a, b) => rang(a) - rang(b)).slice(0, 8);

    function rang(ville) {
        if (ville.noms.includes(texte)) return 0;
        return ville.noms.some(nom => nom.startsWith(texte)) ? 1 : 2;
    }
}

function afficherSuggestions() {
    const suggestions = champLieuParking.value.trim().length >= 2 ? suggestionsCarte() : [];
    listeLocalites.replaceChildren(...suggestions.map(ville => {
        const ligne = document.createElement('li');
        const bouton = document.createElement('button');
        bouton.type = 'button';
        bouton.textContent = ville.nom;
        bouton.addEventListener('click', () => choisirLocalite(ville));
        ligne.append(bouton);
        return ligne;
    }));
    listeLocalites.hidden = !suggestions.length;
}

function chercherLieu() {
    const texte = normaliserLieu(champLieuParking.value);
    const suggestions = suggestionsCarte();
    if (!suggestions.length) {
        aideCarteLieu.textContent = 'Aucun lieu trouvé. Essayez une ville ou un quartier de Tunisie.';
        return;
    }
    const correspondances = suggestions.filter(ville => ville.noms.includes(texte));
    if (correspondances.length === 1) {
        choisirLocalite(correspondances[0]);
        return;
    }
    afficherSuggestions();
    aideCarteLieu.textContent = 'Choisissez un lieu dans les suggestions pour centrer la carte.';
}

async function actualiserParkings(zoomer = false) {
    const texte = normaliserLieu(champLieuParking.value);
    const suggestions = matchingLocalites(texte);
    const ville = villeCliquee?.noms.includes(texte)
        ? villeCliquee
        : suggestions.find(item => item.noms.includes(texte));
    afficherLocaliteSurCarte(ville, zoomer === true);
    chargementParkings?.abort();
    const selection = Number(parkingPropose.value) || selectionInitiale;
    parkingPropose.replaceChildren(new Option('Choisissez un parking', ''));
    afficherApercuParking();
    localiteId.value = ville?.id ?? '';
    if (!ville) {
        aideParking.textContent = texte ? 'Sélectionnez une localité dans les suggestions.' : 'Saisissez une ville ou un quartier de Tunisie.';
        return;
    }

    const champs = formulaireParking.elements;
    const params = new URLSearchParams({ville:ville.id,
        debut:champs.date.value + 'T' + champs.heure.value,
        fin:champs.date_fin.value + 'T' + champs.heure_fin.value});
    const requete = new AbortController();
    chargementParkings = requete;
    aideParking.textContent = 'Vérification des parkings…';
    try {
        const reponse = await fetch('parkings-disponibles.php?' + params, {signal:requete.signal});
        if (!reponse.ok) throw new Error();
        const parkings = await reponse.json();
        if (requete.signal.aborted) return;
        let disponibles = 0;
        for (const parking of parkings) {
            const info = parking.libres === null ? '' : ' · ' + parking.libres + ' place(s) libre(s)';
            const option = new Option(parking.nom + ' · ' + parking.description + info, parking.id);
            option.dataset.image = parking.image;
            option.disabled = parking.libres === 0;
            if (!option.disabled) disponibles++;
            if (Number(parking.id) === selection && !option.disabled) option.selected = true;
            parkingPropose.add(option);
        }
        afficherApercuParking();
        selectionInitiale = 0;
        aideParking.textContent = parkings[0]?.libres === null
            ? parkings.length + ' parking(s) de démo · renseignez le créneau pour voir la disponibilité.'
            : disponibles + ' parking(s) disponible(s) sur ' + parkings.length + ' pour ce créneau.';
    } catch {
        if (!requete.signal.aborted) aideParking.textContent = 'Impossible de charger les parkings. Réessayez.';
    }
}

function afficherApercuParking() {
    const image = parkingPropose.selectedOptions[0]?.dataset.image;
    apercuParking.hidden = !image;
    if (image) apercuParking.querySelector('img').src = image;
}

parkingPropose.addEventListener('change', afficherApercuParking);

champLieuParking.addEventListener('input', () => {
    villeCliquee = null;
    pointClique = null;
    actualiserParkings(true);
    afficherSuggestions();
});
champLieuParking.addEventListener('keydown', evenement => {
    if (evenement.key === 'Enter') {
        evenement.preventDefault();
        chercherLieu();
    }
    if (evenement.key === 'Escape') listeLocalites.hidden = true;
});
document.querySelector('#chercher-lieu').addEventListener('click', chercherLieu);
const barreCarteLieu = champLieuParking.closest('.barre-carte-lieu');
barreCarteLieu.addEventListener('focusout', evenement => {
    if (!barreCarteLieu.contains(evenement.relatedTarget)) listeLocalites.hidden = true;
});
for (const nom of ['date','heure','date_fin','heure_fin']) {
    formulaireParking.elements[nom].addEventListener('change', actualiserParkings);
}
initialiserCarteLieu();
fetch('lieux-tunisie.json', {cache:'no-cache'}).then(reponse => {
    if (!reponse.ok) throw new Error();
    return reponse.json();
}).then(localites => {
    catalogueLocalites = localites.map(ville => ({
        ...ville, noms:[ville.nom,...ville.alias].map(normaliserLieu).filter(Boolean)
    }));
    actualiserParkings(true);
    if (document.activeElement === champLieuParking) afficherSuggestions();
}).catch(() => { aideParking.textContent = 'Le catalogue des localités est indisponible.'; });
