const champLieuParking = document.querySelector('#lieu-proposition');
const parkingPropose = document.querySelector('#parking-propose');
const apercuParking = document.querySelector('#apercu-parking');
const aideParking = document.querySelector('#parking-disponible');
const listeLocalites = document.querySelector('#localites-proposition');
const localiteId = document.querySelector('#localite-id');
const formulaireParking = champLieuParking.form;
const lieuCatalogue = document.querySelector('#lieu-catalogue');
const champLatitude = formulaireParking.elements.latitude_lieu;
const champLongitude = formulaireParking.elements.longitude_lieu;
const cacheAdresses = new Map();
let rechercheAdresse;
let delaiRechercheAdresse;
const normaliserLieu = texte => texte.trim().toLowerCase().normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '').replaceAll('ariena', 'ariana').replace(/[^\p{L}\p{N}]+/gu,'');
let catalogueLocalites = [];
let chargementParkings;
let delaiCreneau;
let localiteAffichee;
let selectionInitiale = Number(parkingPropose?.dataset.selection || 0);
const comparaisonParkings = document.querySelector('#comparaison-parkings');
const optionsComparaison = document.querySelector('#options-comparaison-parkings');
const profilBrouillon = formulaireParking.dataset.brouillonProfil;
const cleBrouillon = profilBrouillon ? 'parkshare:proposition:' + profilBrouillon : '';
const champsBrouillon = ['titre', 'categorie', 'lieu', 'lieu_catalogue', 'latitude_lieu',
    'longitude_lieu', 'localite_id', 'parking_propose', 'date', 'heure', 'date_fin', 'heure_fin', 'image_url',
    'description', 'organisateur_public', 'public_evenement', 'image_suggestion', 'credit_photo', 'image_auto'];
const etatBrouillon = document.querySelector('#etat-brouillon-proposition');
const effacerBrouillon = document.querySelector('#effacer-brouillon-proposition');

if (cleBrouillon) {
    try {
        const brouillon = JSON.parse(localStorage.getItem(cleBrouillon));
        if (brouillon && formulaireParking.dataset.saisieServeur !== '1') {
            for (const nom of champsBrouillon) {
                if (nom !== 'parking_propose' && typeof brouillon[nom] === 'string') {
                    formulaireParking.elements[nom].value = brouillon[nom];
                }
            }
            formulaireParking.elements.image_suggestion.dispatchEvent(new Event('change'));
            selectionInitiale = Number(brouillon.parking_propose) || 0;
            etatBrouillon.textContent = 'Brouillon récupéré.';
        }
        effacerBrouillon.hidden = !brouillon;
    } catch {}
    effacerBrouillon.addEventListener('click', () => {
        try {
            localStorage.removeItem(cleBrouillon);
            location.reload();
        } catch {
            etatBrouillon.textContent = 'Impossible d’effacer le brouillon sur cet appareil.';
        }
    });
}

function sauvegarderBrouillonProposition() {
    if (!cleBrouillon) return;
    const brouillon = Object.fromEntries(champsBrouillon.map(nom => [nom, formulaireParking.elements[nom].value]));
    brouillon.parking_propose ||= String(selectionInitiale || '');
    try {
        localStorage.setItem(cleBrouillon, JSON.stringify(brouillon));
        etatBrouillon.textContent = 'Brouillon enregistré sur cet appareil.';
        effacerBrouillon.hidden = false;
    } catch {
        etatBrouillon.textContent = 'La sauvegarde locale est indisponible.';
    }
}

function afficherComparaison(parkings, ville) {
    if (!comparaisonParkings) return;
    const format = new Intl.NumberFormat('fr-TN', {maximumFractionDigits: 1});
    const origine = pointClique;
    const distance = origine && typeof L !== 'undefined'
        ? L.latLng(origine).distanceTo([ville.lat, ville.lng]) / 1000 : null;
    const cartes = parkings.map(parking => {
        const carte = document.createElement('li');
        const nom = document.createElement('strong');
        const infos = document.createElement('small');
        const bouton = document.createElement('button');
        const places = parking.libres === null ? 'Disponibilité après saisie du créneau' : parking.libres + ' place(s) libre(s)';
        const distanceTexte = distance === null ? 'Distance non renseignée' : format.format(distance) + ' km (centre de la localité)';
        nom.textContent = parking.nom;
        infos.textContent = [distanceTexte, places, format.format(parking.tarif_millimes / 1000) + ' DT / h / place'].join(' · ');
        bouton.type = 'button';
        bouton.className = 'secondaire';
        bouton.textContent = 'Choisir';
        bouton.setAttribute('aria-label', 'Choisir ' + parking.nom);
        bouton.disabled = parking.libres === 0;
        bouton.addEventListener('click', () => {
            parkingPropose.value = parking.id;
            parkingPropose.dispatchEvent(new Event('change', {bubbles: true}));
            parkingPropose.focus();
        });
        carte.append(nom, infos, bouton);
        return carte;
    });
    optionsComparaison.replaceChildren(...cartes);
    comparaisonParkings.hidden = cartes.length === 0;
}

let villeCliquee;
let pointClique;
let carteLieu;
let repereLieu;
const aideCarteLieu = document.querySelector('#aide-carte-lieu');
const boutonVueTunisie = document.querySelector('#vue-tunisie-proposition');
const atlasProposition = document.querySelector('#atlas-proposition');

function afficherAtlasProposition(afficher) {
    atlasProposition.hidden = !afficher;
    const carte = document.querySelector('#carte-lieu-proposition');
    carte.style.visibility = afficher ? 'hidden' : '';
    carte.toggleAttribute('inert', afficher);
    boutonVueTunisie.textContent = afficher ? 'Carte détaillée' : 'Tunisie entière';
    boutonVueTunisie.setAttribute('aria-expanded', String(afficher));
    if (!afficher) carteLieu?.invalidateSize();
}
let cerclePosition;
let precisionPosition = null;
let sequencePosition = 0;
let surveillancePosition = null;
let attentePosition;
let apercuPositionApproximative;
const boutonMaPlace = document.querySelector('#ma-place');
const libelleMaPlace = boutonMaPlace.querySelector('span');

function boutonPositionEnCours(actif) {
    boutonMaPlace.setAttribute('aria-pressed', String(actif));
    libelleMaPlace.textContent = actif ? 'Annuler la recherche' : 'Ma position';
}
function arreterPosition() {
    sequencePosition++;
    clearTimeout(attentePosition);
    if (surveillancePosition !== null) navigator.geolocation.clearWatch(surveillancePosition);
    surveillancePosition = null;
    apercuPositionApproximative?.remove();
    apercuPositionApproximative = null;
    boutonPositionEnCours(false);
}

boutonVueTunisie.hidden = false;
boutonVueTunisie.addEventListener('click', () => afficherAtlasProposition(atlasProposition.hidden));
atlasProposition.querySelectorAll('[data-ville-proposition]').forEach(bouton => {
    bouton.addEventListener('click', () => {
        const nom = normaliserLieu(bouton.dataset.villeProposition);
        const ville = catalogueLocalites.filter(item => item.noms.includes(nom))
            .sort((a, b) => b.population - a.population)[0];
        if (ville) choisirLocalite(ville);
        else {
            afficherAtlasProposition(false);
            champLieuParking.value = bouton.dataset.villeProposition;
            chercherLieu();
        }
    });
});

let contoursTunisie;
let limitesIndisponibles = false;

function pointDansAnneau(position, anneau) {
    const [x, y] = [position.lng, position.lat];
    let dedans = false;
    for (let i = 0, j = anneau.length - 1; i < anneau.length; j = i++) {
        const [ax, ay] = anneau[i];
        const [bx, by] = anneau[j];
        if ((ay > y) !== (by > y) && x < ax + (bx - ax) * (y - ay) / (by - ay)) dedans = !dedans;
    }
    return dedans;
}

function reinitialiserPrecision() {
    precisionPosition = null;
    cerclePosition?.remove();
    cerclePosition = null;
}

function afficherLocaliteSurCarte(ville, zoomer) {
    if (!carteLieu) return;
    if (!ville) {
        repereLieu?.remove();
        repereLieu = null;
        return;
    }
    if (zoomer && !atlasProposition.hidden) afficherAtlasProposition(false);
    const position = pointClique ?? [ville.lat, ville.lng];
    if (repereLieu) repereLieu.setLatLng(position);
    else repereLieu = L.circleMarker(position, {
        radius:8, color:'#fff', weight:2, fillColor:'#E8623D', fillOpacity:1
    }).addTo(carteLieu);
    const etiquette = document.createElement('span');
    etiquette.textContent = champLieuParking.value || ville.nom;
    repereLieu.unbindTooltip().bindTooltip(etiquette);
    if (zoomer) carteLieu.setView(position, 16);
    if (precisionPosition !== null) {
        if (cerclePosition) cerclePosition.setLatLng(position).setRadius(precisionPosition);
        else cerclePosition = L.circle(position, {
            radius:Math.max(precisionPosition, 1), color:'#E8623D', weight:1, fillOpacity:.13, interactive:false
        }).addTo(carteLieu);
        aideCarteLieu.textContent = 'Ma position · précision ± ' + Math.ceil(precisionPosition) + ' m. Parkings près de ' + ville.nom + '.';
    } else {
        aideCarteLieu.textContent = 'Lieu sélectionné · ' + (champLieuParking.value || ville.nom);
    }
}

function initialiserCarteLieu() {
    if (!window.L) {
        aideCarteLieu.textContent = 'Carte indisponible. Vous pouvez saisir le lieu.';
        return;
    }
    const limitesTunisie = L.latLngBounds([[30.12, 7.35], [37.65, 11.68]]);
    const grandTunis = [[36.75, 10.10], [36.90, 10.36]];
    carteLieu = L.map('carte-lieu-proposition', {
        scrollWheelZoom:false, zoomSnap:.25,
        maxBounds:limitesTunisie,
        maxBoundsViscosity:1
    });
    carteLieu.setMinZoom(carteLieu.getBoundsZoom(limitesTunisie));
    carteLieu.fitBounds(grandTunis, {padding:[12,12], maxZoom:13});
    const credit = '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';
    const fondCarteLieu = L.tileLayer('https://a.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png', {
        maxZoom:19, noWrap:true, className:'fond-atlas',
        attribution:credit + ' · <a href="https://www.openstreetmap.fr/fonds-de-carte/">OSM France</a>'
    }).addTo(carteLieu);
    fondCarteLieu.once('tileerror', () => {
        fondCarteLieu.remove();
        const secours = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom:19, noWrap:true, className:'fond-atlas', attribution:credit
        }).addTo(carteLieu);
        secours.once('tileerror', () => {
            aideCarteLieu.textContent = 'Le fond de carte est indisponible. Vous pouvez saisir le lieu.';
        });
    });
    fetch('terres-voisines.geojson').then(reponse => {
        if (!reponse.ok) throw new Error();
        return reponse.json();
    }).then(pays => {
        const tunisie = pays.features.find(pays => pays.properties.code === 'TUN');
        if (!tunisie) throw new Error();
        contoursTunisie = tunisie.geometry.type === 'MultiPolygon'
            ? tunisie.geometry.coordinates : [tunisie.geometry.coordinates];
        L.geoJSON(pays, {
            filter: pays => pays.properties.code !== 'TUN',
            interactive:false,
            style:{stroke:false, fillColor:'#E6E0DA', fillOpacity:1}
        }).addTo(carteLieu).bringToBack();
    }).catch(() => { limitesIndisponibles = true; });
    carteLieu.on('click', ({latlng}) => selectionnerPoint(latlng));
}

function selectionnerPoint(position, precision = null) {
    const point = L.latLng(position);
    if (!contoursTunisie) {
        aideCarteLieu.textContent = limitesIndisponibles
            ? 'Limites de la Tunisie indisponibles. Choisissez un lieu dans la recherche.'
            : 'Chargement des limites de la Tunisie. Réessayez dans un instant.';
        return;
    }
    const enTunisie = contoursTunisie.some(([contour, ...trous]) =>
        pointDansAnneau(point, contour) && !trous.some(trou => pointDansAnneau(point, trou)));
    if (!carteLieu.options.maxBounds.contains(point) || !enTunisie) {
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

    choisirLocalite(proche, position, precision);
}

boutonMaPlace.addEventListener('click', () => {
    if (!navigator.geolocation || !carteLieu) {
        aideCarteLieu.textContent = 'La localisation est indisponible. Vous pouvez saisir votre lieu.';
        champLieuParking.focus();
        return;
    }
    if (boutonMaPlace.getAttribute('aria-pressed') === 'true') {
        arreterPosition();
        aideCarteLieu.textContent = '';
        return;
    }

    arreterPosition();
    const demande = sequencePosition;
    let meilleurePosition;
    boutonPositionEnCours(true);
    aideCarteLieu.textContent = 'Recherche de votre position…';
    function terminer(message = '') {
        if (demande !== sequencePosition) return false;
        arreterPosition();
        aideCarteLieu.textContent = message;
        return true;
    }
    function proposerPositionApproximative() {
        if (!meilleurePosition || !terminer('Position approximative trouvée. Cliquez sur la carte pour choisir le lieu exact.')) return false;
        if (!atlasProposition.hidden) afficherAtlasProposition(false);
        const point = [meilleurePosition.latitude, meilleurePosition.longitude];
        apercuPositionApproximative = L.circleMarker(point, {
            radius: 8, color: '#E8623D', fillColor: '#fff', fillOpacity: 1, interactive: false
        }).addTo(carteLieu);
        carteLieu.setView(point, 12);
        return true;
    }
    attentePosition = setTimeout(() => {
        if (!proposerPositionApproximative()) terminer('Position introuvable. Réessayez ou choisissez un lieu sur la carte.');
    }, 11000);
    try {
        surveillancePosition = navigator.geolocation.watchPosition(
            ({coords}) => {
                if (demande !== sequencePosition || ![coords.latitude, coords.longitude, coords.accuracy].every(Number.isFinite)) return;
                if (coords.accuracy <= 500 && contoursTunisie && catalogueLocalites.length) {
                    if (terminer()) selectionnerPoint([coords.latitude, coords.longitude], coords.accuracy);
                    return;
                }
                if (carteLieu.options.maxBounds.contains([coords.latitude, coords.longitude])
                    && (!meilleurePosition || coords.accuracy < meilleurePosition.accuracy)) meilleurePosition = coords;
            },
            erreur => {
                const message = erreur.code === 1
                    ? 'Pour réessayer, vérifiez l’autorisation de localisation pour ce site dans votre navigateur.'
                    : 'Position introuvable. Réessayez ou choisissez un lieu sur la carte.';
                if (erreur.code === 1 || !proposerPositionApproximative()) terminer(message);
            },
            {enableHighAccuracy:true, timeout:10000, maximumAge:0}
        );
    } catch {
        terminer('La localisation est indisponible. Vous pouvez saisir votre lieu.');
    }
});

function matchingLocalites(texte) {
    if (!texte) return [];
    return catalogueLocalites.filter(ville => ville.noms.some(nom => nom.includes(texte)));
}

function choisirLocalite(ville, position = null, precision = null, adresse = ville.nom) {
    arreterPosition();
    clearTimeout(delaiRechercheAdresse);
    rechercheAdresse?.abort();
    reinitialiserPrecision();
    precisionPosition = precision;
    villeCliquee = ville;
    pointClique = position;
    champLieuParking.value = adresse.slice(0, 150);
    lieuCatalogue.value = ville.nom;
    champLatitude.value = position ? L.latLng(position).lat.toFixed(6) : '';
    champLongitude.value = position ? L.latLng(position).lng.toFixed(6) : '';
    listeLocalites.hidden = true;
    const ready = actualiserParkings(true);
    sauvegarderBrouillonProposition();
    return ready;
}

function suggestionsCarte() {
    const texte = normaliserLieu(champLieuParking.value);
    return matchingLocalites(texte).sort((a, b) => rang(a) - rang(b)).slice(0, 8);

    function rang(ville) {
        if (ville.noms.includes(texte)) return 0;
        return ville.noms.some(nom => nom.startsWith(texte)) ? 1 : 2;
    }
}

function optionsLocales() {
    return suggestionsCarte().map(ville => ({libelle:ville.nom, ville}));
}

function afficherSuggestions(options = champLieuParking.value.trim().length >= 2 ? optionsLocales() : []) {
    listeLocalites.replaceChildren(...options.map(option => {
        const ligne = document.createElement('li');
        const bouton = document.createElement('button');
        bouton.type = 'button';
        bouton.textContent = option.libelle;
        bouton.addEventListener('click', () => choisirLocalite(option.ville, option.position ?? null, null, option.libelle));
        ligne.append(bouton);
        return ligne;
    }));
    listeLocalites.hidden = !options.length;
}

function adresseDepuisResultat(feature, saisie) {
    const props = feature.properties;
    if (props?.countrycode !== 'TN' || feature.geometry?.type !== 'Point') return null;
    const [lng, lat] = feature.geometry.coordinates ?? [];
    if (!Number.isFinite(lat) || !Number.isFinite(lng)) return null;
    const position = L.latLng(lat, lng);
    if (!carteLieu.options.maxBounds.contains(position)) return null;
    if (contoursTunisie && !contoursTunisie.some(([bord, ...trous]) => pointDansAnneau(position, bord)
        && !trous.some(trou => pointDansAnneau(position, trou)))) return null;

    const noms = [props.district, props.city, props.county, props.locality, props.name]
        .filter(Boolean).map(normaliserLieu);
    const zones = catalogueLocalites.map(ville => ({ville, distance: carteLieu.distance(position, [ville.lat, ville.lng])}))
        .filter(({distance}) => distance <= 30000);
    const distance = (a, b) => a.distance - b.distance;
    const proches = zones.filter(({ville}) => ville.noms.some(nom => noms.includes(nom))).sort(distance);
    const ville = (proches[0] ?? zones.sort(distance)[0])?.ville;
    if (!ville) return null;
    const voie = [props.housenumber, props.street].filter(Boolean).join(' ');
    const nom = props.name || voie || props.city || ville.nom;
    const villeAffichee = props.city || ville.nom;
    const libelle = [...new Set([nom, voie, villeAffichee].filter(Boolean))].join(' · ');
    const rang = normaliserLieu(saisie).endsWith(normaliserLieu(villeAffichee)) ? 0 : 1;
    return {libelle, ville, position, rang};
}

async function rechercherAdresses(explicite = false) {
    clearTimeout(delaiRechercheAdresse);
    rechercheAdresse?.abort();
    const saisie = champLieuParking.value.trim();
    const locales = optionsLocales();
    const exactes = locales.filter(option => option.ville.noms.includes(normaliserLieu(saisie)));
    if (explicite && exactes.length === 1) {
        choisirLocalite(exactes[0].ville);
        return;
    }
    if (saisie.length < 3 || !carteLieu || !catalogueLocalites.length || (!explicite && exactes.length)) {
        afficherSuggestions(saisie.length >= 2 ? locales : []);
        if (explicite) aideCarteLieu.textContent = locales.length ? 'Choisissez un lieu parmi les suggestions.' : 'Saisissez au moins trois caractères.';
        return;
    }
    const controleur = new AbortController();
    rechercheAdresse = controleur;
    const cacheCle = saisie.toLowerCase();
    try {
        let adresses = cacheAdresses.get(cacheCle);
        if (!adresses) {
            const url = new URL('https://photon.komoot.io/api/');
            url.search = new URLSearchParams({q:saisie, countrycode:'TN', lang:'fr', limit:'7'}).toString();
            const reponse = await fetch(url, {signal:controleur.signal, referrerPolicy:'no-referrer'});
            if (!reponse.ok) throw new Error();
            const resultat = await reponse.json();
            adresses = (resultat.features ?? []).map(feature => adresseDepuisResultat(feature, saisie)).filter(Boolean)
                .sort((a, b) => a.rang - b.rang);
            if (cacheAdresses.size >= 30) cacheAdresses.delete(cacheAdresses.keys().next().value);
            cacheAdresses.set(cacheCle, adresses);
        }
        if (controleur.signal.aborted || champLieuParking.value.trim() !== saisie || villeCliquee) return;
        const resultat = [...adresses, ...locales];
        if (explicite && resultat.length === 1) {
            choisirLocalite(resultat[0].ville, resultat[0].position ?? null, null, resultat[0].libelle);
        } else {
            if (explicite || document.activeElement === champLieuParking || listeLocalites.contains(document.activeElement)) {
                afficherSuggestions(resultat.slice(0, 8));
                aideCarteLieu.textContent = resultat.length ? 'Choisissez un lieu dans les suggestions.'
                    : 'Aucun résultat en Tunisie. Essayez une autre orthographe ou une ville proche.';
            }
        }
    } catch {
        if (controleur.signal.aborted || champLieuParking.value.trim() !== saisie) return;
        if (explicite || document.activeElement === champLieuParking) {
            afficherSuggestions(locales);
            aideCarteLieu.textContent = 'Recherche d’adresses indisponible. Les villes et quartiers du catalogue restent accessibles.';
        }
    }
}

function chercherLieu() {
    rechercherAdresses(true);
}

async function actualiserParkings(zoomer = false, creneauSeulement = false) {
    clearTimeout(delaiCreneau);
    const texte = normaliserLieu(champLieuParking.value);
    const suggestions = matchingLocalites(texte);
    const ville = villeCliquee ?? suggestions.find(item => item.noms.includes(texte));
    if (!creneauSeulement) {
        afficherLocaliteSurCarte(ville, zoomer === true);
        champLieuParking.dispatchEvent(new Event('lieu-modifie', {bubbles: true}));
    }
    chargementParkings?.abort();
    if (localiteAffichee !== ville?.id) {
        parkingPropose.replaceChildren(new Option('Choisissez un parking', ''));
        afficherApercuParking();
        if (comparaisonParkings) comparaisonParkings.hidden = true;
        localiteAffichee = ville?.id;
    }
    const selection = Number(parkingPropose.value) || selectionInitiale;
    if (!ville) selectionInitiale = 0;
    localiteId.value = ville?.id ?? '';
    lieuCatalogue.value = ville?.nom ?? '';
    if (!ville) {
        aideParking.textContent = texte ? 'Sélectionnez une localité dans les suggestions.' : 'Saisissez une ville ou un quartier de Tunisie.';
        return;
    }

    const champs = formulaireParking.elements;
    const debut = champs.date.value + 'T' + champs.heure.value;
    const fin = champs.date_fin.value + 'T' + champs.heure_fin.value;
    const creneauComplet = champs.date.value && champs.heure.value && champs.date_fin.value && champs.heure_fin.value;
    if (creneauSeulement && parkingPropose.options.length > 1 && (!creneauComplet || fin <= debut)) {
        aideParking.textContent = 'Renseignez un créneau valide pour actualiser les disponibilités.';
        return;
    }
    const params = new URLSearchParams({ville: ville.id, debut, fin});
    if (formulaireParking.dataset.quotaEvenement) params.set('hors_evenement', formulaireParking.dataset.quotaEvenement);
    const requete = new AbortController();
    chargementParkings = requete;
    aideParking.textContent = 'Vérification des parkings…';
    try {
        const reponse = await fetch('parkings-disponibles.php?' + params, {signal:requete.signal});
        if (!reponse.ok) throw new Error();
        const parkings = await reponse.json();
        if (requete.signal.aborted) return;
        const choixActuel = Number(parkingPropose.value) || selection;
        const options = [];
        let disponibles = 0;
        for (const parking of parkings) {
            const info = parking.libres === null ? '' : ' · ' + parking.libres + ' place(s) libre(s)';
            const option = new Option(parking.nom + ' · ' + parking.description + info, parking.id);
            option.dataset.image = parking.image;
            option.dataset.legende = parking.legende;
            option.dataset.credit = parking.credit;
            option.dataset.source = parking.source;
            option.dataset.licence = parking.licence;
            option.dataset.disponibilite = parking.libres ?? '';
            const origine = pointClique;
            if (origine && typeof L !== 'undefined') {
                option.dataset.distance = (L.latLng(origine).distanceTo([ville.lat, ville.lng]) / 1000).toLocaleString('fr-TN', {maximumFractionDigits: 1});
            }
            option.disabled = parking.libres === 0;
            if (!option.disabled) disponibles++;
            if (Number(parking.id) === choixActuel) option.selected = true;
            options.push(option);
        }
        parkingPropose.replaceChildren(new Option('Choisissez un parking', ''), ...options);
        selectionInitiale = 0;
        afficherApercuParking();
        afficherComparaison(parkings, ville);
        aideParking.textContent = parkings.find(parking => Number(parking.id) === choixActuel)?.libres === 0
            ? 'Le parking sélectionné est complet sur ce créneau. Changez le créneau ou le parking.'
            : parkings[0]?.libres === null
                ? parkings.length + ' parking(s) de démo · renseignez le créneau pour voir la disponibilité.'
                : disponibles + ' parking(s) disponible(s) sur ' + parkings.length + ' pour ce créneau.';
    } catch {
        if (!requete.signal.aborted) aideParking.textContent = 'Impossible de charger les parkings. Réessayez.';
    }
}

function afficherApercuParking() {
    formulaireParking.dispatchEvent(new Event('parking-actualise'));
    const visuel = parkingPropose.selectedOptions[0]?.dataset;
    const details = document.querySelector('#details-parking-selectionne');
    if (details) {
        details.textContent = parkingPropose.value ? [
            visuel?.disponibilite !== '' && visuel?.disponibilite != null
                ? visuel.disponibilite + ' place(s) libre(s) sur le créneau'
                : 'Disponibilité après choix d’un créneau valide',
            visuel?.distance ? visuel.distance + ' km à vol d’oiseau jusqu’au centre de la localité' : '',
            'Entrée indiquée sur le plan lorsqu’elle est renseignée'
        ].filter(Boolean).join(' · ') : '';
    }
    apercuParking.hidden = !visuel?.image;
    if (!visuel?.image) return;
    const photo = apercuParking.querySelector('img');
    if (photo.getAttribute('src') !== visuel.image) photo.src = visuel.image;
    photo.alt = visuel.legende;
    apercuParking.querySelector('[data-legende-parking]').textContent = visuel.legende;
    const source = apercuParking.querySelector('[data-source-parking]');
    const licence = apercuParking.querySelector('[data-licence-parking]');
    source.hidden = licence.hidden = !visuel.source;
    if (visuel.source) {
        source.href = visuel.source;
        source.textContent = visuel.credit;
        licence.href = visuel.licence;
    }
}

parkingPropose?.addEventListener('change', afficherApercuParking);

champLieuParking.addEventListener('input', () => {
    arreterPosition();
    reinitialiserPrecision();
    villeCliquee = null;
    pointClique = null;
    champLatitude.value = '';
    champLongitude.value = '';
    clearTimeout(delaiRechercheAdresse);
    rechercheAdresse?.abort();
    actualiserParkings(true);
    afficherSuggestions();
    delaiRechercheAdresse = setTimeout(rechercherAdresses, 550);
});
champLieuParking.addEventListener('keydown', evenement => {
    if (evenement.key === 'Enter') {
        evenement.preventDefault();
        chercherLieu();
    }
    if (evenement.key === 'ArrowDown' && !listeLocalites.hidden) {
        evenement.preventDefault();
        listeLocalites.querySelector('button')?.focus();
    }
    if (evenement.key === 'Escape') {
        clearTimeout(delaiRechercheAdresse);
        rechercheAdresse?.abort();
        listeLocalites.hidden = true;
    }
});
document.querySelector('#chercher-lieu').addEventListener('click', chercherLieu);
const barreCarteLieu = champLieuParking.closest('.barre-carte-lieu');
barreCarteLieu.addEventListener('focusout', evenement => {
    if (!barreCarteLieu.contains(evenement.relatedTarget)) listeLocalites.hidden = true;
});
for (const nom of ['date','heure','date_fin','heure_fin']) {
    formulaireParking.elements[nom].addEventListener('change', () => {
        clearTimeout(delaiCreneau);
        chargementParkings?.abort();
        delaiCreneau = setTimeout(() => actualiserParkings(false, true), 300);
    });
}
for (const type of ['input', 'change']) {
    formulaireParking.addEventListener(type, evenement => {
        if (champsBrouillon.includes(evenement.target.name)) sauvegarderBrouillonProposition();
    });
}
initialiserCarteLieu();
fetch('lieux-tunisie.json', {cache:'no-cache'}).then(reponse => {
    if (!reponse.ok) throw new Error();
    return reponse.json();
}).then(localites => {
    catalogueLocalites = localites.map(ville => ({
        ...ville, noms:[ville.nom,...ville.alias].map(normaliserLieu).filter(Boolean)
    }));
    const initiale = catalogueLocalites.find(ville => ville.id === Number(localiteId.value))
        ?? catalogueLocalites.find(ville => ville.noms.includes(normaliserLieu(lieuCatalogue.value)));
    if (initiale) {
        const point = champLatitude.value !== '' && champLongitude.value !== ''
            ? [Number(champLatitude.value), Number(champLongitude.value)] : null;
        choisirLocalite(initiale, point, null, champLieuParking.value);
    } else {
        actualiserParkings(true);
    }
    if (document.activeElement === champLieuParking) afficherSuggestions();
}).catch(() => { aideParking.textContent = 'Le catalogue des localités est indisponible.'; });

// Aperçu du parking choisi, avec le même plan que la page Parking.
const dialogue = document.querySelector('#dialogue-plan-proposition');
if (dialogue) {
    const boutonApercuPlan = document.querySelector('#apercu-plan-proposition');
    const titre = document.querySelector('#titre-plan-proposition');
    const etat = document.querySelector('#etat-plan-proposition');
    const contenu = document.querySelector('#contenu-plan-proposition');
    let requetePlan;
    dialogue.addEventListener('close', () => requetePlan?.abort());
    dialogue.addEventListener('click', evenement => { if (evenement.target === dialogue) dialogue.close(); });
    boutonApercuPlan.addEventListener('click', async () => {
        if (!localiteId.value || !parkingPropose.value) {
            aideParking.textContent = 'Choisissez un lieu et un parking pour voir le plan.';
            parkingPropose.focus();
            return;
        }
        const champs = formulaireParking.elements;
        const params = new URLSearchParams({
            ville: localiteId.value, plan: parkingPropose.value,
            debut: champs.date.value + 'T' + champs.heure.value,
            fin: champs.date_fin.value + 'T' + champs.heure_fin.value
        });
        requetePlan?.abort();
        const controleur = requetePlan = new AbortController();
        titre.textContent = 'Plan du parking';
        etat.textContent = 'Chargement du plan…';
        contenu.replaceChildren();
        dialogue.showModal();
        try {
            const reponse = await fetch('parkings-disponibles.php?' + params, {signal:controleur.signal});
            if (!reponse.ok) throw new Error();
            const html = await reponse.text();
            if (controleur.signal.aborted) return;
            contenu.innerHTML = html;
            titre.textContent = contenu.querySelector('[data-nom]').dataset.nom;
            etat.textContent = '';
            brancherEtages(contenu.querySelector('[data-plan-etages]'));
        } catch {
            if (!controleur.signal.aborted) etat.textContent = 'Le plan est indisponible. Réessayez.';
        }
    });
}
