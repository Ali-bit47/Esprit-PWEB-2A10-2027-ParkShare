// Gestion des événements : tri, onglets, sélection, calendrier et fenêtres de confirmation.
(() => {
    const recherche = document.querySelector('#recherche-evenements');
    const resultats = document.querySelector('#resultats-evenements');
    const calendrier = document.querySelector('#gestion-calendrier');
    const lot = document.querySelector('#gestion-lot');
    const boutonsVue = [...document.querySelectorAll('[data-vue]')];
    const choisis = new Set();
    const pluriel = (nombre, mot) => nombre + ' ' + mot + (nombre > 1 ? 's' : '');
    const icone = trace => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="' + trace + '"/></svg>';

    // Tri et cartes du haut : ils règlent le formulaire, recherche.js recharge la liste.
    const relancer = () => recherche.dispatchEvent(new Event('change', {bubbles:true}));
    document.addEventListener('click', evenement => {
        if (evenement.ctrlKey || evenement.metaKey) return;
        const tri = evenement.target.closest('[data-tri]');
        if (tri) {
            evenement.preventDefault();
            recherche.elements.tri.value = tri.dataset.tri;
            recherche.elements.sens.value = tri.dataset.sens;
            return relancer();
        }
        const carte = evenement.target.closest('[data-onglet]');
        if (!carte) return;
        evenement.preventDefault();
        recherche.querySelector('[name=statut][value="' + carte.dataset.onglet + '"]').checked = true;
        relancer();
        recherche.scrollIntoView({behavior:matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block:'nearest'});
    });

    // Sélection de plusieurs lignes
    const cases = () => [...resultats.querySelectorAll('[data-choix]')];
    function afficherSelection() {
        const visibles = cases();
        const presentes = new Set(visibles.map(c => c.value));
        for (const id of choisis) if (!presentes.has(id)) choisis.delete(id);
        for (const c of visibles) {
            c.hidden = false;
            c.checked = choisis.has(c.value);
            c.closest('tr').classList.toggle('est-choisie', c.checked);
        }
        const tout = resultats.querySelector('[data-tout]');
        if (tout) {
            tout.hidden = false;
            tout.checked = choisis.size > 0 && choisis.size === visibles.length;
            tout.indeterminate = choisis.size > 0 && choisis.size < visibles.length;
        }
        lot.hidden = !choisis.size;
        if (!choisis.size) return;
        lot.querySelector('p').textContent = pluriel(choisis.size, 'sélectionné');
        const aValider = visibles.filter(c => c.checked && c.closest('tr').dataset.etat === 'a_valider').length;
        const confirmer = lot.querySelector('[data-lot=confirmer-lot]');
        confirmer.hidden = !aValider;
        confirmer.textContent = 'Confirmer' + (aValider ? ' (' + aValider + ')' : '');
    }
    resultats.addEventListener('change', evenement => {
        if (evenement.target.matches('[data-tout]')) {
            choisis.clear();
            if (evenement.target.checked) for (const c of cases()) choisis.add(c.value);
        } else if (evenement.target.matches('[data-choix]')) {
            choisis[evenement.target.checked ? 'add' : 'delete'](evenement.target.value);
        } else return;
        afficherSelection();
    });
    const envoyerLot = (action, ids) => {
        lot.querySelectorAll('[name="ids[]"]').forEach(champ => champ.remove());
        for (const id of ids) lot.append(Object.assign(document.createElement('input'), {type:'hidden', name:'ids[]', value:id}));
        lot.elements.action.value = action;
        lot.submit();
    };
    lot.addEventListener('click', evenement => {
        const action = evenement.target.closest('[data-lot]')?.dataset.lot;
        if (action === 'annuler') {
            choisis.clear();
            afficherSelection();
        } else if (action === 'exporter') {
            open('?page=export-evenements&selection=' + [...choisis].join(','), '_blank');
        } else if (action === 'confirmer-lot') {
            envoyerLot(action, cases().filter(c => c.checked && c.closest('tr').dataset.etat === 'a_valider').map(c => c.value));
        } else if (action === 'supprimer-lot') {
            const lignes = cases().filter(c => c.checked).map(c => c.closest('tr'));
            demanderSuppression(lignes, () => envoyerLot(action, lignes.map(l => l.dataset.id)));
        }
    });

    // Supprimer et refuser, sans quitter la liste
    const fenetre = document.querySelector('#gestion-supprimer');
    const refus = document.querySelector('#gestion-refus');
    let suite = null;
    function demanderSuppression(lignes, action) {
        suite = action;
        const places = lignes.reduce((total, ligne) => total + Number(ligne.dataset.reservees), 0);
        fenetre.querySelector('h2').textContent = 'Supprimer ' + (lignes.length === 1 ? '« ' + lignes[0].dataset.titre + ' »' : pluriel(lignes.length, 'événement')) + ' ?';
        fenetre.querySelector('p').textContent = (places ? pluriel(places, 'place') + ' ' + (places > 1 ? 'réservées seront annulées' : 'réservée sera annulée') + '. ' : '') + 'La suppression est définitive.';
        fenetre.showModal();
    }
    document.addEventListener('click', evenement => {
        const supprimer = evenement.target.closest('.action-supprimer');
        const refuser = evenement.target.closest('.gestion-refuser');
        if (!supprimer && !refuser) return;
        evenement.preventDefault();
        const ligne = resultats.querySelector('tr[data-id="' + evenement.target.closest('[data-id]').dataset.id + '"]');
        if (supprimer) {
            fenetre.querySelector('[name=id]').value = ligne.dataset.id;
            return demanderSuppression([ligne], null);
        }
        refus.querySelector('h2').textContent = 'Refuser « ' + ligne.dataset.titre + ' »';
        refus.querySelector('[name=id]').value = ligne.dataset.id;
        refus.querySelector('textarea').value = '';
        verifierMotif(true);
        refus.showModal();
    });
    fenetre.querySelector('form').addEventListener('submit', evenement => {
        if (!suite) return;
        evenement.preventDefault();
        suite();
    });
    // Le motif est obligatoire. PHP le vérifie aussi dans refuserEvenement().
    function verifierMotif(vide = false) {
        const champ = refus.querySelector('textarea');
        const manque = !vide && !champ.value.trim();
        champ.closest('label').classList.toggle('invalide', manque);
        refus.querySelector('.champ-erreur').textContent = manque ? 'Écrivez le motif du refus.' : '';
        if (manque) champ.focus();
        return !manque;
    }
    refus.querySelector('form').addEventListener('submit', evenement => { if (!verifierMotif()) evenement.preventDefault(); });
    refus.querySelector('textarea').addEventListener('input', () => { if (refus.querySelector('.invalide')) verifierMotif(); });
    refus.addEventListener('click', evenement => {
        const motif = evenement.target.closest('[data-motif]')?.dataset.motif;
        if (!motif) return;
        const champ = refus.querySelector('textarea');
        if (!champ.value.includes(motif)) champ.value = (champ.value.trim() ? champ.value.trim() + '\n' : '') + motif + '.';
        verifierMotif();
        champ.focus();
    });
    for (const dialogue of [fenetre, refus]) dialogue.addEventListener('click', evenement => {
        if (evenement.target === dialogue || evenement.target.closest('[data-fermer]')) dialogue.close();
    });

    // Calendrier : les mêmes lignes, rangées par jour
    const deux = nombre => String(nombre).padStart(2, '0');
    const cleJour = date => date.getFullYear() + '-' + deux(date.getMonth() + 1) + '-' + deux(date.getDate());
    const aujourdhui = cleJour(new Date());
    let mois = null;
    let jourOuvert = null;
    function dessinerCalendrier() {
        if (calendrier.hidden) return;
        const jours = {};
        for (const ligne of resultats.querySelectorAll('tr[data-jour]')) (jours[ligne.dataset.jour] ??= []).push(ligne);
        for (const liste of Object.values(jours)) liste.sort((a, b) => a.dataset.heure.localeCompare(b.dataset.heure));
        const dates = Object.keys(jours).sort();
        mois ??= new Date((dates.find(d => d >= aujourdhui) ?? dates.at(-1) ?? aujourdhui).slice(0, 7) + '-01T00:00');
        const titre = mois.toLocaleDateString('fr-FR', {month:'long', year:'numeric'});
        const depart = new Date(mois);
        depart.setDate(1 - (mois.getDay() + 6) % 7);
        const semaines = Math.ceil(((mois.getDay() + 6) % 7 + new Date(mois.getFullYear(), mois.getMonth() + 1, 0).getDate()) / 7);
        const entete = document.createElement('div');
        entete.className = 'calendrier-entete';
        entete.innerHTML = '<h2></h2><div><button type="button" data-mois="-1" aria-label="Mois précédent">' + icone('m15 5-7 7 7 7') + '</button><button type="button" data-mois="0">Aujourd’hui</button><button type="button" data-mois="1" aria-label="Mois suivant">' + icone('m9 5 7 7-7 7') + '</button></div>';
        entete.querySelector('h2').textContent = titre[0].toUpperCase() + titre.slice(1);
        const grille = document.createElement('div');
        grille.className = 'calendrier-grille';
        for (const nom of ['Lun.', 'Mar.', 'Mer.', 'Jeu.', 'Ven.', 'Sam.', 'Dim.']) grille.append(Object.assign(document.createElement('b'), {textContent:nom}));
        for (let i = 0; i < semaines * 7; i++) {
            const date = new Date(depart);
            date.setDate(depart.getDate() + i);
            const cle = cleJour(date);
            const evenements = jours[cle] ?? [];
            const cellule = document.createElement('button');
            cellule.type = 'button';
            cellule.dataset.jourCalendrier = cle;
            cellule.className = 'calendrier-jour' + (date.getMonth() !== mois.getMonth() ? ' hors-mois' : '') + (cle === aujourdhui ? ' est-aujourdhui' : '') + (cle === jourOuvert ? ' est-ouvert' : '');
            cellule.setAttribute('aria-pressed', String(cle === jourOuvert));
            cellule.setAttribute('aria-label', date.toLocaleDateString('fr-FR', {weekday:'long', day:'numeric', month:'long'}) + (evenements.length ? ', ' + pluriel(evenements.length, 'événement') : ''));
            cellule.append(Object.assign(document.createElement('time'), {textContent:date.getDate(), dateTime:cle}));
            for (const ligne of evenements.slice(0, 3)) {
                const puce = document.createElement('span');
                puce.className = 'calendrier-puce ' + ligne.dataset.etat;
                puce.textContent = ligne.dataset.heure + ' ' + ligne.dataset.titre;
                puce.title = ligne.dataset.titre;
                cellule.append(puce);
            }
            if (evenements.length > 3) cellule.append(Object.assign(document.createElement('small'), {textContent:'+ ' + (evenements.length - 3)}));
            grille.append(cellule);
        }
        const detail = document.createElement('div');
        detail.className = 'calendrier-detail';
        if (jourOuvert) {
            const date = new Date(jourOuvert + 'T00:00');
            const nom = date.toLocaleDateString('fr-FR', {weekday:'long', day:'numeric', month:'long'});
            const haut = document.createElement('div');
            haut.append(Object.assign(document.createElement('h3'), {textContent:nom[0].toUpperCase() + nom.slice(1)}));
            if (jourOuvert >= aujourdhui) haut.append(Object.assign(document.createElement('a'), {className:'bouton secondaire', href:'?page=form&date=' + jourOuvert, textContent:'+ Créer à cette date'}));
            detail.append(haut);
            for (const ligne of jours[jourOuvert] ?? []) {
                const fiche = document.createElement('article');
                fiche.dataset.id = ligne.dataset.id;
                const [, nomEvenement, , statut, places, actions] = ligne.cells;
                for (const cellule of [nomEvenement, statut, places, actions]) {
                    const bloc = document.createElement('div');
                    bloc.className = cellule.className;
                    bloc.append(...[...cellule.childNodes].map(noeud => noeud.cloneNode(true)));
                    fiche.append(bloc);
                }
                fiche.querySelector('.cellule-event span').prepend(ligne.dataset.heure + ' · ');
                detail.append(fiche);
            }
        }
        calendrier.replaceChildren(entete, grille, detail);
    }
    calendrier.addEventListener('click', evenement => {
        const pas = evenement.target.closest('[data-mois]')?.dataset.mois;
        const jour = evenement.target.closest('[data-jour-calendrier]')?.dataset.jourCalendrier;
        if (pas !== undefined) {
            mois = pas === '0' ? new Date(aujourdhui.slice(0, 7) + '-01T00:00') : new Date(mois.getFullYear(), mois.getMonth() + Number(pas), 1);
            jourOuvert = null;
            dessinerCalendrier();
            calendrier.querySelector('[data-mois="' + pas + '"]').focus();
        } else if (jour) {
            jourOuvert = jour === jourOuvert ? null : jour;
            dessinerCalendrier();
            calendrier.querySelector('[data-jour-calendrier="' + jour + '"]').focus({preventScroll:true});
            if (jourOuvert) calendrier.querySelector('.calendrier-detail').scrollIntoView({block:'nearest'});
        }
    });

    function choisirVue(vue) {
        const enCalendrier = vue === 'calendrier';
        calendrier.hidden = !enCalendrier;
        resultats.hidden = enCalendrier;
        for (const bouton of boutonsVue) bouton.setAttribute('aria-pressed', String(bouton.dataset.vue === vue));
        try { sessionStorage.setItem('parkshare-gestion-vue', vue); } catch { /* Sans stockage, la liste reste la vue de départ. */ }
        if (enCalendrier) choisis.clear();
        afficherSelection();
        dessinerCalendrier();
    }
    boutonsVue[0].parentElement.hidden = false;
    for (const bouton of boutonsVue) bouton.addEventListener('click', () => choisirVue(bouton.dataset.vue));

    // La recherche remplace la liste : la sélection, le calendrier et l’export suivent.
    const exporter = document.querySelector('#exporter-evenements');
    new MutationObserver(() => {
        const filtres = new URLSearchParams(new FormData(recherche));
        for (const [nom, valeur] of [...filtres]) if (!valeur) filtres.delete(nom);
        filtres.set('page', 'export-evenements');
        exporter.href = '?' + filtres;
        mois = null;
        jourOuvert = null;
        afficherSelection();
        dessinerCalendrier();
    }).observe(resultats, {childList:true});

    const message = document.querySelector('main > .message.confirmee');
    if (message) setTimeout(() => message.classList.add('s-efface'), 6000);
    message?.addEventListener('transitionend', () => message.remove());

    let vue = 'liste';
    try { vue = sessionStorage.getItem('parkshare-gestion-vue') ?? 'liste'; } catch { /* idem */ }
    choisirVue(vue === 'calendrier' ? vue : 'liste');
})();
