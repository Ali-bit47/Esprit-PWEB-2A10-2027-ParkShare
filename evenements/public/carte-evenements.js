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
    const limitesTunisie = [[30.23, 7.52], [37.36, 11.6]];
    const grandTunis = [[36.75, 10.10], [36.90, 10.36]];
    // En dessous : la carte du pays dessinée ici. À partir de ce zoom : le plan des rues.
    const zoomRues = 9;
    const calme = matchMedia('(prefers-reduced-motion: reduce)');
    const carte = L.map(carteElement, {
        scrollWheelZoom:false, zoomControl:false, zoomSnap:0.1, minZoom:5, maxZoom:18,
        maxBounds:[[28.8, 2.5], [38.6, 16.6]], maxBoundsViscosity:.8
    });
    const plans = {};
    for (const [nom, ordre] of [['voisins', 150], ['routes', 410], ['noms', 450], ['trajet', 460]]) {
        carte.createPane(nom).style.zIndex = ordre;
        carte.getPane(nom).style.pointerEvents = 'none';
        plans[nom] = {pane:nom, interactive:false, renderer:L.svg({pane:nom, padding:.5})};
    }
    const vuePays = document.querySelector('#carte-vue-tunisie');
    const vueTunis = document.querySelector('#carte-vue-tunis');
    const boutonTour = document.querySelector('#carte-parcourir');
    const boutonPres = document.querySelector('#carte-pres');
    const filtreWilaya = document.querySelector('#filtre-gouvernorat');
    const effacerWilaya = document.querySelector('#effacer-gouvernorat');
    const formulaireCarte = filtreWilaya.form;
    const couchesWilayas = new Map();
    const raccourcis = [...document.querySelectorAll('[data-wilaya]')];
    const creer = (balise, classe = '', texte = '') => {
        const element = document.createElement(balise);
        if (classe) element.className = classe;
        element.textContent = texte;
        return element;
    };

    /* ---------- Cadrage ---------- */
    let vue = 'pays';
    function choisirVue(nom) {
        vue = nom;
        vuePays.setAttribute('aria-pressed', String(nom === 'pays'));
        vueTunis.setAttribute('aria-pressed', String(nom === 'tunis'));
    }
    function allerA(limites, options, anime = true) {
        // Un zoom entier pour le plan des rues : ses carreaux restent nets et sans joints visibles.
        carte.options.zoomSnap = 0.1;
        const marge = L.point(options.paddingTopLeft ?? options.padding).add(options.paddingBottomRight ?? options.padding);
        if (Math.min(carte.getBoundsZoom(limites, false, marge), options.maxZoom ?? Infinity) >= zoomRues) carte.options.zoomSnap = 1;
        if (anime && !calme.matches) carte.flyToBounds(limites, {duration:.8, ...options});
        else carte.fitBounds(limites, {animate:false, ...options});
    }
    function cadrer(nom, anime = true) {
        choisirVue(nom);
        // La place des photos au-dessus des villes du nord est gardée libre.
        if (nom === 'tunis') allerA(grandTunis, {padding:[24,30], maxZoom:13}, anime);
        else allerA(limitesTunisie, {paddingTopLeft:[8,48], paddingBottomRight:[8,10]}, anime);
    }
    function zoomWilaya(couche) {
        choisirVue('');
        allerA(couche.getBounds(), {paddingTopLeft:[24,54], paddingBottomRight:[24,24], maxZoom:12});
    }
    cadrer('pays', false);
    carte.on('dragstart', () => choisirVue(''));
    new ResizeObserver(() => {
        carte.invalidateSize({pan:false});
        if (vue) cadrer(vue, false);
    }).observe(carteElement);

    /* ---------- Gouvernorats ---------- */
    function actualiserWilayas() {
        const code = filtreWilaya.value;
        raccourcis.forEach(bouton => bouton.setAttribute('aria-pressed', String(bouton.dataset.wilaya === code)));
        couchesWilayas.forEach((couche, iso) => {
            couche.getElement()?.classList.toggle('choisi', iso === code);
            if (iso === code) couche.bringToFront();
        });
    }
    function survolerWilaya(iso, actif) {
        couchesWilayas.get(iso)?.getElement()?.classList.toggle('survol', actif);
        raccourcis.find(bouton => bouton.dataset.wilaya === iso)?.classList.toggle('survol', actif);
    }
    function filtrer(code, nom) {
        filtreWilaya.value = code;
        if (code) lieu.value = '';
        ouvrirSuggestions(false);
        effacerWilaya.hidden = !code;
        effacerWilaya.textContent = nom + ' ×';
        carte.closePopup();
        formulaireCarte.requestSubmit();
    }
    function filtrerWilaya(couche) {
        const {iso, nom} = couche.feature.properties;
        zoomWilaya(couche);
        if (filtreWilaya.value !== iso) filtrer(iso, nom);
    }
    formulaireCarte.addEventListener('submit', actualiserWilayas);
    raccourcis.forEach(bouton => {
        const code = bouton.dataset.wilaya;
        const nom = bouton.childNodes[2]?.textContent.trim() || bouton.textContent.trim();
        bouton.addEventListener('click', () => {
            if (filtreWilaya.value === code) {
                effacerWilaya.click();
                return;
            }
            const couche = couchesWilayas.get(code);
            if (couche) {
                filtrerWilaya(couche);
                return;
            }
            if (code === 'grand-tunis') cadrer('tunis');
            filtrer(code, nom);
        });
        for (const [type, actif] of [['pointerenter', true], ['pointerleave', false], ['focus', true], ['blur', false]]) {
            bouton.addEventListener(type, () => survolerWilaya(code, actif));
        }
    });
    effacerWilaya.addEventListener('click', () => {
        filtrer('', '');
        cadrer('pays');
    });
    vuePays.addEventListener('click', () => filtreWilaya.value ? effacerWilaya.click() : cadrer('pays'));
    vueTunis.addEventListener('click', () => cadrer('tunis'));

    /* ---------- Fond : pays, routes, puis rues ---------- */
    const lireContours = nom => fetch(nom + '.geojson').then(reponse => reponse.ok ? reponse.json() : Promise.reject(new Error(nom)));
    lireContours('terres-voisines').then(terres => L.geoJSON(terres, {
        ...plans.voisins, style:{className:'carte-voisin'}, filter:({properties}) => properties.code !== 'TUN'
    }).addTo(carte)).catch(() => {});
    lireContours('routes-tunisie').then(routes => L.geoJSON(routes, {
        ...plans.routes, style:{className:'carte-route'}
    }).addTo(carte)).catch(() => {});
    lireContours('gouvernorats-tunisie').then(contours => {
        const totaux = Object.fromEntries(raccourcis.map(bouton => [bouton.dataset.wilaya, Number(bouton.querySelector('.explorer-total')?.textContent)]));
        L.geoJSON(contours, {
            renderer:L.svg({padding:.5}),
            style:({properties:{iso}}) => {
                const total = totaux[iso] || 0;
                return {className:'carte-wilaya niveau-' + (total > 4 ? 4 : total > 2 ? 3 : total)};
            },
            attribution:'<a href="https://www.geoboundaries.org/">geoBoundaries</a>',
            onEachFeature: ({properties:{iso, nom}}, couche) => {
                couchesWilayas.set(iso, couche);
                couche.bindTooltip(creer('span', '', nom + (totaux[iso] ? ' · ' + titreGroupe(totaux[iso]) : '')), {sticky:true, className:'carte-bulle', opacity:1});
                couche.on('mouseover', () => survolerWilaya(iso, true));
                couche.on('mouseout', () => survolerWilaya(iso, false));
                couche.on('click', () => filtrerWilaya(couche));
            }
        }).addTo(carte);
        etatCarte.textContent = '';
        actualiserWilayas();
        if (filtreWilaya.value === 'grand-tunis') {
            cadrer('tunis', false);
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
    }).catch(() => { etatCarte.textContent = ''; });
    L.control.zoom({position:'bottomright', zoomInTitle:'Zoom avant', zoomOutTitle:'Zoom arrière'}).addTo(carte);
    carte.attributionControl.setPrefix(false);
    const credit = '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';
    const rues = (adresse, attribution) => L.tileLayer(adresse, {minZoom:zoomRues, maxZoom:19, noWrap:true, updateWhenZooming:false, className:'fond-atlas', attribution});
    const fond = rues('https://a.tile.openstreetmap.fr/osmfr/{z}/{x}/{y}.png', credit + ' · <a href="https://www.openstreetmap.fr/fonds-de-carte/">OSM France</a>').addTo(carte);
    fond.once('tileerror', () => {
        carte.removeLayer(fond);
        rues('https://tile.openstreetmap.org/{z}/{x}/{y}.png', credit).addTo(carte);
    });

    /* ---------- Événements ---------- */
    const reperes = L.layerGroup().addTo(carte);
    let affiches = [];
    let distances = new Map();
    const lienAffiche = () => resultatsCarte.dataset.affiche;

    function montrerFiche(detail, suivre = false) {
        resultatsCarte.dispatchEvent(new CustomEvent(suivre ? 'explorer:suivre' : 'explorer:selectionner', {detail}));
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
        return n + (n > 1 ? ' événements' : ' événement');
    }
    function photoDe(fiche) {
        const photo = creer('img');
        photo.src = fiche.querySelector('.photo').src;
        photo.alt = '';
        return photo;
    }
    const tete = ({membres}) => membres.find(({fiche}) => fiche.dataset.detail === lienAffiche()) ?? membres[0];

    function afficherReperes() {
        cacherApercu();
        reperes.clearLayers();
        const points = pointsEvenements().map(point => {
            const {x, y} = carte.latLngToLayerPoint(point.position);
            return {...point, x, y};
        });
        affiches = groupesProches(points, 46).map(({x, y, membres}) => {
            const plusieurs = membres.length > 1;
            const repere = {membres, plusieurs, pin:creer('span', 'carte-pin' + (plusieurs ? ' a-plusieurs' : ''))};
            repere.photo = photoDe(tete(repere).fiche);
            repere.pin.append(repere.photo);
            if (plusieurs) repere.pin.append(creer('b', '', membres.length));
            repere.marqueur = L.marker(plusieurs ? carte.layerPointToLatLng([x, y]) : membres[0].position, {
                icon:L.divIcon({className:'carte-repere', html:repere.pin, iconSize:[44,52], iconAnchor:[22,52]}), riseOnHover:true
            });
            repere.marqueur.on('add', () => {
                const element = repere.marqueur.getElement();
                const {titre, lieu: adresse} = membres[0].fiche.dataset;
                element.setAttribute('aria-label', plusieurs ? titreGroupe(membres.length) + ' · Agrandir ou afficher la liste' : titre + ' · ' + adresse);
                element.addEventListener('focus', () => { if (element.matches(':focus-visible')) montrerApercu(repere); });
                element.addEventListener('blur', cacherApercu);
            });
            repere.marqueur.on('mouseover', () => { if (matchMedia('(hover: hover)').matches) montrerApercu(repere); });
            repere.marqueur.on('mouseout', cacherApercu);
            repere.marqueur.on('click', () => {
                arreterTour();
                if (plusieurs) ouvrirGroupe(membres);
                else montrerFiche(membres[0].fiche.dataset.detail);
            });
            return repere;
        });
        affiches.forEach(({marqueur}) => marqueur.addTo(reperes));
        marquerAffiche();
        afficherNoms();
    }
    // L’événement montré à droite ressort sur la carte.
    function marquerAffiche() {
        for (const repere of affiches) {
            const actif = repere.membres.some(({fiche}) => fiche.dataset.detail === lienAffiche());
            repere.pin.classList.toggle('actif', actif);
            repere.marqueur.setZIndexOffset(actif ? 1000 : 0);
            const source = tete(repere).fiche.querySelector('.photo').src;
            if (repere.photo.src !== source) repere.photo.src = source;
        }
    }
    resultatsCarte.addEventListener('explorer:affiche', () => {
        if (tour && lienAffiche() !== tour.detail) arreterTour();
        marquerAffiche();
    });

    let apercu = null;
    function cacherApercu() {
        apercu?.remove();
        apercu = null;
    }
    function ligneEvenement({fiche}) {
        const {titre, lieu: adresse} = fiche.dataset;
        const textes = creer('span');
        textes.append(creer('strong', '', titre), creer('span', '', adresse));
        return [photoDe(fiche), textes];
    }
    function montrerApercu(repere, membre = null) {
        cacherApercu();
        const contenu = creer('div', 'carte-apercu-contenu');
        if (repere.plusieurs && !membre) {
            contenu.classList.add('liste');
            for (const autre of repere.membres.slice(0, 3)) {
                const ligne = creer('div');
                ligne.append(...ligneEvenement(autre));
                contenu.append(ligne);
            }
            if (repere.membres.length > 3) contenu.append(creer('small', '', '+ ' + titreGroupe(repere.membres.length - 3)));
        } else {
            const {fiche} = membre ?? repere.membres[0];
            const km = distances.get(fiche.dataset.detail);
            contenu.append(photoDe(fiche), creer('strong', '', fiche.dataset.titre), creer('span', '', fiche.querySelector('time').textContent.trim()),
                creer('span', '', fiche.dataset.lieu + (km === undefined ? '' : ' · à ' + km + ' km')), creer('b', '', fiche.querySelector('.badge').textContent));
        }
        const {x, y} = carte.latLngToContainerPoint(repere.marqueur.getLatLng());
        const {x: largeur, y: hauteur} = carte.getSize();
        const direction = x < 110 ? 'right' : x > largeur - 110 ? 'left' : y > hauteur * .55 || y > 260 ? 'top' : 'bottom';
        apercu = L.tooltip({direction, opacity:1, className:'carte-apercu',
            offset:{top:[0,-54], bottom:[0,6], left:[-26,-26], right:[26,-26]}[direction]
        }).setLatLng(repere.marqueur.getLatLng()).setContent(contenu).addTo(carte);
    }

    function ouvrirGroupe(membres) {
        cacherApercu();
        const limites = L.latLngBounds(membres.map(({position}) => position));
        const identiques = limites.getNorthEast().distanceTo(limites.getSouthWest()) < 5;
        if (!identiques && carte.getZoom() < 16) {
            choisirVue('');
            allerA(limites, {paddingTopLeft:[60,84], paddingBottomRight:[60,40], maxZoom:Math.max(13, carte.getZoom() + 1.5)});
            return;
        }
        const liste = creer('div', 'carte-groupe');
        for (const membre of membres) {
            const bouton = creer('button');
            bouton.type = 'button';
            bouton.append(...ligneEvenement(membre));
            bouton.addEventListener('click', () => {
                carte.closePopup();
                montrerFiche(membre.fiche.dataset.detail);
            });
            liste.append(bouton);
        }
        L.popup({maxHeight:240, minWidth:210, offset:[0,-44]}).setLatLng(limites.getCenter()).setContent(liste).openOn(carte);
    }

    /* ---------- Noms ---------- */
    const noms = L.layerGroup().addTo(carte);
    const villesNommees = ['Tunis', 'Sfax', 'Sousse', 'Gabès', 'Bizerte', 'Kairouan', 'Gafsa', 'Tozeur', 'Tataouine', 'Djerba', 'Kasserine', 'Le Kef', 'Nabeul', 'Médenine', 'Mahdia']
        .map(nom => villes.find(([ville]) => ville === nom));
    const regions = [['Mer Méditerranée', 35.45, 13.15, 'eau'], ['Algérie', 33.3, 6.1, 'pays'], ['Libye', 31.35, 12.75, 'pays']];
    const eaux = [['Golfe de Tunis', 36.852, 10.366, 'eau'], ['Lac de Tunis', 36.820, 10.252, 'eau']];
    function poserNom(texte, position, classe, decalage) {
        const nom = creer('span', '', texte);
        nom.style.translate = decalage;
        L.marker(position, {interactive:false, keyboard:false, pane:'noms',
            icon:L.divIcon({className:'carte-nom ' + classe, html:nom, iconSize:[0,0]})}).addTo(noms);
    }
    function afficherNoms() {
        noms.clearLayers();
        const zoom = carte.getZoom();
        carteElement.classList.toggle('carte-rues', zoom >= zoomRues);
        if (zoom >= zoomRues) {
            if (zoom >= 11 && zoom <= 13) eaux.forEach(([nom, lat, lng, classe]) => poserNom(nom, [lat, lng], classe, '-50% -50%'));
            return;
        }
        regions.forEach(([nom, lat, lng, classe]) => poserNom(nom, [lat, lng], classe, '-50% -50%'));
        // Un nom de ville ne passe jamais sous une photo ni sur un autre nom.
        const pris = affiches.map(({marqueur}) => {
            const {x, y} = carte.latLngToLayerPoint(marqueur.getLatLng());
            return [x - 25, y - 56, x + 25, y + 2];
        });
        for (const [nom, ...position] of villesNommees) {
            const {x, y} = carte.latLngToLayerPoint(position);
            const largeur = nom.length * 7 + 8;
            const libre = ([gauche, haut, droite, bas]) => pris.every(([g, h, d, b]) => droite < g || gauche > d || bas < h || haut > b);
            const place = [[[x + 6, y - 8, x + 6 + largeur, y + 8], '8px -50%'], [[x - 6 - largeur, y - 8, x - 6, y + 8], 'calc(-100% - 8px) -50%'],
                [[x - largeur / 2, y + 5, x + largeur / 2, y + 21], '-50% 6px']].find(([zone]) => libre(zone));
            if (!place) continue;
            pris.push(place[0]);
            poserNom(nom, position, 'ville', place[1]);
        }
    }

    /* ---------- Parcourir les événements ---------- */
    const trajet = L.layerGroup().addTo(carte);
    let tour = null;
    function tracer(depart, arrivee) {
        const [a, b] = [depart, arrivee].map(position => carte.latLngToLayerPoint(position));
        const longueur = a.distanceTo(b);
        if (longueur < 8) return;
        trajet.eachLayer(ligne => ligne.getElement()?.classList.add('passee'));
        const milieu = L.point((a.x + b.x) / 2 + (b.y - a.y) * .22, (a.y + b.y) / 2 - (b.x - a.x) * .22);
        const courbe = Array.from({length:25}, (_, i) => {
            const t = i / 24;
            return carte.layerPointToLatLng([(1 - t) ** 2 * a.x + 2 * t * (1 - t) * milieu.x + t * t * b.x, (1 - t) ** 2 * a.y + 2 * t * (1 - t) * milieu.y + t * t * b.y]);
        });
        const trait = L.polyline(courbe, {...plans.trajet, className:'carte-trajet', smoothFactor:0}).addTo(trajet).getElement();
        if (calme.matches) return;
        const total = trait.getTotalLength();
        trait.animate([{strokeDasharray:total, strokeDashoffset:total}, {strokeDasharray:total, strokeDashoffset:0}], {duration:800, easing:'ease-in-out'});
    }
    function arreterTour() {
        if (!tour) return;
        clearTimeout(tour.minuteur);
        clearTimeout(tour.carton);
        tour = null;
        trajet.clearLayers();
        cacherApercu();
        boutonTour.setAttribute('aria-pressed', 'false');
    }
    function etapeTour() {
        const point = tour.points[tour.rang];
        if (!point) {
            arreterTour();
            return;
        }
        const precedent = tour.points[tour.rang - 1];
        cacherApercu();
        tour.rang++;
        tour.detail = point.fiche.dataset.detail;
        montrerFiche(tour.detail, true);
        if (precedent) tracer(precedent.position, point.position);
        tour.carton = setTimeout(() => {
            const repere = affiches.find(({membres}) => membres.some(({fiche}) => fiche === point.fiche));
            if (repere) montrerApercu(repere, point);
        }, precedent && !calme.matches ? 800 : 0);
        tour.minuteur = setTimeout(etapeTour, 3600);
    }
    boutonTour.addEventListener('click', () => {
        if (tour) {
            arreterTour();
            return;
        }
        const points = pointsEvenements();
        if (!points.length) return;
        carte.closePopup();
        boutonTour.setAttribute('aria-pressed', 'true');
        tour = {points, rang:0, detail:lienAffiche()};
        // Tous les événements du parcours doivent tenir sur la carte.
        const visible = carte.getBounds();
        const deplacer = !points.every(({position}) => visible.contains(position));
        if (deplacer) {
            if (filtreWilaya.value) allerA(L.latLngBounds(points.map(({position}) => position)), {paddingTopLeft:[60,84], paddingBottomRight:[60,40], maxZoom:13});
            else cadrer('pays');
        }
        tour.minuteur = setTimeout(etapeTour, deplacer && !calme.matches ? 950 : 0);
    });
    document.addEventListener('keydown', evenement => { if (evenement.key === 'Escape') arreterTour(); });
    carte.on('dragstart', arreterTour);

    /* ---------- Autour de moi ---------- */
    const moi = L.layerGroup().addTo(carte);
    let finMessage;
    function message(texte) {
        etatCarte.textContent = texte;
        clearTimeout(finMessage);
        finMessage = setTimeout(() => { etatCarte.textContent = ''; }, 5000);
    }
    // La position reste dans le navigateur : les distances sont calculées ici.
    function situer({coords:{latitude, longitude}}) {
        boutonPres.disabled = false;
        const ici = L.latLng(latitude, longitude);
        if (!L.latLngBounds(limitesTunisie).pad(.05).contains(ici)) {
            message('Vous n’êtes pas en Tunisie en ce moment.');
            return;
        }
        const proches = pointsEvenements().map(point => ({...point, metres:ici.distanceTo(point.position)})).sort((a, b) => a.metres - b.metres);
        if (!proches.length) return;
        boutonPres.setAttribute('aria-pressed', 'true');
        distances = new Map(proches.map(({fiche, metres}) => [fiche.dataset.detail, Math.max(1, Math.round(metres / 1000))]));
        moi.clearLayers();
        L.marker(ici, {icon:L.divIcon({className:'carte-moi', iconSize:[18,18]}), interactive:false, keyboard:false}).addTo(moi);
        montrerFiche(proches[0].fiche.dataset.detail, true);
        choisirVue('');
        carte.once('moveend', () => setTimeout(() => {
            const repere = affiches.find(({membres}) => membres.some(({fiche}) => fiche === proches[0].fiche));
            if (repere) montrerApercu(repere, proches[0]);
        }, 60));
        allerA(L.latLngBounds([ici, ...proches.slice(0, 3).map(({position}) => position)]), {paddingTopLeft:[60,90], paddingBottomRight:[60,50], maxZoom:13});
    }
    boutonPres.hidden = !navigator.geolocation;
    boutonPres.addEventListener('click', () => {
        arreterTour();
        if (boutonPres.getAttribute('aria-pressed') === 'true') {
            boutonPres.setAttribute('aria-pressed', 'false');
            moi.clearLayers();
            distances = new Map();
            cadrer('pays');
            return;
        }
        boutonPres.disabled = true;
        navigator.geolocation.getCurrentPosition(situer, () => {
            boutonPres.disabled = false;
            message('Autorisez la localisation dans le navigateur pour voir les événements proches.');
        }, {timeout:10000, maximumAge:60000});
    });

    /* ---------- Recherche par lieu ---------- */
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
            choisirVue('');
            carte.setView(localite ? [localite.lat, localite.lng] : selection.slice(1), 12);
        } else if (!lieu.value.trim() && !filtreWilaya.value && !vue) {
            cadrer('pays');
        }
    }
    lieu.addEventListener('input', centrerLieu);
    carte.on('zoomend resize', () => {
        trajet.clearLayers();
        afficherReperes();
    });
    new MutationObserver(() => {
        arreterTour();
        afficherReperes();
    }).observe(resultatsCarte, {childList:true});
    afficherReperes();
    centrerLieu();
    fetch('lieux-tunisie.json').then(reponse => reponse.json()).then(localites => {
        localitesCarte = localites.map(item => ({
            ...item, noms:[item.nom, ...item.alias].map(cleLieuCarte).filter(Boolean)
        }));
        suggestionsCarte();
        afficherReperes();
        if (lieu.value.trim()) centrerLieu();
    }).catch(() => {});
}

document.querySelector('#effacer-lieu').addEventListener('click', () => {
    choisirVille('');
    lieu.focus();
});
