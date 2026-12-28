// Page Participants : ajouter, modifier et supprimer une réservation.
// Ces contrôles aident pendant la saisie. PHP refait les mêmes dans controllers/ReservationsAdmin.php.
const dialogueReservationAdmin = document.querySelector('#dialogue-reservation');
const formulaireReservationAdmin = dialogueReservationAdmin?.querySelector('form');

const MOTIF_NOM = /^[\p{L}\p{M}]+(?:[ '’.\-]+[\p{L}\p{M}]+)*\.?$/u;
const controlesReservation = {
    email: valeur => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(valeur) ? '' : 'Saisissez une adresse e-mail valide.',
    prenom: valeur => controlerNom(valeur, 'prénom'),
    nom: valeur => controlerNom(valeur, 'nom'),
    telephone: valeur => /^\d{8}$/.test(valeur.replace(/[\s.\-]+/g, '').replace(/^(?:\+|00)216/, '')) ? '' : 'Le numéro doit contenir exactement 8 chiffres.',
    quantite: valeur => {
        const maximum = Number(formulaireReservationAdmin.dataset.capacite);
        return /^\d+$/.test(valeur) && Number(valeur) >= 1 && Number(valeur) <= maximum ? '' : 'Choisissez un nombre entre 1 et ' + maximum + '.';
    },
};

function controlerNom(valeur, mot) {
    if (!valeur) return 'Écrivez le ' + mot + '.';
    return valeur.length <= 80 && MOTIF_NOM.test(valeur) ? '' : 'Le ' + mot + ' doit contenir seulement des lettres.';
}

function verifierChampReservation(nom) {
    const champ = formulaireReservationAdmin.elements[nom];
    const erreur = champ.disabled ? '' : controlesReservation[nom](champ.value.trim());
    champ.setAttribute('aria-invalid', String(!!erreur));
    champ.closest('.champ-reservation').classList.toggle('invalide', !!erreur);
    document.getElementById(champ.id + '-erreur').textContent = erreur;
    return !erreur;
}

// Sans valeurs : ajout. Avec une réservation : modification.
function ouvrirReservation(valeurs = {}) {
    const modifier = Boolean(valeurs.reservation_id);
    const champs = formulaireReservationAdmin.elements;
    champs.action.value = modifier ? 'modifier-reservation' : 'ajouter-reservation';
    champs.reservation_id.value = valeurs.reservation_id ?? '';
    for (const nom of Object.keys(controlesReservation)) {
        champs[nom].value = valeurs[nom] ?? (nom === 'quantite' ? 1 : '');
        champs[nom].removeAttribute('aria-invalid');
        champs[nom].closest('.champ-reservation').classList.remove('invalide');
        document.getElementById(champs[nom].id + '-erreur').textContent = '';
    }
    champs.email.disabled = modifier;
    champs.email.closest('.champ-reservation').hidden = modifier;
    dialogueReservationAdmin.querySelector('h2').textContent = modifier ? 'Modifier la réservation' : 'Ajouter une réservation';
    dialogueReservationAdmin.querySelector('[data-envoyer]').textContent = modifier ? 'Enregistrer' : 'Ajouter';
    dialogueReservationAdmin.showModal();
    champs[modifier ? 'prenom' : 'email'].focus();
}

if (dialogueReservationAdmin?.showModal) {
    const boutonAjouter = document.querySelector('#ajouter-reservation');
    if (boutonAjouter) {
        boutonAjouter.hidden = false;
        boutonAjouter.addEventListener('click', () => ouvrirReservation());
    }
    dialogueReservationAdmin.querySelector('[data-fermer]').addEventListener('click', () => dialogueReservationAdmin.close());

    for (const nom of Object.keys(controlesReservation)) {
        const champ = formulaireReservationAdmin.elements[nom];
        champ.addEventListener('change', () => verifierChampReservation(nom));
        champ.addEventListener('input', () => { if (champ.getAttribute('aria-invalid') === 'true') verifierChampReservation(nom); });
    }
    // Un compte connu remplit le nom et le téléphone.
    formulaireReservationAdmin.elements.email.addEventListener('input', evenement => {
        const adresse = evenement.target.value.trim().toLowerCase();
        const compte = [...document.querySelectorAll('#comptes-reservables option')].find(option => option.value.toLowerCase() === adresse);
        if (!compte) return;
        for (const nom of ['prenom', 'nom', 'telephone']) {
            formulaireReservationAdmin.elements[nom].value = compte.dataset[nom];
            verifierChampReservation(nom);
        }
    });
    formulaireReservationAdmin.addEventListener('submit', evenement => {
        const fautifs = Object.keys(controlesReservation).filter(nom => !verifierChampReservation(nom));
        if (fautifs.length) {
            evenement.preventDefault();
            formulaireReservationAdmin.elements[fautifs[0]].focus();
            return;
        }
        dialogueReservationAdmin.querySelector('[data-envoyer]').disabled = true;
    });
    // La liste se met à jour toute seule : les clics sont suivis sur le tableau.
    document.querySelector('.participants-table').addEventListener('click', evenement => {
        const bouton = evenement.target.closest('[data-modifier]');
        if (bouton) ouvrirReservation(JSON.parse(bouton.dataset.modifier));
    });
    // Après une erreur du serveur, la saisie revient dans le formulaire.
    if (dialogueReservationAdmin.dataset.saisie) ouvrirReservation(JSON.parse(dialogueReservationAdmin.dataset.saisie));
}

const dialogueSupprimer = document.querySelector('#dialogue-supprimer');
let suppressionDemandee;
document.querySelector('.participants-table')?.addEventListener('submit', evenement => {
    const formulaire = evenement.target.closest('[data-supprimer]');
    if (!formulaire || !dialogueSupprimer.showModal) return;
    evenement.preventDefault();
    suppressionDemandee = formulaire;
    dialogueSupprimer.querySelector('h2 span').textContent = formulaire.dataset.supprimer;
    dialogueSupprimer.returnValue = '';
    dialogueSupprimer.showModal();
});
dialogueSupprimer?.addEventListener('close', () => { if (dialogueSupprimer.returnValue === 'oui') suppressionDemandee?.submit(); });
