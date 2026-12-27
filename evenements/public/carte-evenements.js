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
const themesEvenements = [
    [/\b(mariage|noces|wedding|fiancailles)\b/, 'mariage', 'Alliances', 'M9 7a5 5 0 1 0 0 10 5 5 0 0 0 0-10zm6 0a5 5 0 1 0 0 10 5 5 0 0 0 0-10z'],
    [/\b(concert|musique|chanson|dj)\b/, 'musique', 'Musique', 'M9 18V6l11-2v12M9 18a3 2 0 1 1-6 0 3 2 0 0 1 6 0zm11-2a3 2 0 1 1-6 0 3 2 0 0 1 6 0z'],
    [/\b(marche|foire|shopping|sou(k|q)|brocante)\b/, 'marche', 'Marché', 'M4 9l2-5h12l2 5M4 9v11h16V9M4 9c0 4 4 4 4 0 0 4 4 4 4 0 0 4 4 4 4 0 0 4 4 4 4 0M10 20v-5h4v5'],
    [/\b(musee|patrimoine|monument|exposition)\b/, 'culture', 'Culture', 'M3 8l9-5 9 5zM5 19h14M3 21h18M7 10v7m5-7v7m5-7v7'],
    [/\b(match|sport|football|course|marathon|tournoi)\b/, 'sport', 'Sport', 'M7 4h10v5a5 5 0 0 1-10 0zm0 1H3v2a4 4 0 0 0 4 4m10-6h4v2a4 4 0 0 1-4 4m-5 3v6m-4 0h8'],
    [/\b(festival|spectacle|theatre|cinema|film)\b/, 'spectacle', 'Spectacle', 'm12 3 2.5 5.5 6 .6-4.5 4 1.3 6-5.3-3.1-5.3 3.1 1.3-6-4.5-4 6-.6z'],
    [/\b(conference|seminaire|atelier|formation|congres)\b/, 'conference', 'Conférence', 'M3 4h18v12H3zm9 12v4m-5 0h10M7 12l3-3 3 2 4-4']
];
const themeStandard = [null, 'standard', 'Événement', 'M4 6h16v14H4zm0 4h16M8 4v4m8-4v4m-9 6h3m3 0h3'];

function themeEvenement({dataset: {titre, theme}}) {
    if (theme) return themesEvenements.find(([, code]) => code === theme) ?? themeStandard;
    const cle = normaliser(titre);
    return themesEvenements.find(([motif]) => motif.test(cle)) ?? themeStandard;
}

function pictogrammeEvenement([, couleur, , dessin]) {
    const symbole = document.createElement('span');
    symbole.className = 'atlas-symbole theme-' + couleur;
    symbole.setAttribute('aria-hidden', 'true');
    const namespace = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(namespace, 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    const forme = document.createElementNS(namespace, 'path');
    forme.setAttribute('d', dessin);
    svg.append(forme);
    symbole.append(svg);
    return symbole;
}
const choisirVille = nom => {
    lieu.value = nom;
    lieu.dispatchEvent(new Event('input', {bubbles:true}));
};
let localitesCarte = [];
const cleLieuCarte = texte => normaliser(texte).replace(/[^\p{L}\p{N}]+/gu, '');
const trouverLocaliteCarte = texte => localitesCarte.find(item => item.noms.includes(cleLieuCarte(texte)));
const suggestions = document.querySelector('#villes-tunisie');
const ouvrirLieux = document.querySelector('#ouvrir-lieux');
let optionActive = -1;
function ouvrirSuggestions(visible) {
    suggestions.hidden = !visible;
    lieu.setAttribute('aria-expanded', String(visible));
    ouvrirLieux.setAttribute('aria-expanded', String(visible));
    if (!visible) lieu.removeAttribute('aria-activedescendant');
}

function choisirSuggestion(nom) {
    choisirVille(nom);
    lieu.focus();
    ouvrirSuggestions(false);
}

function suggestionsCarte() {
    const texte = cleLieuCarte(lieu.value);
    const noms = texte && localitesCarte.length
        ? localitesCarte.filter(item => item.noms.some(nom => nom.includes(texte))).slice(0,12).map(item => item.nom)
        : villes.map(([nom]) => nom).sort((a,b) => a.localeCompare(b,'fr'));
    optionActive = -1;
    lieu.removeAttribute('aria-activedescendant');
    suggestions.replaceChildren(...noms.map((nom,index) => {
        const option = document.createElement('li');
        option.id = 'suggestion-lieu-' + index;
        option.setAttribute('role','option');
        option.setAttribute('aria-selected','false');
        option.textContent = nom;
        option.addEventListener('click', () => choisirSuggestion(nom));
        return option;
    }));
}
lieu.addEventListener('input', () => {
    suggestionsCarte();
    ouvrirSuggestions(suggestions.children.length > 0);
});
lieu.addEventListener('focus', () => {
    suggestionsCarte();
    ouvrirSuggestions(suggestions.children.length > 0);
});
ouvrirLieux.addEventListener('click', () => {
    if (!suggestions.hidden) {
        ouvrirSuggestions(false);
        return;
    }
    lieu.focus();
    suggestionsCarte();
    ouvrirSuggestions(suggestions.children.length > 0);
});
const champLieu = lieu.closest('.champ-lieu');
champLieu.addEventListener('focusout', evenement => {
    if (!champLieu.contains(evenement.relatedTarget)) ouvrirSuggestions(false);
});
suggestions.addEventListener('mousedown', evenement => evenement.preventDefault());
lieu.addEventListener('keydown', evenement => {
    const options = [...suggestions.children];
    if (evenement.key === 'Escape') ouvrirSuggestions(false);
    if (evenement.key === 'Enter' && !suggestions.hidden && optionActive >= 0) {
        evenement.preventDefault();
        choisirSuggestion(options[optionActive].textContent);
    }
    if (['ArrowDown','ArrowUp'].includes(evenement.key) && options.length) {
        evenement.preventDefault();
        ouvrirSuggestions(true);
        const direction = evenement.key === 'ArrowDown' ? 1 : -1;
        optionActive = optionActive < 0 && direction < 0 ? options.length - 1 : (optionActive + direction + options.length) % options.length;
        options.forEach((option,index) => option.setAttribute('aria-selected', String(index === optionActive)));
        const active = options[optionActive];
        lieu.setAttribute('aria-activedescendant', active.id);
        active.scrollIntoView({block:'nearest'});
    }
});

if (!window.L) {
    etatCarte.textContent = 'Carte indisponible. La recherche par lieu reste accessible.';
} else {
    const limitesTunisie = [[30.12, 7.35], [37.65, 11.68]];
    const carte = L.map(carteElement, {
        scrollWheelZoom:false, zoomControl:false, zoomSnap:0.25,
        minZoom:4, maxBounds:limitesTunisie, maxBoundsViscosity:1
    });
    const grandTunis = [[36.75, 10.10], [36.90, 10.36]];
    const vuePays = document.querySelector('#carte-vue-tunisie');
    const vueTunis = document.querySelector('#carte-vue-tunis');
    const imageAtlas = document.querySelector('#atlas-image');
    const filtreWilaya = document.querySelector('#filtre-gouvernorat');
    const effacerWilaya = document.querySelector('#effacer-gouvernorat');
    const formulaireCarte = filtreWilaya.form;
    const couchesWilayas = new Map();
    const raccourcis = [...document.querySelectorAll('[data-wilaya]')];
    function actualiserRaccourcis() {
        raccourcis.forEach(bouton => bouton.setAttribute('aria-pressed', String(bouton.dataset.wilaya === filtreWilaya.value)));
    }
    actualiserRaccourcis();
    formulaireCarte.addEventListener('submit', actualiserRaccourcis);
    raccourcis.forEach(bouton => bouton.addEventListener('click', () => {
        const code = bouton.dataset.wilaya;
        if (filtreWilaya.value === code) {
            effacerWilaya.click();
            cadrer('pays');
            return;
        }
        const couche = couchesWilayas.get(code);
        if (couche) {
            filtrerWilaya(couche);
            return;
        }
        filtreWilaya.value = code;
        lieu.value = '';
        ouvrirSuggestions(false);
        effacerWilaya.hidden = false;
        effacerWilaya.textContent = bouton.textContent.trim() + ' ×';
        carte.closePopup();
        if (code === 'grand-tunis') cadrer('tunis');
        formulaireCarte.requestSubmit();
    }));
    function zoomWilaya(couche) {
        afficherAtlas(false);
        carte.fitBounds(couche.getBounds(), {padding:[30,30], maxZoom:12});
        vuePays.setAttribute('aria-pressed','false');
        vueTunis.setAttribute('aria-pressed','false');
    }
    function filtrerWilaya(couche) {
        const {iso,nom} = couche.feature.properties;
        filtreWilaya.value = iso;
        lieu.value = '';
        ouvrirSuggestions(false);
        effacerWilaya.hidden = false;
        effacerWilaya.textContent = nom + ' ×';
        carte.closePopup();
        zoomWilaya(couche);
        formulaireCarte.requestSubmit();
    }
    effacerWilaya.addEventListener('click', () => {
        filtreWilaya.value = '';
        effacerWilaya.hidden = true;
        formulaireCarte.requestSubmit();
    });
    function afficherAtlas(afficher) {
        imageAtlas.hidden = !afficher;
        carteElement.style.visibility = afficher ? 'hidden' : '';
        if (!afficher) carte.invalidateSize();
    }
    function cadrer(vue) {
        vuePays.setAttribute('aria-pressed', String(vue === 'pays'));
        vueTunis.setAttribute('aria-pressed', String(vue === 'tunis'));
        afficherAtlas(vue === 'pays');
        carte.fitBounds(vue === 'tunis' ? grandTunis : limitesTunisie, {padding:[22,24], maxZoom:13});
    }
    let vueInitiale = 'pays';
    vuePays.addEventListener('click', () => { vueInitiale = 'pays'; cadrer('pays'); });
    vueTunis.addEventListener('click', () => { vueInitiale = 'tunis'; cadrer('tunis'); });
    for (const bouton of imageAtlas.querySelectorAll('[data-ville]')) {
        bouton.addEventListener('click', () => {
            const nom = bouton.dataset.ville === 'Djerba' ? 'Médenine' : bouton.dataset.ville;
            const couche = [...couchesWilayas.values()].find(zone => cleLieuCarte(zone.feature.properties.nom) === cleLieuCarte(nom));
            if (!couche) {
                choisirVille(bouton.dataset.ville);
                return;
            }
            zoomWilaya(couche);
            couche.openPopup(couche.getBounds().getCenter());
        });
    }
    const atlasEvenements = document.querySelector('#atlas-evenements');
    const villesAtlas = [...imageAtlas.querySelectorAll('[data-ville]')].map(bouton => ({
        bouton,
        ville:villes.find(([nom]) => nom === bouton.dataset.ville)
    })).filter(repere => repere.ville);

    function afficherFiche(detail) {
        resultatsCarte.dispatchEvent(new CustomEvent('explorer:selectionner', {detail}));
    }
    function relierFiche(lien, detail) {
        lien.addEventListener('click', event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            afficherFiche(detail);
        });
    }
    function pointsEvenements() {
        return [...resultatsCarte.querySelectorAll('[data-lieu][data-detail]')].flatMap(fiche => {
            const {lat, lng, lieu: adresse} = fiche.dataset;
            if (lat && lng && Number.isFinite(Number(lat)) && Number.isFinite(Number(lng))) {
                return [{fiche, position: [Number(lat), Number(lng)]}];
            }
            const localite = trouverLocaliteCarte(adresse);
            const ville = villes.find(([nom]) => cleLieuCarte(nom) === cleLieuCarte(adresse));
            const position = localite ? [localite.lat, localite.lng] : ville?.slice(1);
            return position ? [{fiche, position}] : [];
        });
    }

    function groupesProches(points, rayon) {
        const groupes = [];
        for (const point of points) {
            let groupe = {x:point.x, y:point.y, membres:[point]};
            // Merge again after moving the center so the rendered markers stay separated.
            let voisin;
            while ((voisin = groupes.findIndex(autre => Math.hypot(autre.x - groupe.x, autre.y - groupe.y) < rayon)) >= 0) {
                const [autre] = groupes.splice(voisin, 1);
                const membres = [...groupe.membres, ...autre.membres];
                groupe = {
                    x: membres.reduce((somme, membre) => somme + membre.x, 0) / membres.length,
                    y: membres.reduce((somme, membre) => somme + membre.y, 0) / membres.length,
                    membres
                };
            }
            groupes.push(groupe);
        }
        return groupes;
    }

    function titreGroupe(n) {
        return n + ' événements';
    }

    function pastilleGroupe(n) {
        const pastille = document.createElement('span');
        pastille.className = 'atlas-compteur';
        pastille.textContent = n;
        return pastille;
    }

    function ouvrirGroupe(membres) {
        const positions = membres.map(({position}) => position);
        const limites = L.latLngBounds(positions);
        const centre = limites.getCenter();
        const zoom = carte.getZoom();
        const max = carte.getMaxZoom();
        const identiques = positions.every(([lat, lng]) => Math.abs(lat - centre.lat) < 0.00001 && Math.abs(lng - centre.lng) < 0.00001);
        if (!imageAtlas.hidden || (!identiques && zoom < max)) {
            const depuisAtlas = !imageAtlas.hidden;
            afficherAtlas(false);
            vuePays.setAttribute('aria-pressed', 'false');
            vueTunis.setAttribute('aria-pressed', 'false');
            const cadrage = carte.getBoundsZoom(limites, false, [88, 88]);
            carte.setView(centre, Math.min(max, Math.max(zoom + 1, Math.min(cadrage, depuisAtlas ? 13 : zoom + 3))));
            if (!identiques) return;
        }
        const liste = document.createElement('div');
        liste.className = 'atlas-liste-groupe';
        const titre = document.createElement('strong');
        titre.textContent = titreGroupe(membres.length);
        liste.append(titre);
        for (const {fiche} of membres) {
            const lien = document.createElement('a');
            lien.className = 'atlas-evenement-lien';
            lien.href = fiche.dataset.detail;
            relierFiche(lien, fiche.dataset.detail);
            lien.append(pictogrammeEvenement(themeEvenement(fiche)), fiche.dataset.titre);
            liste.append(lien);
        }
        L.popup({maxHeight:240}).setLatLng(centre).setContent(liste).openOn(carte);
    }

    function afficherEvenementsAtlas() {
        atlasEvenements.replaceChildren();
        const {clientWidth: largeur, clientHeight: hauteur} = atlasEvenements;
        if (!largeur || !hauteur) return;
        const points = pointsEvenements().map(point => {
            const [lat,lng] = point.position;
            const distance = ({ville:[,latitude,longitude]}) => (lat-latitude)**2 + .64*(lng-longitude)**2;
            const repere = villesAtlas.reduce((proche, candidat) => distance(candidat) < distance(proche) ? candidat : proche);
            return {...point,
                x: largeur * parseFloat(repere.bouton.style.getPropertyValue('--x')) / 100,
                y: hauteur * parseFloat(repere.bouton.style.getPropertyValue('--y')) / 100
            };
        });
        for (const {x,y,membres} of groupesProches(points, 34)) {
            const {fiche} = membres[0];
            const plusieurs = membres.length > 1;
            const lien = document.createElement(plusieurs ? 'button' : 'a');
            lien.className = 'atlas-groupe-evenements';
            lien.style.left = x + 'px';
            lien.style.top = y + 'px';
            if (plusieurs) {
                lien.type = 'button';
                lien.setAttribute('aria-label', titreGroupe(membres.length) + ' · Zoomer');
                lien.addEventListener('click', () => ouvrirGroupe(membres));
                lien.append(pastilleGroupe(membres.length));
            } else {
                const theme = themeEvenement(fiche);
                lien.classList.add('atlas-epingle', 'theme-' + theme[1]);
                lien.href = fiche.dataset.detail;
                relierFiche(lien, fiche.dataset.detail);
                lien.dataset.infobulle = fiche.dataset.titre;
                lien.dataset.infobulleLieu = fiche.dataset.lieu;
                lien.setAttribute('aria-label', fiche.dataset.titre + ' · ' + fiche.dataset.lieu);
                lien.append(pictogrammeEvenement(theme));
            }
            atlasEvenements.append(lien);
        }
    }
    cadrer('pays');
    L.control.zoom({position:'topleft', zoomInTitle:'Zoom avant', zoomOutTitle:'Zoom arrière'}).addTo(carte);
    const credit = '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';
    const fond = L.tileLayer('https://a.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png', {
        maxZoom:19, noWrap:true, className:'fond-atlas',
        attribution:credit + ' · <a href="https://www.openstreetmap.fr/fonds-de-carte/">OSM France</a>'
    }).addTo(carte);
    fond.on('load', () => { etatCarte.textContent = 'Repères au centre des villes.'; });
    fond.once('tileerror', () => {
        carte.removeLayer(fond);
        const secours = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom:19, noWrap:true, className:'fond-atlas', attribution:credit
        }).addTo(carte);
        secours.on('load', () => { etatCarte.textContent = 'Repères au centre des villes.'; });
        secours.on('tileerror', () => { etatCarte.textContent = 'Certaines tuiles sont indisponibles.'; });
    });
    const reperes = L.layerGroup().addTo(carte);
    fetch('gouvernorats-tunisie.geojson').then(reponse => {
        if (!reponse.ok) throw new Error('Gouvernorats indisponibles');
        return reponse.json();
    }).then(contours => {
        const limites = L.geoJSON(contours, {
            style:{className:'contour-gouvernorat', color:'#D9502B', weight:1.15, opacity:.66, fillColor:'#D9502B', fillOpacity:.035},
            attribution:'<a href="https://www.geoboundaries.org/">geoBoundaries</a>',
            onEachFeature: (feature, couche) => {
                couchesWilayas.set(feature.properties.iso, couche);
                const titre = document.createElement('span');
                titre.textContent = feature.properties.nom;
                couche.bindTooltip(titre, {sticky:true, className:'atlas-gouvernorat'});
                const popup = document.createElement('div');
                const nom = document.createElement('strong');
                nom.textContent = feature.properties.nom;
                const bouton = document.createElement('button');
                bouton.type = 'button';
                bouton.textContent = 'Filtrer ici';
                bouton.addEventListener('click', () => filtrerWilaya(couche));
                popup.append(nom, document.createElement('br'), bouton);
                couche.bindPopup(popup);
                couche.on('mouseover', () => couche.setStyle({fillOpacity:.11}));
                couche.on('mouseout', () => limites.resetStyle(couche));
            }
        });
        const afficherLimites = () => {
            if (carte.getZoom() < 13) limites.addTo(carte);
            else limites.remove();
        };
        afficherLimites();
        carte.on('zoomend', afficherLimites);
        if (filtreWilaya.value === 'grand-tunis') {
            cadrer('tunis');
            effacerWilaya.hidden = false;
            effacerWilaya.textContent = 'Grand Tunis ×';
        }
        const selection = couchesWilayas.get(filtreWilaya.value);
        if (selection) {
            effacerWilaya.hidden = false;
            effacerWilaya.textContent = selection.feature.properties.nom + ' ×';
            zoomWilaya(selection);
        } else if (lieu.value.trim()) {
            centrerLieu();
        }
    }).catch(() => {});
    const nomsAtlas = L.layerGroup();
    for (const [nom, position, type] of [
        ['Tunis / تونس', [36.799, 10.171], 'ville'],
        ['Golfe de Tunis', [36.852, 10.366], 'eau'],
        ['Lac de Tunis', [36.820, 10.252], 'eau']
    ]) {
        const texte = document.createElement('span');
        texte.textContent = nom;
        L.marker(position, {
            interactive:false, keyboard:false,
            icon:L.divIcon({className:'atlas-nom atlas-' + type, html:texte, iconSize:[0,0]})
        }).addTo(nomsAtlas);
    }

    function afficherNomsAtlas() {
        if (carte.getZoom() >= 11 && carte.getZoom() <= 13) nomsAtlas.addTo(carte);
        else nomsAtlas.remove();
    }
    afficherNomsAtlas();
    carte.on('zoomend', afficherNomsAtlas);

    function afficherReperes() {
        reperes.clearLayers();
        const points = pointsEvenements().map(point => {
            const {x,y} = carte.latLngToLayerPoint(point.position);
            return {...point,x,y};
        });
        for (const {x,y,membres} of groupesProches(points, 36)) {
            const {fiche, position} = membres[0];
            const plusieurs = membres.length > 1;
            const titre = plusieurs ? titreGroupe(membres.length) : fiche.dataset.titre;
            const theme = themeEvenement(fiche);
            const pastille = plusieurs ? pastilleGroupe(membres.length) : document.createElement('span');
            if (!plusieurs) {
                pastille.className = 'repere-pastille avec-evenements theme-' + theme[1];
                pastille.append(pictogrammeEvenement(theme));
            }
            // Leave space beside the place name printed on the map tiles.
            const icone = L.divIcon({className:'repere-evenement', html:pastille, iconSize:[24,24], iconAnchor:[36,12]});
            const centre = plusieurs ? carte.layerPointToLatLng([x,y]) : position;
            const marqueur = L.marker(centre, {icon:icone, title:titre});
            marqueur.on('add', () => {
                const element = marqueur.getElement();
                element.dataset.infobulle = titre;
                if (!plusieurs) element.dataset.infobulleLieu = fiche.dataset.lieu;
                element.setAttribute('aria-label', plusieurs ? titre + ' · Agrandir ou afficher la liste' : titre + ' · ' + fiche.dataset.lieu);
            });
            marqueur.on('click', () => plusieurs ? ouvrirGroupe(membres) : afficherFiche(fiche.dataset.detail));
            marqueur.addTo(reperes);
        }
    }
    function centrerLieu() {
        const wilaya = [...couchesWilayas.values()].find(couche =>
            cleLieuCarte(couche.feature.properties.nom) === cleLieuCarte(lieu.value));
        if (wilaya) {
            zoomWilaya(wilaya);
            return;
        }
        const selection = villes.find(([nom]) => normaliser(nom) === normaliser(lieu.value));
        const localite = trouverLocaliteCarte(lieu.value);
        if (localite || selection) {
            afficherAtlas(false);
            carte.setView(localite ? [localite.lat,localite.lng] : selection.slice(1), 12);
        }
        else if (!lieu.value.trim() && !filtreWilaya.value) cadrer(vueInitiale);
        if (localite || selection) {
            vuePays.setAttribute('aria-pressed', 'false');
            vueTunis.setAttribute('aria-pressed', 'false');
        }
    }
    lieu.addEventListener('input', centrerLieu);
    carte.on('zoomend resize', afficherReperes);
    new ResizeObserver(afficherEvenementsAtlas).observe(atlasEvenements);
    new MutationObserver(() => {
        afficherReperes();
        afficherEvenementsAtlas();
    }).observe(resultatsCarte, {childList:true});
    afficherReperes();
    afficherEvenementsAtlas();

    centrerLieu();
    fetch('lieux-tunisie.json').then(reponse => reponse.json()).then(localites => {
        localitesCarte = localites.map(item => ({
            ...item,noms:[item.nom,...item.alias].map(cleLieuCarte).filter(Boolean)
        }));
        suggestionsCarte();
        afficherReperes();
        afficherEvenementsAtlas();
        centrerLieu();
    }).catch(() => {});
}

document.querySelector('#effacer-lieu').addEventListener('click', () => {
    choisirVille('');
    lieu.focus();
});
