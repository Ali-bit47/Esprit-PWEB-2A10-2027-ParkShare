const aideReservation = document.querySelector('[data-aide-reservation]');
const dialogueReservation = document.querySelector('#aide-reservation');
if (aideReservation && dialogueReservation && typeof dialogueReservation.showModal === 'function') {
    aideReservation.hidden = false;
    aideReservation.addEventListener('click', () => {
        dialogueReservation.returnValue = '';
        dialogueReservation.showModal();
    });
    dialogueReservation.addEventListener('close', () => {
        if (dialogueReservation.returnValue !== 'plan') return;
        document.querySelector('#reservation')?.dispatchEvent(new Event('reservation:plan'));
        document.querySelector('#titre-choix-places')?.focus();
    });
}

for (const plan of document.querySelectorAll('.reservation-plan')) {
    const navigation = plan.querySelector('.plan-niveaux');
    if (!navigation) continue;
    const niveaux = [...plan.querySelectorAll('[data-plan-niveau]')];
    const boutons = [...navigation.querySelectorAll('[data-niveau]')];
    function montrerNiveau(niveau) {
        niveaux.forEach(panneau => { panneau.hidden = panneau.dataset.planNiveau !== niveau; });
        boutons.forEach(bouton => bouton.setAttribute('aria-pressed', String(bouton.dataset.niveau === niveau)));
    }
    boutons.forEach(bouton => bouton.addEventListener('click', () => montrerNiveau(bouton.dataset.niveau)));
    plan.addEventListener('plan:niveau', evenement => montrerNiveau(evenement.detail));
    const initial = niveaux.find(panneau => panneau.querySelector('input:checked'))
        ?? niveaux.find(panneau => panneau.querySelector('input, .case-parking.libre')) ?? niveaux[0];
    montrerNiveau(initial.dataset.planNiveau);
    navigation.hidden = false;
}

for (const plan of document.querySelectorAll(':is([data-reservation-etapes], [data-plan-changement]) .reservation-plan')) {
    const navigation = plan.querySelector('.plan-secteurs');
    const boutons = [...navigation.querySelectorAll('[data-secteur]')];
    const cellules = [...plan.querySelectorAll('[data-plan-secteur]')];
    function montrerSecteur(secteur) {
        cellules.forEach(cellule => { cellule.hidden = cellule.dataset.planSecteur !== secteur; });
        boutons.forEach(bouton => bouton.setAttribute('aria-pressed', String(bouton.dataset.secteur === secteur)));
    }
    function compterSecteurs() {
        const niveau = plan.querySelector('[data-plan-niveau]:not([hidden])');
        for (const bouton of boutons) {
            const libres = niveau?.querySelectorAll('[data-plan-secteur="' + bouton.dataset.secteur + '"].libre').length ?? 0;
            bouton.querySelector('[data-libres-secteur]').textContent = libres ? '· ' + libres + (libres === 1 ? ' libre' : ' libres') : '· Complet';
        }
    }
    plan.addEventListener('plan:niveau', compterSecteurs);
    plan.querySelectorAll('[data-niveau]').forEach(bouton => bouton.addEventListener('click', compterSecteurs));
    compterSecteurs();
    const premier = plan.querySelector('[data-plan-niveau]:not([hidden]) .case-parking.libre[data-plan-secteur]');
    montrerSecteur(premier?.dataset.planSecteur ?? '0');
    boutons.forEach(bouton => bouton.addEventListener('click', () => montrerSecteur(bouton.dataset.secteur)));
    plan.addEventListener('plan:place', evenement => montrerSecteur(evenement.detail));
    navigation.hidden = false;
}

const suggestion = document.querySelector('#suggestion-places');
if (suggestion) {
    const formulaire = suggestion.closest('form');
    const grille = suggestion.closest('.choix-plan');
    const compteur = grille.querySelector('#compteur-plan');
    const message = grille.querySelector('#message-plan');
    const recap = formulaire.querySelector('[data-recap-places]');
    const puces = formulaire.querySelector('[data-puces-places]');
    const instruction = formulaire.querySelector('.reservation-instruction');
    const cases = [...grille.querySelectorAll('input[name="places_plan[]"]')];
    const champQuantite = formulaire.elements.quantite;
    const quantiteAuto = champQuantite.hasAttribute('data-quantite-plan');
    const quantite = () => Number(champQuantite.value);
    const limite = quantiteAuto ? Number(formulaire.dataset.placesMax) : null;
    const selection = () => cases.filter(casePlace => casePlace.checked);
    const changement = formulaire.hasAttribute('data-plan-changement');
    const remplacementDirect = changement && quantite() === 1;

    function afficherSelection() {
        const places = selection();
        if (quantiteAuto) champQuantite.value = String(places.length);
        compteur.textContent = quantiteAuto
            ? places.length + (places.length === 1 ? ' place sélectionnée' : ' places sélectionnées')
            : places.length + ' / ' + quantite() + ' sélectionnées';
        if (instruction && !quantiteAuto) instruction.textContent = 'Sélectionnez ' + quantite() + (quantite() === 1 ? ' place' : ' places') + ' de parking pour l’événement.';
        if (recap) recap.textContent = compteur.textContent;
        if (puces) puces.replaceChildren(...places.map(place => {
            const puce = document.createElement('button');
            puce.type = 'button';
            const groupe = document.createElement('span');
            const retirer = document.createElement('button');
            retirer.type = 'button';
            retirer.textContent = '×';
            retirer.setAttribute('aria-label', 'Retirer ' + place.dataset.placeLibelle);
            puce.textContent = place.dataset.placeLibelle;
            puce.setAttribute('aria-label', 'Voir ' + place.dataset.placeLibelle + ' sur le plan');
            function montrerPlace() {
                formulaire.dispatchEvent(new Event('reservation:plan'));
                grille.dispatchEvent(new CustomEvent('plan:place', {detail:place.closest('[data-plan-secteur]').dataset.planSecteur}));
                grille.dispatchEvent(new CustomEvent('plan:niveau', {detail:place.closest('[data-plan-niveau]').dataset.planNiveau}));
                place.focus();
                place.closest('label').scrollIntoView({block:'nearest', inline:'nearest'});
            }
            puce.addEventListener('click', montrerPlace);
            retirer.addEventListener('click', () => {
                place.checked = false;
                place.dispatchEvent(new Event('change', {bubbles:true}));
                montrerPlace();
            });
            groupe.append(puce, retirer);
            return groupe;
        }));
        for (const casePlace of cases) {
            casePlace.disabled = !remplacementDirect && !casePlace.checked && places.length >= (quantiteAuto ? limite : quantite());
        }
    }

    formulaire.elements.quantite.addEventListener('input', () => {
        suggestion.setAttribute('aria-pressed', 'false');
        selection().slice(Math.max(0, quantite())).forEach(casePlace => { casePlace.checked = false; });
        message.textContent = '';
        afficherSelection();
    });
    grille.addEventListener('change', evenement => {
        if (remplacementDirect && cases.includes(evenement.target) && evenement.target.checked) {
            cases.forEach(place => { if (place !== evenement.target) place.checked = false; });
        }
        suggestion.setAttribute('aria-pressed', 'false');
        message.textContent = '';
        afficherSelection();
    });
    if (changement) formulaire.addEventListener('submit', evenement => {
        if (selection().length === quantite()) return;
        evenement.preventDefault();
        message.textContent = 'Sélectionnez exactement ' + quantite() + ' place(s) pour confirmer le changement.';
        message.scrollIntoView({block:'nearest'});
    });

    function suitesVoisines() {
        const suites = [];
        let precedente;
        for (const place of cases) {
            const [niveau, numero] = place.value.split(':').map(Number);
            if (!precedente || precedente.niveau !== niveau || precedente.numero + 1 !== numero
                || Math.floor((precedente.numero - 1) / 10) !== Math.floor((numero - 1) / 10)) suites.push([]);
            suites.at(-1).push(place);
            precedente = {niveau, numero};
        }
        return suites;
    }

    function appliquerSuggestion(suite) {
        cases.forEach(place => { place.checked = suite.includes(place); });
        grille.dispatchEvent(new CustomEvent('plan:place', {
            detail: suite[0].closest('[data-plan-secteur]').dataset.planSecteur
        }));
        grille.dispatchEvent(new CustomEvent('plan:niveau', {
            detail: suite[0].closest('[data-plan-niveau]').dataset.planNiveau
        }));
        suggestion.setAttribute('aria-pressed', 'true');
        message.textContent = 'Suggestion sélectionnée. Vous pouvez encore la modifier avant de confirmer.';
        afficherSelection();
    }

    const dialogue = grille.querySelector('.dialogue-voisines');
    if (dialogue && quantiteAuto) {
        const demande = dialogue.querySelector('[data-demande-voisines]');
        const saisie = dialogue.querySelector('[data-quantite-voisines]');
        const info = dialogue.querySelector('[data-message-voisines]');
        const confirmer = dialogue.querySelector('[data-confirmer-voisines]');
        let proposition = null;
        suggestion.addEventListener('click', () => {
            proposition = null;
            demande.hidden = false;
            confirmer.hidden = false;
            info.textContent = '';
            confirmer.textContent = 'Rechercher';
            saisie.value = String(selection().length || Math.min(2, limite));
            dialogue.showModal();
            saisie.select();
        });
        dialogue.querySelector('[data-annuler-voisines]').addEventListener('click', () => dialogue.close());
        dialogue.addEventListener('keydown', event => {
            if (event.key === 'Enter' && event.target === saisie) {
                event.preventDefault();
                confirmer.click();
            }
        });
        confirmer.addEventListener('click', () => {
            if (proposition) {
                appliquerSuggestion(proposition);
                dialogue.close();
                return;
            }
            const nombre = Number(saisie.value);
            if (!Number.isInteger(nombre) || nombre < 1 || nombre > 60) {
                info.textContent = 'Saisissez un nombre entier entre 1 et 60.';
                return;
            }
            const suites = suitesVoisines();
            const groupe = nombre <= limite ? suites.find(suite => suite.length >= nombre) : null;
            if (groupe) {
                appliquerSuggestion(groupe.slice(0, nombre));
                dialogue.close();
                return;
            }
            const plusLongue = suites.reduce((max, suite) => suite.length > max.length ? suite : max, []);
            const maximum = Math.min(limite, plusLongue.length);
            if (!maximum) {
                info.textContent = 'Aucune place disponible sur le plan.';
                confirmer.hidden = true;
                return;
            }
            proposition = plusLongue.slice(0, maximum);
            demande.hidden = true;
            info.textContent = maximum === 1
                ? 'Une seule place est disponible côte à côte. Voulez-vous la sélectionner ?'
                : 'Maximum ' + maximum + ' places côte à côte disponibles. Voulez-vous les sélectionner ?';
            confirmer.textContent = 'Sélectionner ' + maximum + (maximum === 1 ? ' place' : ' places');
            confirmer.focus();
        });
    } else {
        suggestion.addEventListener('click', () => {
            const nombre = quantite();
            const groupe = suitesVoisines().find(suite => suite.length >= nombre);
            if (groupe && nombre > 0) appliquerSuggestion(groupe.slice(0, nombre));
            else message.textContent = 'Aucun groupe de ' + nombre + ' places côte à côte. Choisissez directement sur le plan.';
        });
    }
    const paramsIA = new URLSearchParams(location.search);
    const countIA = Number(paramsIA.get('places'));
    if (quantiteAuto && !selection().length && Number.isInteger(countIA) && countIA>0 && countIA<=10) {
        const groups = suitesVoisines().filter(s => s.length>=countIA);
        if (paramsIA.get('entree')) {
            // Entrance is beside the first aisle, left side of each floor.
            const distance = s => {
                const [floor,n] = s[0].value.split(':').map(Number);
                return floor*100 + Math.floor((n-1)/20)*10 + (n-1)%10;
            };
            groups.sort((a,b)=>distance(a)-distance(b));
        }
        if (groups.length && countIA<=limite) appliquerSuggestion(groups[0].slice(0,countIA));
        else message.textContent='Disponibilité modifiée. Choisissez vos places sur le plan.';
    }
    afficherSelection();
}

for (const billet of document.querySelectorAll('.qr-billet')) {
    const code = qrcode(0, 'M');
    code.addData(new URL(billet.dataset.billet, location.href).href);
    code.make();
    const image = document.createElement('img');
    image.src = code.createDataURL(5, 20);
    image.alt = 'QR du billet';
    billet.append(image);
}

for (const navigation of document.querySelectorAll('.plan-equipements')) {
    const plan = navigation.closest('.reservation-plan');
    const boutons = [...navigation.querySelectorAll('[data-equipement-filtre]')];
    boutons.forEach(bouton => bouton.addEventListener('click', () => {
        const type = bouton.dataset.equipementFiltre;
        boutons.forEach(item => item.setAttribute('aria-pressed', String(item === bouton)));
        plan.querySelectorAll('[data-equipement]').forEach(place => {
            place.classList.toggle('equipement-repere', !!type && place.dataset.equipement === type);
            place.classList.toggle('equipement-estompe', !!type && place.dataset.equipement !== type);
        });
        if (!type) return;
        const place = plan.querySelector('[data-equipement="' + type + '"].libre') ?? plan.querySelector('[data-equipement="' + type + '"]');
        if (place) {
            plan.dispatchEvent(new CustomEvent('plan:place', {detail:place.dataset.planSecteur}));
            plan.dispatchEvent(new CustomEvent('plan:niveau', {detail:place.closest('[data-plan-niveau]').dataset.planNiveau}));
        }
    }));
    navigation.hidden = false;
}
