function verifierChamps(formulaire, champs) {
    for (const [nom, libelle, maximum] of champs) {
        const champ = formulaire.elements[nom];
        const texte = champ.value.trim();
        if (!texte) return [champ, libelle + ' est obligatoire.'];
        if (maximum && [...texte].length > maximum) {
            return [champ, libelle + ' doit contenir au maximum ' + maximum + ' caractères.'];
        }
    }
    return null;
}

function verifierEvenement(formulaire) {
    const champs = formulaire.elements;
    const erreur = verifierChamps(formulaire, [
        ['titre', 'Le titre', 150], ['lieu', 'Le lieu', 150],
        ['date', 'La date de début'], ['heure', 'L’heure de début']
    ]);
    if (erreur) return erreur;

    const parkingObligatoire = formulaire.dataset.parkingObligatoire === '1';
    if (parkingObligatoire && champs.parking_propose && !champs.parking_propose.value) {
        return [champs.parking_propose, 'Choisissez un parking dans la liste.'];
    }
    if (parkingObligatoire || champs.parking_propose?.value || champs.date_fin.value || champs.heure_fin.value) {
        const erreurFin = verifierChamps(formulaire, [['date_fin', 'La date de fin'], ['heure_fin', 'L’heure de fin']]);
        if (erreurFin) return erreurFin;
        const debut = champs.date.value + 'T' + champs.heure.value;
        const fin = champs.date_fin.value + 'T' + champs.heure_fin.value;
        if (fin <= debut) return [champs.heure_fin, 'La fin doit être après le début.'];
    }

    const image = champs.image_fichier.files[0];
    if (image) {
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(image.type) || image.size > 5 * 1024 * 1024) {
            return [champs.image_fichier, 'Choisissez une image JPG, PNG ou WebP de 5 Mo maximum.'];
        }
    } else {
        const url = champs.image_url.value.trim();
        if (url && (url.length > 2048 || !URL.canParse(url) || !/^https?:\/\//i.test(url))) {
            return [champs.image_url, 'Saisissez un lien d’image valide commençant par http:// ou https://.'];
        }
    }
    return null;
}

function verifierReservation(formulaire) {
    const champs = formulaire.elements;
    const erreur = verifierChamps(formulaire, [
        ['prenom', 'Le prénom', 80], ['nom', 'Le nom', 80], ['telephone', 'Le numéro de téléphone', 24]
    ]);
    if (erreur) return erreur;
    const numero = champs.telephone.value.replace(/[\s.\-]+/g, '');
    if (!/^(?:\+216|00216)?[0-9]{8}$/.test(numero)) {
        return [champs.telephone, 'Saisissez un numéro tunisien de 8 chiffres.'];
    }
    const limite = Number(formulaire.dataset.placesMax);
    const quantite = Number(champs.quantite.value);
    if (!/^[0-9]+$/.test(champs.quantite.value) || quantite < 1 || quantite > limite) {
        return [champs.quantite, 'Saisissez un nombre entier de places entre 1 et ' + limite + '.'];
    }
    return null;
}

function verifierParking(formulaire, bouton) {
    if (bouton?.value === 'quota' && !formulaire.querySelector('input[name="places[]"]:checked')) {
        return [formulaire.querySelector('input[name="places[]"]'), 'Sélectionnez au moins une place sur le plan.'];
    }
    if (bouton?.value === 'reserver' || formulaire.elements.invite) {
        if (!formulaire.querySelector('input[name="numero"]:checked')) {
            return [formulaire.querySelector('input[name="numero"]'), 'Choisissez une place sur le plan.'];
        }
        return verifierChamps(formulaire, [['invite', 'Votre nom', 100]]);
    }
    return null;
}

const controles = {evenement:verifierEvenement, reservation:verifierReservation, parking:verifierParking};
for (const formulaire of document.querySelectorAll('form[data-controle]')) {
    const message = document.createElement('p');
    message.className = 'message annulee';
    message.setAttribute('role', 'alert');
    message.hidden = true;
    formulaire.prepend(message);
    formulaire.addEventListener('submit', evenement => {
        const erreur = controles[formulaire.dataset.controle](formulaire, evenement.submitter);
        message.hidden = !erreur;
        if (!erreur) return;
        evenement.preventDefault();
        const [champ, texte] = erreur;
        message.textContent = texte;
        champ?.focus();
        message.scrollIntoView({block:'nearest'});
    });
}
