// Modification d’un événement : le plan de son parking, dans le formulaire. Les places partent avec le reste du formulaire.
// Le plan suit le parking et le créneau choisis. Les places voulues sont retenues, même quand un autre créneau les rend indisponibles.
{
    const section = document.querySelector('[data-places-evenement]');
    const champs = section.closest('form').elements;
    const plan = section.querySelector('[data-places-plan]');
    const message = section.querySelector('[data-places-message]');
    const retablir = section.querySelector('[data-places-retablir]');
    const actuelles = JSON.parse(section.dataset.actuelles);
    const attribuees = Number(section.dataset.attribuees);
    const MAXIMUM = 60;
    let choix = new Set(JSON.parse(section.dataset.choix));
    let cases = [], cleAffichee = '', requete, delai;

    const pluriel = (nombre, mot) => nombre + ' ' + mot + (nombre > 1 ? 's' : '');
    const nomPlace = code => {
        const [etage, numero] = code.split(':').map(Number);
        return (etage ? 'Étage ' + etage : 'RDC') + ' ' + String.fromCharCode(65 + Math.floor((numero - 1) / 10)) + String((numero - 1) % 10 + 1).padStart(2, '0');
    };
    const montant = millimes => (millimes / 1000).toLocaleString('fr-FR', {
        minimumFractionDigits: millimes % 1000 ? 3 : 0, maximumFractionDigits: 3
    }) + ' DT';

    function afficher() {
        for (const place of cases) place.checked = choix.has(place.value);
        const cochees = cases.filter(place => place.checked);
        const nombre = cochees.length + attribuees;
        for (const place of cases) place.disabled = nombre >= MAXIMUM && !place.checked;
        const {tarif, duree} = plan.firstElementChild.dataset;
        section.dataset.nombre = nombre;
        section.querySelector('[data-places-nombre]').textContent = pluriel(nombre, 'place');
        section.querySelector('[data-places-total]').textContent = montant(Math.round(nombre * tarif * duree / 3600)) + ' au total';
        for (const bouton of plan.querySelectorAll('[data-etage]')) {
            const ici = cochees.filter(place => place.value.startsWith(bouton.dataset.etage + ':')).length;
            const badge = bouton.querySelector('[data-choisies-etage]');
            badge.hidden = !ici;
            badge.textContent = pluriel(ici, 'choisie');
        }
        const libres = new Set(cases.map(place => place.value));
        const perdues = [...choix].filter(code => !libres.has(code));
        message.textContent = perdues.length
            ? (perdues.length > 1 ? 'Ces places ne sont pas libres pour ce parking et ce créneau : ' : 'Cette place n’est pas libre pour ce parking et ce créneau : ')
                + perdues.slice(0, 8).map(nomPlace).join(', ') + (perdues.length > 8 ? ' et ' + (perdues.length - 8) + ' autres' : '') + '. Choisissez-en d’autres sur le plan.'
            : nombre >= MAXIMUM ? 'Vous avez atteint le maximum de 60 places.' : '';
        retablir.hidden = !actuelles.length || (choix.size === actuelles.length && actuelles.every(code => choix.has(code)));
    }

    function vider(texte) {
        requete?.abort();
        cleAffichee = '';
        cases = [];
        plan.replaceChildren();
        plan.inert = false;
        section.dataset.etat = 'vide';
        section.querySelector('[data-places-nombre]').textContent = section.querySelector('[data-places-total]').textContent = '';
        retablir.hidden = true;
        message.textContent = texte;
    }

    async function actualiser() {
        clearTimeout(delai);
        const debut = champs.date.value + 'T' + champs.heure.value;
        const fin = champs.date_fin.value + 'T' + champs.heure_fin.value;
        if (!champs.localite_id.value || !champs.parking_propose.value) {
            return vider(selectionInitiale ? 'Chargement du plan…' : 'Choisissez un lieu et un parking pour voir le plan.');
        }
        if (debut.length < 16 || fin.length < 16 || fin <= debut) return vider('Indiquez un créneau valide pour choisir les places.');
        const params = new URLSearchParams({ville: champs.localite_id.value, plan: champs.parking_propose.value, debut, fin,
            hors_evenement: section.dataset.placesEvenement, modification: 1});
        const cle = params.toString();
        if (cle === cleAffichee) {
            if (!plan.inert) section.dataset.etat = cases.length ? 'pret' : 'vide';
            return;
        }
        cleAffichee = cle;
        requete?.abort();
        const controleur = requete = new AbortController();
        section.dataset.etat = 'attente';
        plan.inert = true;
        if (!plan.firstElementChild) message.textContent = 'Chargement du plan…';
        try {
            const reponse = await fetch('parkings-disponibles.php?' + params, {signal: controleur.signal});
            if (!reponse.ok) throw new Error();
            const html = await reponse.text();
            if (controleur.signal.aborted) return;
            plan.innerHTML = html;
            plan.inert = false;
            brancherEtages(plan.querySelector('[data-plan-etages]'));
            if (!plan.querySelector('[name="plan_parking"]')) {
                cases = [];
                section.dataset.etat = 'vide';
                section.querySelector('[data-places-nombre]').textContent = section.querySelector('[data-places-total]').textContent = '';
                message.textContent = 'Ce créneau est déjà passé. Choisissez une date à venir pour modifier les places.';
                return;
            }
            cases = [...plan.querySelectorAll('input[name="places[]"]')];
            section.dataset.etat = 'pret';
            afficher();
        } catch {
            if (!controleur.signal.aborted) vider('Le plan est indisponible pour le moment. Si vous enregistrez, les places actuelles ne changent pas.');
        }
    }

    plan.addEventListener('change', evenement => {
        if (evenement.target.checked) choix.add(evenement.target.value); else choix.delete(evenement.target.value);
        // La personne a repris la main : les places indisponibles sont remplacées par son choix.
        const libres = new Set(cases.map(place => place.value));
        choix = new Set([...choix].filter(code => libres.has(code)));
        afficher();
    });
    retablir.addEventListener('click', () => {
        choix = new Set(actuelles);
        afficher();
        plan.querySelector('.plan-scene').focus({preventScroll: true});
    });
    champs.date.form.addEventListener('parking-actualise', actualiser);
    for (const nom of ['date', 'heure', 'date_fin', 'heure_fin']) {
        champs[nom].addEventListener('change', () => {
            section.dataset.etat = 'attente';
            clearTimeout(delai);
            delai = setTimeout(actualiser, 300);
        });
    }
    actualiser();
}
