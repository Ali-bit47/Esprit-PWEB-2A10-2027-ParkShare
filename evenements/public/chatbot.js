// Assistant ParkShare : conversation, ouverture des pages et tutoriels qui montrent où cliquer.
(() => {
    const racine = document.querySelector('#ps-chatbot');
    if (!racine) return;
    const {jeton, module: dossierModule, site: dossierSite, ici, compte, personne} = racine.dataset;
    const ouvrir = racine.querySelector('#ps-chat-ouvrir');
    const panneau = racine.querySelector('#ps-chat');
    const journal = panneau.querySelector('.ps-chat-journal');
    const idees = panneau.querySelector('.ps-chat-idees');
    const form = panneau.querySelector('form');
    const texte = form.querySelector('textarea');
    const envoi = form.querySelector('[type=submit]');
    const son = panneau.querySelector('[data-chat-son]');
    const calme = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const petitEcran = () => innerWidth < 640;
    const mots = {
        fr: {
            bonjour: 'Bonjour ! Dites-moi ce que vous voulez faire. Par exemple : « Réserve deux places côte à côte pour un concert ». Je cherche les places, vous confirmez.',
            confirmer: 'Confirmer', annulerReservation: 'Annuler la réservation', garderReservation: 'Garder', attente: 'Confirmer', nomDe: 'Au nom de', modifier: 'Modifier',
            champs: {prenom: 'Prénom', nom: 'Nom', telephone: 'Téléphone (8 chiffres)'}, restantes: n => n ? n + (n > 1 ? ' places restantes' : ' place restante') : 'Complet', envoi: 'Un instant…',
            ouvrir: 'Ouvrir', deja: 'Vous êtes déjà sur cette page.', panne: 'Je n’arrive pas à répondre pour le moment. Vérifiez votre connexion et réessayez.',
            suivant: 'Suivant', fait: 'C’est fait', precedent: 'Précédent', terminer: 'Terminer', quitter: 'Quitter le tutoriel', reprendre: 'Reprendre',
            cliquez: 'À vous de cliquer sur l’élément éclairé.', reste: 'Il manque quelque chose sur cette page. Corrigez-le, puis cliquez à nouveau.',
            enregistre: 'C’est enregistré. Passons à la page suivante.', pause: 'Tutoriel en pause. On reprend où vous en étiez ?',
            fini: 'Tutoriel terminé. Que voulez-vous faire maintenant ?', etape: (n, t) => 'Étape ' + n + ' sur ' + t,
            formulaire: 'Vous avez commencé à remplir un formulaire. Cliquez sur le bouton quand vous êtes prêt à quitter cette page.',
            connexion: 'Connectez-vous d’abord. Je continue juste après.', connecte: 'Vous êtes déjà connecté. Déconnectez-vous d’abord pour utiliser un autre compte.',
            sansVoix: 'Ce navigateur n’a pas de voix pour lire cette langue. Essayez Microsoft Edge.',
            droits: 'Votre compte n’a pas accès à cette page. Demandez à un administrateur.', arrive: titre => 'Vous y êtes : ' + titre + '.'
        },
        en: {
            confirmer: 'Confirm', annulerReservation: 'Cancel the booking', garderReservation: 'Keep it', attente: 'Confirm', nomDe: 'Booked for', modifier: 'Edit',
            champs: {prenom: 'First name', nom: 'Last name', telephone: 'Phone (8 digits)'}, restantes: n => n ? n + (n > 1 ? ' spots left' : ' spot left') : 'Full', envoi: 'One moment…',
            ouvrir: 'Open', deja: 'You are already on this page.', panne: 'I can’t answer right now. Check your connection and try again.',
            suivant: 'Next', fait: 'Done', precedent: 'Back', terminer: 'Finish', quitter: 'Leave the tutorial', reprendre: 'Resume',
            cliquez: 'Your turn: click the highlighted element.', reste: 'Something is missing on this page. Fix it, then click again.',
            enregistre: 'Saved. Let’s go to the next page.', pause: 'Tutorial paused. Shall we carry on?',
            fini: 'Tutorial finished. What would you like to do now?', etape: (n, t) => 'Step ' + n + ' of ' + t,
            formulaire: 'You have started filling in a form. Click the button when you are ready to leave this page.',
            connexion: 'Sign in first. I will carry on right after.', connecte: 'You are already signed in. Sign out first to use another account.',
            sansVoix: 'This browser has no voice to read this language. Try Microsoft Edge.',
            droits: 'Your account cannot open this page. Ask an administrator.', arrive: titre => 'Here you are: ' + titre + '.'
        },
        ar: {
            confirmer: 'تأكيد', annulerReservation: 'إلغاء الحجز', garderReservation: 'الاحتفاظ به', attente: 'تأكيد', nomDe: 'باسم', modifier: 'تعديل',
            champs: {prenom: 'الاسم', nom: 'اللقب', telephone: 'الهاتف (8 أرقام)'}, restantes: n => n ? 'الأماكن المتبقية: ' + n : 'مكتمل', envoi: 'لحظة…'
        }
    };
    const dire = (cle, langue) => (mots[langue] ?? mots.fr)[cle] ?? mots.fr[cle];
    const lire = cle => { try { return JSON.parse(sessionStorage.getItem('parkshare-' + cle)); } catch { return null; } };
    const garder = (cle, valeur) => {
        try {
            if (valeur === null) sessionStorage.removeItem('parkshare-' + cle);
            else sessionStorage.setItem('parkshare-' + cle, JSON.stringify(valeur));
        } catch { /* La conversation reste sur cette page si le stockage est bloqué. */ }
    };
    const creer = (balise, classe, contenu) => {
        const element = document.createElement(balise);
        if (classe) element.className = classe;
        if (contenu) element.textContent = contenu;
        if (balise === 'button') element.type = 'button';
        return element;
    };

    /* ---------- Pages ---------- */
    let guide;
    let chargement;
    const charger = () => chargement ??= fetch(racine.dataset.guide)
        .then(reponse => reponse.ok ? reponse.json() : Promise.reject(new Error('guide')))
        .then(donnees => guide = donnees)
        .catch(erreur => { chargement = null; throw erreur; });
    const params = () => new URLSearchParams(location.search);
    const fichier = location.pathname.split('/').pop() || 'index.php';

    function pageActuelle() {
        const p = params();
        return Object.entries(guide.pages).find(([cle, page]) => {
            if (page.site !== ici || (page.id && !p.get('id'))) return false;
            if (ici === 'compte') return (p.get('action') ?? 'home') === page.params.action;
            return page.fichier === fichier && Object.entries(page.params ?? {}).every(([nom, valeur]) => (p.get(nom) ?? '') === valeur);
        })?.[0] ?? '';
    }
    const estSur = cle => pageActuelle() === cle;
    function adresse(cle, evenement) {
        const page = guide.pages[cle];
        const p = new URLSearchParams(Object.entries(page.params ?? {}).filter(([, valeur]) => valeur));
        if (page.id) {
            if (!evenement) return null;
            p.set('id', evenement);
        }
        return (page.site === 'module' ? dossierModule + page.fichier : dossierSite + 'index.php') + (p.size ? '?' + p : '');
    }
    function obstacle(cle) {
        const acces = guide.pages[cle].acces;
        if (acces === 'visiteur' && compte) return 'connecte';
        if (['connecte', 'backoffice', 'gestion'].includes(acces) && !compte) return 'connexion';
        if ((acces === 'gestion' && compte !== 'admin') || (acces === 'backoffice' && !['admin', 'technicien'].includes(compte))) return 'droits';
        return '';
    }

    /* ---------- Conversation ---------- */
    let chat = lire('conversation');
    if (chat?.personne !== personne) chat = {personne, ouvert: false, langue: 'fr', messages: []};
    let depart;             // lancement d'un tutoriel dans un instant
    let occupe = false;
    let fil = 0;            // conversation en cours : une réponse à l'ancienne est ignorée
    let gestes = 0;         // « Écouter » ou « Nouveau chat » annule l'ouverture automatique d'une page
    let requete = null;
    let effacement = Promise.resolve();
    let modifie = false;    // un formulaire de la page est en cours de saisie
    document.addEventListener('input', evenement => {
        const champ = evenement.target;
        if (evenement.isTrusted && champ.form && !racine.contains(champ)
            && !champ.form.matches('#recherche-evenements, #form-filters, form[data-brouillon-compte], [method=dialog]')) modifie = true;
    });
    addEventListener('submit', () => { modifie = false; });

    function afficherMessage(message) {
        const {de, texte: contenu, action, langue} = message;
        const bulle = creer('div', 'ps-bulle ps-bulle-' + de);
        const p = creer('p', '', contenu);
        p.dir = 'auto';
        bulle.append(p);
        if (action && (guide?.visites[action.id] || guide?.pages[action.id])) {
            const visite = action.type === 'visite';
            const bouton = creer('button', 'ps-bulle-action', visite
                ? '▶ ' + (guide.visites[action.id].titre[langue] ?? guide.visites[action.id].titre.fr)
                : dire('ouvrir', langue) + ' · ' + guide.pages[action.id].titre);
            bouton.addEventListener('click', () => lancer(action, langue));
            bulle.append(bouton);
        }
        if (message.carte) bulle.append(dessinerCarte(message));
        if (message.choix?.length) bulle.append(dessinerChoix(message));
        if (message.carte || message.choix?.length) bulle.classList.add('ps-bulle-carte');
        const ecouter = synthese ? boutonEcouter(message, bulle) : null;
        journal.append(bulle);
        journal.scrollTop = journal.scrollHeight;
        return ecouter;
    }
    /* ---------- Réserver depuis la conversation ---------- */
    // Seule la dernière proposition garde ses boutons : les anciennes restent lisibles.
    const active = message => message.etape && message.etape === chat.etape;
    function dessinerChoix(message) {
        const zone = creer('div', 'ps-choix');
        for (const choix of message.choix) {
            if (!choix.lien && !active(message)) continue;
            const bouton = creer(choix.lien ? 'a' : 'button', 'ps-choix-bouton' + (choix.principal ? ' ps-principal' : ''), choix.texte);
            if (choix.lien) bouton.href = dossierModule + 'index.php' + choix.lien;
            else bouton.addEventListener('click', () => choix.connexion ? seConnecter() : envoyer(choix.texte, false, {mode: 'choix', etape: message.etape, ...choix.envoi}));
            zone.append(bouton);
        }
        return zone;
    }
    function seConnecter() {
        garder('reprise', true);
        location.assign(dossierModule + 'index.php?page=evenements&connexion=1');
    }
    function lignesEvenement(evenement, reste) {
        const photo = creer('img');
        photo.src = evenement.photo;
        photo.alt = '';
        const texteLigne = creer('span');
        texteLigne.append(creer('strong', '', evenement.titre), creer('span', '', evenement.date), creer('span', '', evenement.lieu + (reste ? ' · ' + reste : '')));
        return [photo, texteLigne];
    }
    function dessinerCarte(message) {
        const {carte, langue} = message;
        const vive = active(message);
        if (carte.type === 'evenements') {
            const liste = creer('div', 'ps-carte-liste');
            for (const evenement of carte.evenements) {
                const voir = carte.pour === 'voir';
                const ligne = creer(voir ? 'a' : 'button', 'ps-carte-evenement');
                if (voir) ligne.href = dossierModule + 'index.php?page=detail&id=' + evenement.id;
                else {
                    ligne.disabled = !vive;
                    ligne.addEventListener('click', () => envoyer(evenement.titre, false, {mode: 'choix', etape: message.etape, evenement: evenement.id}));
                }
                ligne.append(...lignesEvenement(evenement, dire('restantes', langue)(evenement.reste)));
                liste.append(ligne);
            }
            return liste;
        }
        const fiche = creer('div', 'ps-carte-reservation');
        const haut = creer('div', 'ps-carte-evenement');
        haut.append(...lignesEvenement(carte.evenement));
        fiche.append(haut);
        const places = creer('div', 'ps-carte-places');
        for (const place of carte.places) places.append(creer('b', '', place));
        fiche.append(places);
        if (carte.plan?.length) {
            const plan = creer('div', 'ps-carte-plan');
            plan.setAttribute('aria-hidden', 'true');
            for (const rangee of carte.plan) {
                plan.append(creer('span', '', rangee.nom));
                const cases = creer('div');
                for (const etat of rangee.cases) cases.append(creer('i', etat === 'x' ? 'choisie' : etat === 'o' ? 'libre' : ''));
                plan.append(cases);
            }
            fiche.append(plan);
        }
        const annulation = carte.type === 'annulation';
        const formulaire = creer('form', 'ps-carte-form');
        if (carte.contact) {
            const resume = creer('p', 'ps-carte-contact');
            const numero = carte.contact.telephone.replace(/\s/g, '').replace(/^(\d\d)(\d{3})(\d{3})$/, '$1 $2 $3');
            resume.append(dire('nomDe', langue) + ' ', creer('strong', '', carte.contact.prenom + ' ' + carte.contact.nom), ' · ' + numero + ' ');
            const champs = creer('div', 'ps-carte-champs');
            for (const [nom, libelle] of Object.entries(dire('champs', langue))) {
                const etiquette = creer('label', '', libelle);
                const champ = creer('input');
                Object.assign(champ, {name: nom, value: carte.contact[nom], maxLength: 80, autocomplete: {prenom: 'given-name', nom: 'family-name', telephone: 'tel-national'}[nom]});
                if (nom === 'telephone') champ.type = 'tel';
                etiquette.append(champ);
                champs.append(etiquette);
            }
            const complet = !carte.manque.length;
            champs.hidden = complet;
            resume.hidden = !complet;
            if (vive) {
                const modifier = creer('button', 'ps-carte-modifier', dire('modifier', langue));
                modifier.addEventListener('click', () => { champs.hidden = false; resume.hidden = true; champs.querySelector('input').focus(); });
                resume.append(modifier);
            }
            formulaire.append(resume);
            if (vive) formulaire.append(champs);
        }
        if (vive) {
            const erreur = creer('p', 'ps-carte-erreur');
            erreur.setAttribute('role', 'alert');
            erreur.hidden = true;
            const boutons = creer('div', 'ps-carte-boutons');
            const valider = creer('button', 'ps-choix-bouton ps-principal' + (annulation ? ' ps-danger' : ''), dire(annulation ? 'annulerReservation' : 'confirmer', langue));
            valider.type = 'submit';
            if (annulation) {
                const garderPlaces = creer('button', 'ps-choix-bouton', dire('garderReservation', langue));
                garderPlaces.addEventListener('click', () => envoyer(garderPlaces.textContent, false, {mode: 'choix', etape: message.etape, abandon: 1}));
                boutons.append(garderPlaces);
            }
            boutons.append(valider);
            formulaire.append(erreur, boutons);
            formulaire.addEventListener('submit', evenement => {
                evenement.preventDefault();
                evenement.stopPropagation();
                confirmer(message, formulaire, valider, erreur);
            });
        }
        if (formulaire.children.length) fiche.append(formulaire);
        return fiche;
    }
    async function confirmer(message, formulaire, valider, erreur) {
        if (occupe) return;
        occupe = envoi.disabled = valider.disabled = true;
        const libelle = valider.textContent;
        const n = fil;
        valider.textContent = dire('envoi', message.langue);
        erreur.hidden = true;
        clearTimeout(depart);
        taire();
        const champs = formulaire.querySelector('.ps-carte-champs');
        try {
            const retour = await fetch(dossierModule + 'chatbot.php', {method: 'POST', body: new URLSearchParams({jeton, mode: 'confirmer', etape: message.etape,
                ...(champs && !champs.hidden ? Object.fromEntries(new FormData(formulaire)) : {})})});
            const reponse = await retour.json();
            if (n !== fil) return;
            if (!retour.ok) {
                erreur.textContent = reponse.error;
                if (reponse.champ && champs) { champs.hidden = false; formulaire.querySelector('.ps-carte-contact').hidden = true; }
                throw null;
            }
            // La carte garde le nom et le numéro confirmés.
            if (champs && !champs.hidden && !reponse.carte) message.carte.contact = Object.fromEntries(new FormData(formulaire));
            recevoir(reponse);
        } catch (probleme) {
            if (probleme) erreur.textContent = dire('panne', message.langue);
            erreur.hidden = false;
            valider.textContent = libelle;
            erreur.scrollIntoView({block: 'nearest'});
        } finally {
            if (n === fil) occupe = envoi.disabled = false;
            valider.disabled = false;
        }
    }
    // Une réponse qui change la demande en cours retire les boutons des anciennes cartes.
    function recevoir(reponse) {
        const {langue, action, carte, choix, etape} = reponse;
        chat.langue = langue;
        const message = {de: 'lui', texte: reponse.reponse, action, langue, ...(etape !== undefined ? {carte, choix, etape} : {})};
        if (etape === undefined) return [message, ajouter(message)];
        chat.etape = etape;
        chat.messages = [...chat.messages, message].slice(-30);
        garder('conversation', chat);
        redessiner();
        const bulle = journal.lastElementChild;
        // Une grande carte s’affiche depuis son début.
        journal.scrollTop = Math.min(journal.scrollHeight, bulle.offsetTop - journal.offsetTop - 12);
        return [message, bulle.querySelector('.ps-bulle-ecouter')];
    }

    function ajouter(message) {
        chat.messages = [...chat.messages, message].slice(-30);
        garder('conversation', chat);
        return afficherMessage(message);
    }
    function redessiner() {
        journal.replaceChildren();
        afficherMessage({de: 'lui', texte: mots.fr.bonjour, langue: 'fr'});
        chat.messages.forEach(message => afficherMessage(message));
        idees.hidden = chat.messages.length > 0;
    }
    async function basculer(ouvert, focus = true) {
        chat.ouvert = ouvert;
        garder('conversation', chat);
        if (ouvert) await charger().catch(() => {});
        if (chat.ouvert !== ouvert) return;
        panneau.hidden = !ouvert;
        ouvrir.setAttribute('aria-expanded', String(ouvert));
        racine.classList.toggle('ps-chat-ouvert', ouvert);
        if (ouvert) {
            redessiner();
            if (focus) texte.focus({preventScroll: true});
        } else {
            clearTimeout(depart);
            taire();
            panneau.dispatchEvent(new Event('close')); // arrête la dictée
            if (focus) ouvrir.focus({preventScroll: true});
        }
    }

    /* ---------- Voix ---------- */
    const synthese = window.speechSynthesis;
    let lecture = null;     // message en train d'être lu
    function taire() {
        const ancienne = lecture;
        lecture = null;
        ancienne?.fin('arret');
        synthese?.cancel();
    }

    // La langue du texte lui-même : une question en anglais se lit en anglais, même si la page est en français.
    const courants = {
        en: new Set('the how what where when who can do does is are my me i you to an a and help show find create book event want please take open hello hi thanks'.split(' ')),
        fr: new Set('le la les un une des du comment quoi où quand qui je mon ma mes est et pour créer trouver réserver aide veux montre moi ouvre bonjour merci salut'.split(' '))
    };
    function langueDuTexte({texte: contenu, langue}) {
        const arabe = contenu.match(/\p{Script=Arabic}/gu)?.length ?? 0;
        if (arabe && arabe * 2 >= (contenu.match(/\p{L}/gu)?.length ?? 0)) return 'ar';
        if (langue === 'fr' || langue === 'en') return langue;
        const termes = contenu.toLowerCase().split(/[^\p{L}]+/u);
        const [en, fr] = ['en', 'fr'].map(code => termes.filter(terme => courants[code].has(terme)).length);
        return en > fr ? 'en' : fr > en ? 'fr' : chat.langue === 'en' ? 'en' : 'fr';
    }

    // Les voix arrivent parfois un peu après la page.
    async function trouverVoix(langue) {
        if (!synthese.getVoices().length) {
            await new Promise(suite => {
                synthese.addEventListener?.('voiceschanged', suite, {once: true});
                setTimeout(suite, 1000);
            });
        }
        const voix = synthese.getVoices().map(v => ({v, code: v.lang.replace('_', '-').toLowerCase()}));
        const preferee = {fr: 'fr-fr', en: 'en-us', ar: 'ar-tn'}[langue];
        const choix = voix.find(({code}) => code === preferee) ?? voix.find(({code}) => code.split('-')[0] === langue);
        return {voix: choix?.v ?? null, absente: voix.length > 0 && !choix};
    }
    // Chrome coupe les longues lectures : on lit phrase par phrase.
    function decouper(contenu) {
        const phrases = contenu.replace(/[«»✦*]+/g, ' ').match(/[^\n]+?(?:[.!?؟…]+(?=\s|$)|\n|$)/g) ?? [];
        return phrases.flatMap(phrase => phrase.match(/\S.{0,180}(?=\s|$)|\S+/g) ?? []);
    }
    // Rend « fini », « arret » (coupée par la personne) ou « absente » (aucune voix pour cette langue).
    function lireTexte(contenu, langue, bouton) {
        taire();
        return new Promise(resolve => {
            const celle = lecture = {phrases: [], fin(resultat) {
                if (bouton) marquer(bouton, false);
                resolve(resultat);
            }};
            const terminer = resultat => {
                if (lecture !== celle) return;
                lecture = null;
                celle.fin(resultat);
                if (resultat !== 'fini') synthese.cancel();
            };
            if (bouton) marquer(bouton, true);
            trouverVoix(langue).then(({voix, absente}) => {
                if (lecture !== celle) return;
                if (absente) return terminer('absente');
                celle.phrases = decouper(contenu).map(phrase => {
                    const morceau = new SpeechSynthesisUtterance(phrase);
                    morceau.lang = voix?.lang ?? {fr: 'fr-FR', en: 'en-US', ar: 'ar-SA'}[langue];
                    if (voix) morceau.voice = voix;
                    morceau.onerror = () => terminer('absente');
                    return morceau;
                });
                if (!celle.phrases.length) return terminer('fini');
                celle.phrases.at(-1).onend = () => terminer('fini');
                celle.phrases.forEach(morceau => synthese.speak(morceau));
            }).catch(() => terminer('absente'));
        });
    }
    function marquer(bouton, actif) {
        bouton.classList.toggle('ps-lit', actif);
        bouton.querySelector('span').textContent = actif ? 'Arrêter' : 'Écouter';
        bouton.setAttribute('aria-label', actif ? 'Arrêter la lecture' : 'Écouter ce message');
    }
    function boutonEcouter(message, bulle) {
        const bouton = creer('button', 'ps-bulle-ecouter');
        bouton.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9v6h4l5 4V5L8 9z"/><path class="ps-son-onde" d="M16.5 9a4 4 0 0 1 0 6M19 6.5a8 8 0 0 1 0 11"/></svg><span></span>';
        marquer(bouton, false);
        bouton.addEventListener('click', async () => {
            gestes++;
            clearTimeout(depart);
            bulle.querySelector('.ps-bulle-note')?.remove();
            if (bouton.classList.contains('ps-lit')) return taire();
            panneau.dispatchEvent(new Event('close')); // le micro n'écoute pas la lecture
            if (await lireTexte(message.texte, langueDuTexte(message), bouton) !== 'absente') return;
            const note = creer('p', 'ps-bulle-note', dire('sansVoix', langueDuTexte(message)));
            note.setAttribute('role', 'status');
            bulle.append(note);
            note.scrollIntoView({block: 'nearest'});
        });
        bulle.append(bouton);
        return bouton;
    }

    // Une question posée au micro reçoit une réponse à voix haute, sauf si le son est coupé.
    const attendreUnPeu = duree => new Promise(fin => setTimeout(fin, duree));
    async function parler(message, bouton) {
        if (!synthese || son.getAttribute('aria-pressed') !== 'true') return attendreUnPeu(1600);
        const lu = lireTexte(message.texte, langueDuTexte(message), bouton).then(resultat => resultat === 'fini' ? null : attendreUnPeu(1600));
        return Promise.race([lu, attendreUnPeu(9000)]);
    }

    async function envoyer(question, voix = false, corps = {}) {
        if (occupe) return;
        occupe = envoi.disabled = true;
        const n = fil;
        clearTimeout(depart);
        taire();
        idees.hidden = true;
        const demande = {de: 'moi', texte: question};
        ajouter(demande);
        const attente = creer('div', 'ps-bulle ps-bulle-lui ps-bulle-attente');
        attente.setAttribute('aria-label', 'L’assistant écrit');
        attente.append(creer('i'), creer('i'), creer('i'));
        journal.append(attente);
        journal.scrollTop = journal.scrollHeight;
        let reponse;
        try {
            await charger();
            await effacement;
            if (n !== fil) return;
            requete = new AbortController();
            const retour = await fetch(dossierModule + 'chatbot.php', {method: 'POST', signal: requete.signal,
                body: new URLSearchParams({jeton, texte: question, page: pageActuelle(), ...corps})});
            reponse = await retour.json();
            if (!retour.ok) throw new Error(reponse.error);
        } catch (erreur) {
            if (n !== fil) return;
            attente.remove();
            const panne = erreur instanceof TypeError || erreur instanceof SyntaxError || !erreur.message || erreur.message === 'guide';
            ajouter({de: 'lui', texte: panne ? dire('panne', chat.langue) : erreur.message, langue: panne && chat.langue === 'en' ? 'en' : 'fr'});
            return;
        } finally {
            if (n === fil) occupe = envoi.disabled = false;
        }
        if (n !== fil) return;
        attente.remove();
        const {langue, action} = reponse;
        demande.langue = langue;
        const [message, bouton] = recevoir(reponse);
        const debut = gestes;
        const lu = voix ? parler(message, bouton) : attendreUnPeu(1600);
        if (!action?.demarrer) return;
        const cible = action.type === 'visite' ? guide.visites[action.id].etapes[0].page : action.id;
        if (modifie && !estSur(cible)) {
            ajouter({de: 'lui', texte: dire('formulaire', langue), langue: langue === 'en' ? 'en' : 'fr'});
            return;
        }
        const nombre = chat.messages.length;
        await lu;
        // Un nouveau message, « Écouter » ou la fermeture du panneau annule le départ.
        if (chat.ouvert && chat.messages.length === nombre && gestes === debut) depart = setTimeout(() => lancer(action, langue), 0);
    }

    async function lancer(action, langue = chat.langue) {
        await charger();
        if (action.type === 'visite') return commencer({id: action.id, evenement: action.evenement || 0, langue});
        if (obstacle(action.id)) return commencer({page: action.id, evenement: action.evenement || 0, langue});
        const url = adresse(action.id, action.evenement);
        if (!url) return;
        if (new URL(url, location.href).href === location.href) return ajouter({de: 'lui', texte: dire('deja', langue), langue: langue === 'en' ? 'en' : 'fr'});
        if (petitEcran()) { chat.ouvert = false; garder('conversation', chat); }
        location.assign(url);
    }

    ouvrir.addEventListener('click', () => basculer(true));
    panneau.querySelector('[data-chat-fermer]').addEventListener('click', () => basculer(false));
    panneau.querySelector('[data-chat-effacer]').addEventListener('click', () => {
        fil++;
        gestes++;
        clearTimeout(depart);
        requete?.abort();
        taire();
        panneau.dispatchEvent(new Event('close')); // arrête la dictée
        occupe = envoi.disabled = false;
        chat.messages = [];
        delete chat.etape;
        chat.langue = 'fr';
        garder('conversation', chat);
        texte.value = '';
        ajuster();
        redessiner();
        journal.scrollTop = 0;
        texte.focus();
        effacement = fetch(dossierModule + 'chatbot.php', {method: 'POST', body: new URLSearchParams({jeton, mode: 'effacer'})}).catch(() => {});
    });
    // Le micro ne doit pas entendre la lecture.
    panneau.querySelector('.ps-chat-micro').addEventListener('click', taire);
    addEventListener('pagehide', taire);
    try { son.setAttribute('aria-pressed', String(localStorage.getItem('parkshare-chat-son') !== 'non')); } catch { /* Son activé par défaut. */ }
    son.hidden = !synthese;
    son.addEventListener('click', () => {
        const actif = son.getAttribute('aria-pressed') !== 'true';
        son.setAttribute('aria-pressed', String(actif));
        if (!actif) taire();
        try { localStorage.setItem('parkshare-chat-son', actif ? 'oui' : 'non'); } catch { /* Le choix vaut pour cette page. */ }
    });
    idees.addEventListener('click', evenement => {
        const bouton = evenement.target.closest('[data-visite]');
        if (bouton) lancer({type: 'visite', id: bouton.dataset.visite}, 'fr').catch(() => ajouter({de: 'lui', texte: mots.fr.panne}));
    });
    const ajuster = () => {
        texte.style.height = 'auto';
        texte.style.height = Math.min(texte.scrollHeight + 2, 120) + 'px';
    };
    texte.addEventListener('input', ajuster);
    texte.addEventListener('keydown', evenement => {
        if (evenement.key !== 'Enter' || evenement.shiftKey || evenement.isComposing) return;
        evenement.preventDefault();
        form.requestSubmit();
    });
    form.addEventListener('submit', evenement => {
        evenement.preventDefault();
        const question = texte.value.trim();
        const voix = form.dataset.voix === '1';
        delete form.dataset.voix;
        if (!question || occupe) return;
        texte.value = '';
        ajuster();
        envoyer(question, voix);
    });
    panneau.addEventListener('keydown', evenement => {
        if (evenement.key !== 'Escape') return;
        evenement.stopPropagation();
        basculer(false);
    });

    /* ---------- Tutoriels ---------- */
    let visite = null;      // {id | page, etape, evenement, langue, depuis, enRoute}
    let etapes = [];
    let cible = null;
    let numero = 0;         // ignore les recherches lancées pour une étape quittée
    const lumiere = creer('div', 'ps-visite-lumiere');
    const doigt = creer('span', 'ps-visite-doigt', '👆');
    doigt.setAttribute('aria-hidden', 'true');
    lumiere.append(doigt);
    const carte = creer('div', 'ps-visite-carte');
    carte.setAttribute('role', 'dialog');
    carte.setAttribute('aria-live', 'polite');
    carte.tabIndex = -1;

    const selecteurs = etape => [etape.cible].flat();
    const visible = element => element.getClientRects().length > 0 && element.getBoundingClientRect().height > 0
        && (element.checkVisibility?.({visibilityProperty: true}) ?? true);
    function trouver(etape) {
        for (const selecteur of selecteurs(etape)) {
            const candidats = [...document.querySelectorAll(selecteur)];
            const direct = candidats.find(visible);
            if (direct) return direct;
            // L'élément est peut-être dans un menu replié : on l'ouvre.
            for (const candidat of candidats) {
                const replie = candidat.closest('details:not([open])');
                if (!replie || candidat.closest('summary') || !visible(replie)) continue;
                replie.open = true;
                if (visible(candidat)) return candidat;
                replie.open = false;
            }
        }
        return null;
    }
    async function attendre(etape, duree) {
        const fin = performance.now() + duree;
        for (;;) {
            const trouve = trouver(etape);
            if (trouve || performance.now() > fin) return trouve;
            await new Promise(suite => setTimeout(suite, 100));
        }
    }
    const texteEtape = etape => etape[visite.langue] ?? etape.fr;
    const sauver = () => garder('visite', visite);

    function preparer() {
        etapes = visite.page
            ? [{page: visite.page, cible: ['main h1', '.content h1', 'h1'], fr: mots.fr.arrive(guide.pages[visite.page].titre), en: mots.en.arrive(guide.pages[visite.page].titre)}]
            : guide.visites[visite.id]?.etapes ?? [];
    }
    function commencer(donnees) {
        // Les pages du compte sont hors du module : l’assistant les ouvre, sans tutoriel.
        if (donnees.page && guide.pages[donnees.page].site !== ici && !['connecte', 'droits'].includes(obstacle(donnees.page))) {
            location.assign(adresse(donnees.page));
            return;
        }
        visite = {etape: 0, depuis: null, enRoute: null, ...donnees};
        preparer();
        basculer(false, false);
        sauver();
        montrer();
    }
    function ranger() {
        numero++;
        cible = null;
        lumiere.remove();
        carte.remove();
        racine.classList.remove('ps-en-visite');
    }
    function quitter(fini = false) {
        const langue = visite.langue;
        visite = null;
        garder('visite', null);
        ranger();
        if (fini) {
            chat.messages = [...chat.messages, {de: 'lui', texte: dire('fini', langue), langue: langue === 'en' ? 'en' : 'fr'}].slice(-30);
            garder('conversation', chat);
        }
        ouvrir.focus({preventScroll: true});
    }

    // Certains tutoriels se font avec un compte dès la première étape.
    const blocageEtape = etape => guide.visites[visite.id]?.compte && !compte ? 'connexion' : obstacle(etape.page);
    function allerA(etape) {
        const blocage = blocageEtape(etape);
        if (blocage) return debloquer(blocage);
        const url = adresse(etape.page, visite.evenement);
        // Une page qui dépend d'une action de la personne, ou une redirection qui tournerait en rond.
        if (!url || visite.enRoute === visite.etape) return pauser();
        visite.enRoute = visite.etape;
        sauver();
        ranger();
        location.assign(url);
    }
    // Il faut d'abord se connecter : on montre comment, puis on reprend.
    async function debloquer(blocage) {
        if (['connecte', 'droits'].includes(blocage)) return dessiner(dire(blocage, visite.langue), null, {fin: true});
        visite.bloquee = true;
        sauver();
        if (!estSur('connexion')) {
            if (visite.enRoute === 'connexion') return pauser();
            visite.enRoute = 'connexion';
            sauver();
            // La page demandée passe par la connexion, puis revient ici.
            const url = adresse(etapes[visite.etape].page, visite.evenement) ?? adresse('evenements');
            location.assign(url + (url.includes('?') ? '&' : '?') + 'connexion=1');
        }
    }
    function pauser() {
        ranger();
        dessiner(dire('pause', visite.langue), null, {sansEtapes: true, reprendre: () => {
            const premiere = etapes.slice(0, visite.etape + 1).findLastIndex(etape => adresse(etape.page, visite.evenement) && !etape.sansEvenement);
            visite.etape = Math.max(0, premiere);
            visite.enRoute = visite.depuis = null;
            sauver();
            montrer();
        }});
    }

    async function montrer(sens = 1, rappel = '') {
        const n = ++numero;
        const etape = etapes[visite.etape];
        if (!etape) return quitter(true);
        if (etape.sansEvenement && visite.evenement) {
            visite.etape = Math.max(0, visite.etape + (visite.etape ? sens : 1));
            return montrer(sens);
        }
        if (!estSur(etape.page) || blocageEtape(etape)) return allerA(etape);
        visite.enRoute = null;
        delete visite.bloquee;
        if (guide.pages[etape.page].id) visite.evenement = Number(params().get('id')) || visite.evenement;
        sauver();
        const element = await attendre(etape, etape.facultatif ? 700 : 2500);
        if (n !== numero || !visite) return;
        if (element) {
            visite.depuis = null;
            sauver();
            return dessiner(texteEtape(etape), element, {etape, rappel});
        }
        // Le clic n'a rien ouvert : quelque chose manque sur la page, on revient à l'étape précédente.
        const avant = etapes[visite.depuis];
        if (avant && estSur(avant.page) && trouver(avant)) {
            visite.etape = visite.depuis;
            visite.depuis = null;
            return montrer(1, dire('reste', visite.langue));
        }
        if (etape.facultatif) {
            visite.etape += visite.etape === 0 ? 1 : sens;
            return montrer(visite.etape === 1 ? 1 : sens);
        }
        if (etape.absent) return dessiner(texteEtape(etape.absent), null, {etape, fin: etape.finSiAbsent});
        // La personne est déjà plus loin sur cette page.
        const suite = etapes.findIndex((autre, i) => i > visite.etape && estSur(autre.page) && trouver(autre));
        if (suite > 0) {
            visite.etape = suite;
            return montrer();
        }
        dessiner(texteEtape(etape), null, {etape});
    }

    function dessiner(contenu, element, {etape = null, rappel = '', fin = false, sansEtapes = false, clic = false, reprendre = null} = {}) {
        const langue = visite.langue;
        const total = etapes.length;
        const derniere = fin || visite.etape >= total - 1;
        const agir = clic || !!(element && etape?.attendre);
        cible = element;
        racine.classList.add('ps-en-visite');
        carte.lang = mots[langue] ? langue : 'fr';
        const haut = creer('div', 'ps-visite-haut');
        const compteur = creer('span', '', sansEtapes || total < 2 || fin ? '' : dire('etape', langue)(visite.etape + 1, total));
        const fermer = creer('button', 'ps-visite-fermer', '×');
        fermer.setAttribute('aria-label', dire('quitter', langue));
        fermer.title = dire('quitter', langue);
        fermer.addEventListener('click', () => quitter());
        haut.append(compteur, fermer);
        const p = creer('p', '', contenu);
        const boutons = creer('div', 'ps-visite-boutons');
        const precedente = etapes[visite.etape - 1];
        if (!sansEtapes && !fin && precedente && precedente.attendre !== 'envoi'
            && (estSur(precedente.page) || (adresse(precedente.page, visite.evenement) && !obstacle(precedente.page)))) {
            const retour = creer('button', 'ps-visite-retour', dire('precedent', langue));
            retour.addEventListener('click', () => { visite.etape--; visite.depuis = null; montrer(-1); });
            boutons.append(retour);
        }
        // Un envoi reste toujours entre les mains de la personne : pas de bouton « Suivant ».
        if (reprendre || (!clic && !(agir && etape.attendre === 'envoi'))) {
            const suite = creer('button', 'ps-visite-suite', dire(reprendre ? 'reprendre' : derniere ? 'terminer' : etape?.saisie ? 'fait' : 'suivant', langue));
            suite.addEventListener('click', reprendre ?? (() => {
                if (derniere) return quitter(!fin);
                if (agir) return (etape.clic ? document.querySelector(etape.clic) ?? element : element).click();
                visite.etape++;
                montrer();
            }));
            boutons.append(suite);
        }
        carte.replaceChildren(haut, p);
        if (agir) carte.append(creer('p', 'ps-visite-consigne', dire('cliquez', langue)));
        if (rappel) carte.append(creer('p', 'ps-visite-rappel', rappel));
        if (boutons.children.length) carte.append(boutons);
        carte.setAttribute('aria-label', compteur.textContent || dire('reprendre', langue));
        // Une fenêtre ouverte passe devant toute la page : le tutoriel doit entrer dedans.
        const hote = element?.closest('dialog[open]') ?? document.body;
        doigt.hidden = !agir && !etape?.saisie;
        lumiere.hidden = !element;
        if (lumiere.parentNode !== hote) hote.append(lumiere);
        if (carte.parentNode !== hote) hote.append(carte);
        if (element) amener(element);
        position = '';
        perdu = 0;
        suivre();
        carte.focus({preventScroll: true});
    }
    function amener(element) {
        const r = element.getBoundingClientRect();
        if (r.top >= 80 && r.bottom <= innerHeight - (petitEcran() ? 230 : 60)) return;
        const behavior = calme ? 'auto' : 'smooth';
        if (element.closest('dialog') || r.height < innerHeight * .55) {
            element.scrollIntoView({block: petitEcran() && r.height < innerHeight * .4 && !element.closest('dialog') ? 'start' : 'center', behavior});
            if (petitEcran() && !element.closest('dialog') && r.height < innerHeight * .4) scrollTo({top: r.top + scrollY - 110, behavior});
        } else scrollTo({top: r.top + scrollY - 90, behavior});
    }

    let position = '';
    let perdu = 0;
    let image = 0;
    function suivre() {
        cancelAnimationFrame(image);
        if (!visite || !carte.isConnected) return;
        image = requestAnimationFrame(suivre);
        const r = cible?.getBoundingClientRect();
        if (cible && (!cible.isConnected || !visible(cible))) {
            // La liste vient de changer ou une fenêtre s'est fermée : on cherche à nouveau l'élément.
            perdu ||= performance.now();
            if (performance.now() - perdu > 500) { cible = null; montrer(); }
            return;
        }
        perdu = 0;
        const cle = r ? [r.left, r.top, r.width, r.height, innerWidth, innerHeight, carte.offsetHeight].map(Math.round).join() : [innerWidth, innerHeight].join();
        if (cle === position) return;
        position = cle;
        const marge = 7;
        const L = carte.offsetWidth;
        const H = carte.offsetHeight;
        if (!r) {
            placer((innerWidth - L) / 2, petitEcran() ? innerHeight - H - 12 : (innerHeight - H) / 2);
            return;
        }
        Object.assign(lumiere.style, {left: r.left - marge + 'px', top: r.top - marge + 'px', width: r.width + 2 * marge + 'px', height: r.height + 2 * marge + 'px'});
        const entre = (valeur, min, max) => Math.max(min, Math.min(valeur, Math.max(min, max)));
        const x = entre(r.left + r.width / 2 - L / 2, 12, innerWidth - L - 12);
        const y = entre(r.top + r.height / 2 - H / 2, 12, innerHeight - H - 12);
        const ecart = doigt.hidden ? 20 : 34;
        const places = [
            [x, r.bottom + ecart, r.bottom + ecart + H < innerHeight - 8],
            [x, r.top - 20 - H, r.top - 20 - H > 8],
            [r.right + 20, y, r.right + 20 + L < innerWidth - 8],
            [r.left - 20 - L, y, r.left - 20 - L > 8]
        ];
        const libre = places.find(([, , convient]) => convient);
        if (libre) return placer(libre[0], libre[1]);
        // Élément trop grand : la carte se met du côté où elle cache le moins.
        const enBas = innerHeight - r.bottom >= r.top || r.height > innerHeight * .5;
        placer(petitEcran() ? (innerWidth - L) / 2 : innerWidth - L - 16, enBas ? innerHeight - H - 12 : 12);
    }
    const placer = (x, y) => Object.assign(carte.style, {left: Math.round(x) + 'px', top: Math.round(y) + 'px'});

    // La personne clique elle-même sur l'élément éclairé : on passe à l'étape suivante.
    function avancer(charge) {
        visite.depuis = visite.etape;
        visite.etape++;
        sauver();
        if (charge) ranger();
        else setTimeout(() => visite && montrer(), 250);
    }
    document.addEventListener('click', evenement => {
        const etape = visite && cible && etapes[visite.etape];
        if (!etape || visite.bloquee || etape.attendre !== 'clic') return;
        const clique = evenement.target.closest([etape.clic ?? selecteurs(etape)].flat().join(','));
        if (!clique) return;
        setTimeout(() => visite && avancer(!!clique.closest('a[href]') && !evenement.defaultPrevented));
    }, true);
    document.addEventListener('submit', evenement => {
        const etape = visite && cible && etapes[visite.etape];
        if (!etape || visite.bloquee || etape.attendre !== 'envoi' || !(evenement.target.contains(cible) || cible.contains(evenement.target))) return;
        setTimeout(() => { if (visite && !evenement.defaultPrevented) avancer(true); });
    }, true);
    document.addEventListener('keydown', evenement => {
        if (evenement.key === 'Escape' && visite && carte.isConnected && !document.querySelector('dialog[open]')) quitter();
    });

    // Après un changement de page, on retrouve l'étape qui correspond.
    async function reprendre() {
        visite = lire('visite');
        if (!visite) return;
        await charger();
        preparer();
        if (!etapes.length) return quitter();
        const etape = etapes[visite.etape];
        if (!etape) return quitter(true);
        if (visite.bloquee) {
            const blocage = blocageEtape(etape);
            if (blocage) return debloquer(blocage);
            visite.enRoute = null;
        }
        if (estSur(etape.page) || visite.bloquee || visite.enRoute === visite.etape) return montrer();
        const avant = etapes[visite.depuis];
        if (avant && estSur(avant.page)) {
            if (await attendre(avant, 800)) {
                visite.etape = visite.depuis;
                visite.depuis = null;
                return montrer(1, dire('reste', visite.langue));
            }
            if (adresse(etape.page, visite.evenement)) {
                return dessiner(dire('enregistre', visite.langue), null, {sansEtapes: true, reprendre: () => montrer()});
            }
        }
        const plusLoin = etapes.findIndex((autre, i) => i > visite.etape && estSur(autre.page));
        const plusTot = etapes.findIndex(autre => estSur(autre.page));
        if (plusLoin < 0 && plusTot < 0) return blocageEtape(etape) ? debloquer(blocageEtape(etape)) : pauser();
        visite.etape = plusLoin >= 0 ? plusLoin : plusTot;
        visite.depuis = null;
        montrer();
    }
    // Retour arrière du navigateur : la page revient telle quelle, sans être rechargée.
    addEventListener('pageshow', evenement => {
        if (!evenement.persisted) return;
        ranger();
        reprendre().catch(() => {});
    });

    // De retour de la connexion : la demande commencée continue toute seule.
    if (lire('reprise') && compte) {
        garder('reprise', null);
        basculer(true, false).then(() => fetch(dossierModule + 'chatbot.php', {method: 'POST', body: new URLSearchParams({jeton, mode: 'reprendre'})}))
            .then(retour => retour.ok ? retour.json() : Promise.reject()).then(reponse => { idees.hidden = true; recevoir(reponse); }).catch(() => {});
    } else if (chat.ouvert && !lire('visite')) basculer(true, false);
    reprendre().catch(() => { visite = null; });
})();
