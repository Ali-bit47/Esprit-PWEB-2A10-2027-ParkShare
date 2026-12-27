// Page Parking : passer d’un étage à l’autre sans recharger, garder la sélection et calculer le total.
{
    const formulaire = document.querySelector('.parking-choix');
    const mouvement = !matchMedia('(prefers-reduced-motion: reduce)').matches;
    const nomEtage = etage => etage ? 'Étage ' + etage : 'RDC';
    const pluriel = (nombre, mot) => nombre + ' ' + mot + (nombre > 1 ? 's' : '');
    const montant = millimes => (millimes / 1000).toLocaleString('fr-FR', {
        minimumFractionDigits: millimes % 1000 ? 3 : 0, maximumFractionDigits: 3
    }) + ' DT';
    const calculer = nombre => Math.round(nombre * Number(formulaire.dataset.tarif) * Number(formulaire.dataset.duree) / 3600);

    // Étages
    const plan = formulaire.querySelector('[data-plan-etages]');
    const boutons = plan ? [...plan.querySelectorAll('[data-etage]')] : [];
    let etageActuel = Number(formulaire.elements.niveau.value);
    if (plan) brancherEtages(plan, etage => {
        etageActuel = etage;
        formulaire.elements.niveau.value = etage;
        for (const lien of [location, ...document.querySelectorAll('[data-lien-etage]')]) {
            const url = new URL(lien.href);
            url.searchParams.set('niveau', etage);
            if (lien === location) history.replaceState(null, '', url); else lien.href = url;
        }
    });

    // Total
    const total = formulaire.querySelector('[data-total]');
    const cases = [...formulaire.querySelectorAll('input[name="places[]"]')];
    function afficherTotal(nombre) {
        const texte = montant(calculer(nombre));
        if (total.textContent !== texte) {
            total.textContent = texte;
            if (mouvement) total.animate({transform:['scale(1.12)', 'none']}, {duration:220, easing:'ease-out'});
        }
        formulaire.querySelector('[data-detail-total]').textContent = nombre
            ? pluriel(nombre, 'place') + ' × ' + montant(calculer(1)) : '0 place';
    }

    if (formulaire.id === 'edition-plan-parking') {
        const autres = Number(formulaire.querySelector('[data-autres-places]').dataset.autresPlaces);
        const compter = () => afficherTotal(autres + cases.filter(place => place.checked).length);
        formulaire.addEventListener('change', compter);
        window.addEventListener('pageshow', compter);
    }

    if (formulaire.id === 'selection-parking') {
        const MAXIMUM = 60;
        const liste = formulaire.querySelector('[data-places-choisies]');
        const effacer = formulaire.querySelector('[data-tout-effacer]');
        const envoyer = formulaire.querySelector('.recu-corps button[value="quota"]');
        const barre = formulaire.querySelector('[data-barre-total]');
        const hasard = formulaire.querySelector('[data-hasard]');
        const messageHasard = hasard.querySelector('[data-hasard-message]');
        const cle = 'parkshare-places:' + formulaire.dataset.cle;
        const etageDe = place => Number(place.value.split(':')[0]);
        let envoyerVisible = false;

        function actualiser() {
            const choisies = cases.filter(place => place.checked);
            const nombre = choisies.length;
            const complet = nombre >= MAXIMUM;
            for (const place of cases) place.disabled = complet && !place.checked;
            afficherTotal(nombre);

            liste.replaceChildren(...[...new Set(choisies.map(etageDe))].map(etage => {
                const groupe = document.createElement('div');
                const titre = document.createElement('strong');
                titre.textContent = nomEtage(etage);
                groupe.append(titre, ...choisies.filter(place => etageDe(place) === etage).map(place => {
                    const retirer = document.createElement('button');
                    retirer.type = 'button';
                    retirer.textContent = place.dataset.nom;
                    retirer.setAttribute('aria-label', 'Retirer ' + nomEtage(etage) + ' ' + place.dataset.nom);
                    retirer.addEventListener('click', () => {
                        place.checked = false;
                        actualiser();
                        (liste.querySelector('button') ?? place).focus({preventScroll:true});
                    });
                    return retirer;
                }));
                return groupe;
            }));
            const vide = formulaire.querySelector('[data-aucune-place]');
            vide.hidden = nombre > 0 && !complet;
            vide.textContent = complet ? 'Vous avez atteint le maximum de 60 places.' : 'Cliquez sur les places vertes du plan.';
            effacer.hidden = !nombre;
            envoyer.disabled = !nombre || !calculer(1);

            for (const bouton of boutons) {
                const surEtage = choisies.filter(place => etageDe(place) === Number(bouton.dataset.etage)).length;
                const badge = bouton.querySelector('[data-choisies-etage]');
                badge.hidden = !surEtage;
                badge.textContent = pluriel(surEtage, 'choisie');
            }
            barre.querySelector('[data-barre-prix]').textContent = montant(calculer(nombre));
            barre.querySelector('[data-barre-detail]').textContent = pluriel(nombre, 'place');
            barre.hidden = envoyer.disabled || envoyerVisible;
            try { sessionStorage.setItem(cle, JSON.stringify(choisies.map(place => place.value))); } catch {}
        }

        // Un rechargement de la page ne fait pas perdre les places déjà choisies.
        if (!cases.some(place => place.checked)) {
            try {
                const gardees = new Set(JSON.parse(sessionStorage.getItem(cle) ?? '[]'));
                for (const place of cases) place.checked = gardees.has(place.value);
            } catch {}
        }
        formulaire.addEventListener('submit', evenement => {
            if (!evenement.defaultPrevented) try { sessionStorage.removeItem(cle); } catch {}
        });
        formulaire.addEventListener('change', evenement => { if (evenement.target.name === 'places[]') actualiser(); });
        effacer.addEventListener('click', () => {
            for (const place of cases) place.checked = false;
            actualiser();
            formulaire.querySelector('.plan-scene').focus({preventScroll:true});
        });

        hasard.hidden = false;
        function choisirAuHasard() {
            const nombre = Number(hasard.querySelector('[data-hasard-nombre]').value);
            const ici = hasard.querySelector('[data-hasard-etage]')?.value === 'actuel';
            const possibles = cases.filter(place => !ici || etageDe(place) === etageActuel);
            const limite = Math.min(MAXIMUM, possibles.length);
            if (!Number.isInteger(nombre) || nombre < 1 || nombre > limite) {
                messageHasard.textContent = limite ? 'Choisissez un nombre entre 1 et ' + limite + '.' : 'Aucune place libre ici.';
                return;
            }
            for (let i = possibles.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [possibles[i], possibles[j]] = [possibles[j], possibles[i]];
            }
            const tirage = new Set(possibles.slice(0, nombre));
            for (const place of cases) place.checked = tirage.has(place);
            actualiser();
            messageHasard.textContent = pluriel(nombre, 'place') + (nombre > 1 ? ' choisies.' : ' choisie.');
        }
        hasard.querySelector('[data-hasard-lancer]').addEventListener('click', choisirAuHasard);
        hasard.querySelector('[data-hasard-nombre]').addEventListener('keydown', evenement => {
            if (evenement.key !== 'Enter') return;
            evenement.preventDefault();
            choisirAuHasard();
        });

        new IntersectionObserver(([entree]) => {
            envoyerVisible = entree.isIntersecting;
            barre.hidden = envoyer.disabled || envoyerVisible;
        }).observe(envoyer);
        window.addEventListener('pageshow', actualiser);
        actualiser();
    }

    // Invité : rappeler la place choisie à côté du nom.
    const placeInvite = formulaire.querySelector('[data-place-invite]');
    formulaire.addEventListener('change', evenement => {
        if (placeInvite && evenement.target.name === 'numero') {
            placeInvite.textContent = 'Place choisie : ' + evenement.target.getAttribute('aria-label');
        }
    });
}
