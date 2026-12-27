// Coordonnées : chaque champ est vérifié ici et son message s’affiche dessous. Le serveur refait les mêmes contrôles.
(() => {
    const NOM = /^[\p{L}\p{M}]+(?:[ '’.\-]+[\p{L}\p{M}]+)*\.?$/u;
    const EMAIL = /^[a-z0-9!#$%&'*+/=?^_`{|}~-]+(?:\.[a-z0-9!#$%&'*+/=?^_`{|}~-]+)*@(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}$/i;
    const DOMAINES = ['gmail.com', 'yahoo.fr', 'yahoo.com', 'hotmail.com', 'hotmail.fr', 'outlook.com', 'outlook.fr', 'live.fr', 'live.com', 'icloud.com', 'topnet.tn', 'planet.tn', 'mail.com', 'ymail.com', 'gmx.com', 'aol.com'];
    const mouvementReduit = matchMedia('(prefers-reduced-motion: reduce)');
    const pluriel = (n, mot) => n + ' ' + mot + (n > 1 ? 's' : '');

    // Garde les chiffres du numéro, même collé avec +216 ou 00216, ou écrit en chiffres arabes.
    function chiffres(valeur) {
        const texte = valeur.replace(/[٠-٩]/g, c => c.charCodeAt(0) - 0x660).replace(/[^\d+]/g, '').replace(/^(?:\+|00)216/, '').replace(/\D/g, '');
        return texte.length === 11 && texte.startsWith('216') ? texte.slice(3) : texte;
    }
    const grouper = numero => [numero.slice(0, 2), numero.slice(2, 5), numero.slice(5)].filter(Boolean).join(' ');

    function verifierNom(valeur, mot) {
        if (!valeur) return 'Écrivez votre ' + mot + '.';
        if ([...valeur].length > 80) return 'Votre ' + mot + ' doit tenir en 80 caractères.';
        return NOM.test(valeur) ? '' : 'Utilisez seulement des lettres, un tiret ou une apostrophe.';
    }
    const regles = {
        prenom: champ => verifierNom(champ.value.trim(), 'prénom'),
        nom: champ => verifierNom(champ.value.trim(), 'nom'),
        telephone(champ) {
            const n = chiffres(champ.value).length;
            if (!n) return 'Écrivez votre numéro à 8 chiffres.';
            if (n < 8) return 'Il manque ' + pluriel(8 - n, 'chiffre') + ' : il en faut exactement 8.';
            return n > 8 ? 'Il y a ' + pluriel(n - 8, 'chiffre') + ' de trop : il en faut exactement 8.' : '';
        },
        email(champ) {
            const valeur = champ.value.trim();
            if (!valeur) return '';
            if (!valeur.includes('@')) return 'Il manque le « @ ». Exemple : vous@exemple.com.';
            return EMAIL.test(valeur) && valeur.length <= 254 ? '' : 'Cette adresse est incomplète. Exemple : vous@exemple.com.';
        },
        quantite(champ) {
            const limite = Number(champ.form.dataset.placesMax);
            const n = Number(champ.value);
            return /^\d+$/.test(champ.value) && n >= 1 && n <= limite ? '' : limite === 1 ? 'Une seule place est possible.' : 'Choisissez un nombre de places entre 1 et ' + limite + '.';
        }
    };

    function distance(a, b) {
        let ligne = Array.from({length:b.length + 1}, (_, i) => i);
        for (let i = 1; i <= a.length; i++) {
            const suivante = [i];
            for (let j = 1; j <= b.length; j++) suivante[j] = Math.min(ligne[j] + 1, suivante[j - 1] + 1, ligne[j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1));
            ligne = suivante;
        }
        return ligne[b.length];
    }
    function domaineProche(email) {
        const [nom, domaine] = email.trim().toLowerCase().split('@');
        if (!nom || !domaine || DOMAINES.includes(domaine)) return '';
        const proche = DOMAINES.slice(0, 10).map(d => [distance(domaine, d), d]).sort((a, b) => a[0] - b[0])[0];
        return proche[0] <= 2 ? email.trim().split('@')[0] + '@' + proche[1] : '';
    }

    // Branche les messages d’un formulaire. Renvoie une fonction qui vérifie tout et place le curseur sur la première erreur.
    function brancherChamps(formulaire) {
        const champs = Object.keys(regles).map(nom => formulaire.elements[nom]).filter(champ => champ?.closest?.('[data-champ]'));
        const bloc = champ => champ.closest('[data-champ]');

        function montrer(champ, erreur) {
            const zone = bloc(champ);
            const message = zone.querySelector('.champ-erreur');
            if (erreur && message.textContent !== erreur) message.textContent = erreur;
            if (!erreur) message.textContent = '';
            zone.classList.toggle('invalide', !!erreur);
            zone.classList.toggle('valide', !erreur && champ.value.trim() !== '');
            if (erreur) champ.setAttribute('aria-invalid', 'true');
            else champ.removeAttribute('aria-invalid');
            return !erreur;
        }
        const compter = () => {
            const n = formulaire.querySelectorAll('.invalide').length;
            const statut = formulaire.querySelector('[data-statut-contact]');
            if (statut) statut.textContent = n ? pluriel(n, 'champ') + ' à corriger' : '';
        };
        const verifier = champ => {
            const correct = montrer(champ, regles[champ.name](champ));
            compter();
            return correct;
        };

        function proposerDomaine(champ) {
            const bouton = bloc(champ).querySelector('[data-correction]');
            if (!bouton) return;
            const correction = regles.email(champ) ? '' : domaineProche(champ.value);
            bouton.hidden = !correction;
            bouton.dataset.correction = correction;
            bouton.textContent = correction ? 'Vouliez-vous dire ' + correction + ' ?' : '';
        }
        function formaterTelephone(champ) {
            const avant = champ.value.slice(0, champ.selectionStart ?? champ.value.length).replace(/\D/g, '').length;
            const total = champ.value.replace(/\D/g, '').length;
            const numero = chiffres(champ.value);
            const texte = grouper(numero);
            if (texte !== champ.value) {
                champ.value = texte;
                // Le curseur reste après le même chiffre.
                let reste = Math.max(0, avant - (total - numero.length)), position = 0;
                while (reste > 0 && position < texte.length) if (/\d/.test(texte[position++])) reste--;
                if (document.activeElement === champ) champ.setSelectionRange(position, position);
            }
            const compteur = bloc(champ).querySelector('[data-compteur]');
            if (compteur) compteur.textContent = numero.length + ' / 8';
            return numero.length;
        }

        for (const champ of champs) {
            champ.addEventListener('input', () => {
                const zone = bloc(champ);
                const complet = champ.name === 'telephone' && formaterTelephone(champ) >= 8;
                if (champ.name === 'email') proposerDomaine(champ);
                if (complet || zone.classList.contains('invalide')) verifier(champ);
                else zone.classList.remove('valide');
            });
            champ.addEventListener('blur', evenement => {
                // Un clic sur un bouton du formulaire vérifie déjà tout.
                if (evenement.relatedTarget?.matches?.('button') && formulaire.contains(evenement.relatedTarget)) return;
                if (champ.name !== 'telephone' && champ.type !== 'number') champ.value = champ.value.trim().replace(/\s+/g, ' ');
                if (champ.value) verifier(champ);
            });
            if (champ.name === 'telephone') formaterTelephone(champ);
        }
        // « Annuler » remet les valeurs enregistrées et retire les messages.
        formulaire.addEventListener('reset', () => setTimeout(() => {
            for (const champ of champs) {
                if (champ.name === 'telephone') formaterTelephone(champ);
                montrer(champ, '');
                bloc(champ).classList.remove('valide');
            }
        }));
        formulaire.querySelector('[data-correction]')?.addEventListener('click', evenement => {
            formulaire.elements.email.value = evenement.currentTarget.dataset.correction;
            formulaire.elements.email.dispatchEvent(new Event('input', {bubbles:true}));
            formulaire.elements.email.focus();
            verifier(formulaire.elements.email);
        });

        return () => {
            const fautifs = champs.filter(champ => !verifier(champ));
            if (!fautifs.length) return true;
            fautifs[0].focus();
            if (!mouvementReduit.matches) fautifs.forEach(champ => bloc(champ).querySelector('.champ-saisie').animate(
                {transform:['translateX(0)', 'translateX(-5px)', 'translateX(4px)', 'translateX(-2px)', 'translateX(0)']}, {duration:280, easing:'ease-out'}));
            return false;
        };
    }

    // « Modifier mes coordonnées », dans Mes réservations.
    for (const formulaire of document.querySelectorAll('form[data-coordonnees]')) {
        const toutVerifier = brancherChamps(formulaire);
        formulaire.addEventListener('submit', evenement => { if (!toutVerifier()) evenement.preventDefault(); });
    }

    const formulaire = document.querySelector('form#reservation');
    if (!formulaire) return;
    const trouver = selecteur => formulaire.querySelector(selecteur);
    const toutVerifier = brancherChamps(formulaire);
    const avecPlan = formulaire.hasAttribute('data-reservation-etapes');
    const ordre = avecPlan ? ['plan', 'coordonnees', 'verification'] : ['coordonnees', 'verification'];
    const plan = trouver('[data-etape-plan]');
    const contact = trouver('[data-contact]');
    const coordonnees = trouver('[data-etape-coordonnees]');
    const verification = trouver('[data-etape-verification]');
    const billet = trouver('.billet-apercu');
    const etapes = trouver('[data-etapes]');
    const suivant = trouver('[data-etape-suivante]');
    const verifierBouton = trouver('[data-etape-verifier]');
    const retour = trouver('[data-etape-retour]');
    const confirmer = trouver('[data-etape-confirmer]');
    const attente = trouver('.reservation-attente');
    const reprendre = trouver('[data-reprendre]');
    const texteConfirmer = confirmer.textContent;
    let etape = ordre[0];
    let listeAttente = !avecPlan;
    let envoye = false;

    const remplir = (nom, texte, vide) => formulaire.querySelectorAll('[data-apercu="' + nom + '"]').forEach(element => {
        element.textContent = texte || vide;
        element.classList.toggle('vide', !texte);
    });
    function mettreAJourBillet() {
        const champs = formulaire.elements;
        const numero = chiffres(champs.telephone.value);
        const places = avecPlan && !listeAttente ? [...formulaire.querySelectorAll('[name="places_plan[]"]:checked')].map(place => place.dataset.placeLibelle) : [];
        remplir('nom', [champs.prenom.value.trim(), champs.nom.value.trim()].filter(Boolean).join(' '), 'Votre nom');
        remplir('telephone', numero && '+216 ' + grouper(numero), '+216 ·· ··· ···');
        remplir('email', champs.email.value.trim(), etape === 'verification' ? 'Non renseigné : pas de confirmation par e-mail' : 'Facultatif');
        remplir('places', places.join(', ') || pluriel(Number(champs.quantite.value) || 1, 'place') + ' en attente');
        billet.classList.toggle('plusieurs-places', places.length > 2);
        billet.classList.toggle('en-attente', listeAttente);
    }

    function entrer(elements, sens) {
        if (mouvementReduit.matches) return;
        elements.filter(element => element && element.getClientRects().length).forEach((element, rang) => element.animate(
            {opacity:[0, 1], transform:['translateX(' + 34 * sens + 'px)', 'none']},
            {duration:380, delay:Math.min(rang, 6) * 45, easing:'cubic-bezier(.2,.8,.25,1)', fill:'backwards'}
        ));
    }

    function aller(nouvelle, {focus = true, champ = ''} = {}) {
        const rang = ordre.indexOf(nouvelle);
        const sens = rang < ordre.indexOf(etape) ? -1 : 1;
        const ancienBillet = billet.getClientRects().length ? billet.getBoundingClientRect() : null;
        const revoir = nouvelle === 'verification';
        etape = nouvelle;
        if (nouvelle === 'plan') listeAttente = false;

        plan.hidden = avecPlan ? nouvelle !== 'plan' : revoir;
        contact.hidden = nouvelle === 'plan';
        coordonnees.hidden = revoir;
        verification.hidden = false;
        contact.classList.toggle('a-verifier', revoir);
        trouver('[data-verification-titre]').hidden = !revoir;
        formulaire.querySelectorAll('[data-modifier]').forEach(bouton => { bouton.hidden = !revoir; });
        trouver('.reservation-recap').classList.toggle('sans-plan', nouvelle !== 'plan');
        if (suivant) suivant.hidden = nouvelle !== 'plan';
        verifierBouton.hidden = nouvelle !== 'coordonnees';
        confirmer.hidden = !revoir;
        confirmer.textContent = listeAttente ? 'Rejoindre la liste d’attente' : texteConfirmer;
        if (avecPlan) {
            confirmer.name = listeAttente ? 'liste_attente' : '';
            confirmer.value = listeAttente ? '1' : '';
            attente.hidden = nouvelle !== 'plan';
        }
        retour.hidden = rang === 0;
        retour.textContent = revoir ? '← Modifier mes coordonnées' : '← Modifier mes places';
        trouver('[data-statut-contact]').textContent = '';
        [...etapes.children].forEach((element, index) => {
            element.classList.toggle('faite', index < rang);
            element.toggleAttribute('aria-current', false);
            if (index === rang) element.setAttribute('aria-current', 'step');
            element.querySelector('button').disabled = index >= rang;
        });
        if (nouvelle === 'plan') trouver('.choix-plan').dispatchEvent(new Event('change'));
        mettreAJourBillet();
        if (!focus) return;

        const cible = champ ? formulaire.elements[champ] : (revoir ? verification : nouvelle === 'plan' ? plan : coordonnees).querySelector('h2');
        cible.focus({preventScroll:true});
        const haut = etapes.getBoundingClientRect().top;
        if (haut < 0 || haut > innerHeight * .6) etapes.scrollIntoView({block:'start', behavior:mouvementReduit.matches ? 'auto' : 'smooth'});
        if (nouvelle === 'plan') return entrer([plan], sens);
        if (!revoir) entrer([...coordonnees.querySelectorAll('h2, .contact-intro, [data-reprendre], [data-champ]')], sens);
        else entrer([trouver('[data-verification-titre]')], sens);
        if (mouvementReduit.matches || !billet.getClientRects().length) return;
        // Le billet glisse de sa place d’aperçu à sa place de vérification.
        const place = billet.getBoundingClientRect();
        billet.animate({
            opacity:[ancienBillet ? .4 : 0, 1],
            transform:[ancienBillet ? 'translate(' + (ancienBillet.left - place.left) + 'px,' + (ancienBillet.top - place.top) + 'px)' : 'translateY(26px)', 'none']
        }, {duration:460, easing:'cubic-bezier(.3,.05,.12,1)'});
    }

    function planComplet(attendre) {
        const message = trouver('#message-plan');
        const champ = formulaire.elements.quantite;
        if (attendre && Number(champ.value) === 0) champ.value = '1';
        const quantite = Number(champ.value);
        const correct = attendre ? quantite <= Number(formulaire.dataset.capacite)
            : quantite > 0 && formulaire.querySelectorAll('[name="places_plan[]"]:checked').length === quantite;
        message.textContent = correct ? '' : 'Choisissez au moins une place sur le plan.';
        if (!correct) message.scrollIntoView({block:'nearest'});
        return correct;
    }
    function avancer(attendre = false) {
        if (etape === 'plan') {
            if (!planComplet(attendre)) return;
            listeAttente = attendre;
            aller('coordonnees');
        } else if (etape === 'coordonnees' && toutVerifier()) aller('verification');
    }

    suivant?.addEventListener('click', () => avancer());
    verifierBouton.addEventListener('click', () => avancer());
    retour.addEventListener('click', () => aller(ordre[ordre.indexOf(etape) - 1]));
    formulaire.addEventListener('reservation:plan', () => { if (avecPlan && etape !== 'plan') aller('plan'); });
    etapes.addEventListener('click', evenement => {
        const bouton = evenement.target.closest('button');
        if (bouton) aller(bouton.dataset.aller);
    });
    verification.addEventListener('click', evenement => {
        const champ = evenement.target.closest('[data-modifier]')?.dataset.modifier;
        if (!champ) return;
        if (champ === 'places' && avecPlan) aller('plan');
        else aller('coordonnees', {champ:champ === 'places' ? 'quantite' : champ});
    });
    formulaire.addEventListener('input', mettreAJourBillet);
    reprendre?.addEventListener('click', () => {
        for (const nom of ['prenom', 'nom', 'telephone', 'email']) {
            const champ = formulaire.elements[nom];
            champ.value = reprendre.dataset[nom] ?? '';
            champ.dispatchEvent(new Event('input', {bubbles:true}));
        }
        reprendre.hidden = true;
        toutVerifier();
        if (!formulaire.querySelector('.invalide')) verifierBouton.focus();
    });
    formulaire.addEventListener('submit', evenement => {
        if (envoye) return evenement.preventDefault();
        if (etape !== 'verification') {
            evenement.preventDefault();
            return avancer(evenement.submitter === attente);
        }
        // Dernier contrôle, au cas où le navigateur aurait changé un champ.
        if (!toutVerifier()) {
            evenement.preventDefault();
            aller('coordonnees', {focus:false});
            return toutVerifier();
        }
        envoye = true;
        confirmer.setAttribute('aria-disabled', 'true');
        confirmer.classList.add('en-cours');
        confirmer.textContent = 'Confirmation en cours…';
    });
    addEventListener('pageshow', evenement => {
        if (!evenement.persisted) return;
        envoye = false;
        confirmer.removeAttribute('aria-disabled');
        confirmer.classList.remove('en-cours');
        aller(etape, {focus:false});
    });

    etapes.hidden = false;
    aller(ordre[0], {focus:false});
})();
