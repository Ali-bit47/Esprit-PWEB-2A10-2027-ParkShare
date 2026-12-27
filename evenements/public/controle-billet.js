const formulaireControle = document.querySelector('#formulaire-controle-billet');
const panneauControle = document.querySelector('.participants-controle');
const champCode = document.querySelector('#code-billet');
const boutonScanner = document.querySelector('#scanner-billet');
const videoControle = document.querySelector('#camera-billet');
const etatScan = document.querySelector('#etat-scan');
const cadreScan = document.querySelector('#scan-cadre');
const accueilScan = document.querySelector('#scan-accueil');
const commandesScan = document.querySelector('#scan-commandes');
const traceScan = document.querySelector('#scan-trace');
const resultatControle = document.querySelector('#resultat-controle-billet');
const imageControle = document.querySelector('#image-controle-billet');
const boutonLampe = document.querySelector('#scan-lampe');
const boutonRetourner = document.querySelector('#scan-retourner');
const boutonSon = document.querySelector('#scan-son');
const boutonPleinEcran = document.querySelector('#scan-plein-ecran');
const choixAuto = document.querySelector('#scan-auto');
const canevasControle = document.createElement('canvas');
const contexteControle = canevasControle.getContext('2d', {willReadFrequently: true});
let fluxControle;
let boucleControle;
let requeteControle;
let billetControle;
let suiteControle;
let audioControle;
let veilleControle;
let camerasControle = [];
// Un billet laissé devant la caméra n’est lu qu’une fois.
let dernierCode = '';
let dernierCodeVu = 0;

const preference = {
    lire(cle, defaut) { try { return localStorage.getItem('parkshare-scan-' + cle) ?? defaut; } catch { return defaut; } },
    garder(cle, valeur) { try { localStorage.setItem('parkshare-scan-' + cle, valeur); } catch {} }
};

/* ---------- Son, vibration et écran allumé ---------- */
function signaler(reussi) {
    navigator.vibrate?.(reussi ? 90 : [90, 70, 90]);
    if (boutonSon.getAttribute('aria-pressed') !== 'true') return;
    try {
        audioControle ??= new AudioContext();
        audioControle.resume();
        (reussi ? [880, 1320] : [240, 180]).forEach((frequence, i) => {
            const note = audioControle.createOscillator();
            const volume = audioControle.createGain();
            const debut = audioControle.currentTime + i * .11;
            note.frequency.value = frequence;
            note.type = reussi ? 'sine' : 'square';
            volume.gain.setValueAtTime(reussi ? .18 : .06, debut);
            volume.gain.exponentialRampToValueAtTime(.001, debut + .16);
            note.connect(volume).connect(audioControle.destination);
            note.start(debut);
            note.stop(debut + .17);
        });
    } catch {}
}

function reglerSon(actif) {
    boutonSon.setAttribute('aria-pressed', String(actif));
    boutonSon.setAttribute('aria-label', actif ? 'Couper le son' : 'Activer le son');
}
boutonSon.hidden = false;
reglerSon(preference.lire('son', '1') === '1');
boutonSon.addEventListener('click', () => {
    const actif = boutonSon.getAttribute('aria-pressed') !== 'true';
    reglerSon(actif);
    preference.garder('son', actif ? '1' : '0');
    if (actif) signaler(true);
});

const interrupteurAuto = choixAuto.querySelector('input');
interrupteurAuto.checked = preference.lire('auto', '0') === '1';
interrupteurAuto.addEventListener('change', () => preference.garder('auto', interrupteurAuto.checked ? '1' : '0'));
choixAuto.hidden = false;

/* ---------- Plein écran, pour l’entrée ---------- */
function basculerPleinEcran(ouvrir) {
    if (panneauControle.classList.contains('scan-plein') === ouvrir) return;
    panneauControle.classList.toggle('scan-plein', ouvrir);
    document.documentElement.classList.toggle('scan-ouvert', ouvrir);
    for (let element = panneauControle; element !== document.body; element = element.parentElement) {
        for (const voisin of element.parentElement.children) if (voisin !== element) voisin.inert = ouvrir;
    }
    boutonPleinEcran.setAttribute('aria-pressed', String(ouvrir));
    boutonPleinEcran.setAttribute('aria-label', ouvrir ? 'Quitter le plein écran' : 'Plein écran');
    if (ouvrir) document.documentElement.requestFullscreen?.().catch(() => {});
    else if (document.fullscreenElement) document.exitFullscreen().catch(() => {});
}
boutonPleinEcran.hidden = false;
boutonPleinEcran.addEventListener('click', () => basculerPleinEcran(!panneauControle.classList.contains('scan-plein')));
document.addEventListener('fullscreenchange', () => { if (!document.fullscreenElement) basculerPleinEcran(false); });
document.addEventListener('keydown', evenement => { if (evenement.key === 'Escape') basculerPleinEcran(false); });

/* ---------- Lecture du QR ---------- */
function lireQr(source, largeur, hauteur, maximum = 1400) {
    const rapport = Math.min(1, maximum / Math.max(largeur, hauteur));
    canevasControle.width = Math.max(1, Math.round(largeur * rapport));
    canevasControle.height = Math.max(1, Math.round(hauteur * rapport));
    contexteControle.drawImage(source, 0, 0, canevasControle.width, canevasControle.height);
    const pixels = contexteControle.getImageData(0, 0, canevasControle.width, canevasControle.height);
    const lu = window.jsQR(pixels.data, pixels.width, pixels.height, {inversionAttempts: maximum < 1400 ? 'dontInvert' : 'attemptBoth'});
    return lu?.data ? {code: lu.data, coins: ['topLeftCorner', 'topRightCorner', 'bottomRightCorner', 'bottomLeftCorner']
        .map(coin => [lu.location[coin].x / rapport, lu.location[coin].y / rapport])} : null;
}

// L’image de la caméra remplit le cadre : les coins du QR suivent le même recadrage.
function tracerQr(coins) {
    const {clientWidth: l, clientHeight: h} = cadreScan;
    const echelle = Math.max(l / videoControle.videoWidth, h / videoControle.videoHeight);
    const dx = (l - videoControle.videoWidth * echelle) / 2;
    const dy = (h - videoControle.videoHeight * echelle) / 2;
    traceScan.setAttribute('viewBox', `0 0 ${l} ${h}`);
    traceScan.firstElementChild.setAttribute('points', coins.map(([x, y]) => `${x * echelle + dx},${y * echelle + dy}`).join(' '));
}

function couperCameraControle() {
    clearInterval(boucleControle);
    clearTimeout(suiteControle);
    fluxControle?.getTracks().forEach(piste => piste.stop());
    fluxControle = null;
    veilleControle?.release().catch(() => {});
    veilleControle = null;
    videoControle.srcObject = null;
    videoControle.hidden = true;
    commandesScan.hidden = true;
    accueilScan.hidden = false;
    cadreScan.classList.remove('est-en-direct');
}

function fermerResultat() {
    clearTimeout(suiteControle);
    requeteControle?.abort();
    resultatControle.hidden = true;
    resultatControle.replaceChildren();
    traceScan.firstElementChild.setAttribute('points', '');
    etatScan.textContent = '';
}

async function envoyerControle(action, champs, signal) {
    const corps = new FormData(formulaireControle);
    corps.set('action', action);
    corps.delete('billet');
    for (const [nom, valeur] of Object.entries(champs)) corps.set(nom, valeur);
    const reponse = await fetch(formulaireControle.getAttribute('action') || location.href, {method: 'POST', body: corps, signal});
    if (!reponse.ok) throw new Error();
    const contenu = await reponse.text();
    // Une page de connexion n’est pas une réponse du contrôle.
    if (!contenu.includes('scan-resultat')) throw new Error();
    return contenu;
}

async function afficherControle(action, billet) {
    clearTimeout(suiteControle);
    requeteControle?.abort();
    const requete = new AbortController();
    requeteControle = requete;
    billetControle = billet;
    etatScan.textContent = 'Vérification du billet…';
    try {
        const contenu = await envoyerControle(action, {billet}, requete.signal);
        if (requete.signal.aborted) return;
        resultatControle.innerHTML = contenu;
        resultatControle.hidden = false;
        etatScan.textContent = '';
        const {etat, reservation} = resultatControle.querySelector('.scan-resultat').dataset;
        signaler(['valide', 'arrive'].includes(etat));
        resultatControle.querySelector('.scan-verdict').focus({preventScroll: true});
        if (etat === 'arrive') actualiserListe(reservation);
        // La caméra reprend seule, sauf si une décision est attendue.
        if (fluxControle && etat !== 'valide' && (etat === 'arrive' || interrupteurAuto.checked)) {
            const duree = etat === 'arrive' ? 2200 : 3500;
            resultatControle.firstElementChild.style.setProperty('--duree', duree + 'ms');
            resultatControle.firstElementChild.classList.add('est-minute');
            suiteControle = setTimeout(fermerResultat, duree);
        }
    } catch {
        if (requete.signal.aborted) return;
        const erreur = resultatControle.querySelector('.scan-erreur');
        const message = 'La vérification a échoué. Réessayez.';
        etatScan.textContent = erreur ? '' : message;
        if (erreur) erreur.textContent = message;
        dernierCode = '';
        traceScan.firstElementChild.setAttribute('points', '');
    }
}

const verifierBillet = code => afficherControle(interrupteurAuto.checked ? 'valider-billet' : 'verifier-billet', code);

formulaireControle.addEventListener('submit', evenement => {
    evenement.preventDefault();
    const code = champCode.value.trim();
    if (!code) { champCode.focus(); return; }
    verifierBillet(code);
});

resultatControle.addEventListener('click', async evenement => {
    const bouton = evenement.target.closest('[data-controle-action]');
    if (!bouton) return;
    if (bouton.dataset.controleAction === 'valider') {
        bouton.disabled = true;
        await afficherControle('valider-billet', billetControle);
        bouton.disabled = false;
        return;
    }
    fermerResultat();
    champCode.value = '';
    if (!fluxControle) (boutonScanner.hidden ? champCode : boutonScanner).focus({preventScroll: true});
});

async function imageDuBillet(fichier) {
    if (fichier.size > 12 * 1024 * 1024) throw new Error('Fichier trop volumineux.');
    if (fichier.type !== 'application/pdf' && !fichier.name.toLowerCase().endsWith('.pdf')) return fichier;

    // Le PDF ParkShare contient la carte du billet comme une seule image JPEG.
    const octets = new Uint8Array(await fichier.arrayBuffer());
    const entete = new TextDecoder('windows-1252').decode(octets.subarray(0, 8192));
    const flux = /\/Subtype\s*\/Image[^<>]*\/Filter\s*\/DCTDecode\s*\/Length\s+(\d+)\s*>>\s*stream\r?\n/.exec(entete);
    if (!entete.startsWith('%PDF-') || !flux) throw new Error('PDF non reconnu.');
    const debut = flux.index + flux[0].length;
    const fin = debut + Number(flux[1]);
    if (fin > octets.length || fin <= debut || octets[debut] !== 0xff || octets[debut + 1] !== 0xd8) {
        throw new Error('Image du billet illisible.');
    }
    return new Blob([octets.subarray(debut, fin)], {type: 'image/jpeg'});
}

async function lireFichier(fichier) {
    if (!fichier) return;
    fermerResultat();
    try {
        const image = await createImageBitmap(await imageDuBillet(fichier));
        try {
            const lu = lireQr(image, image.width, image.height);
            if (!lu) throw new Error();
            verifierBillet(lu.code);
        } finally {
            image.close();
        }
    } catch {
        signaler(false);
        etatScan.textContent = 'QR illisible. Ouvrez le PDF original de ParkShare, une capture nette ou saisissez le code.';
    }
}

function regarder() {
    if (!videoControle.videoWidth || !resultatControle.hidden || document.hidden) return;
    const lu = lireQr(videoControle, videoControle.videoWidth, videoControle.videoHeight, 900);
    if (!lu) {
        if (Date.now() - dernierCodeVu > 1500) dernierCode = '';
        return;
    }
    dernierCodeVu = Date.now();
    if (lu.code === dernierCode) return;
    dernierCode = lu.code;
    tracerQr(lu.coins);
    verifierBillet(lu.code);
}

async function ouvrirCamera(contraintes = {facingMode: {ideal: 'environment'}}) {
    boutonScanner.disabled = boutonRetourner.disabled = true;
    etatScan.textContent = '';
    try {
        couperCameraControle();
        fermerResultat();
        dernierCode = '';
        fluxControle = await navigator.mediaDevices.getUserMedia({video: {...contraintes, width: {ideal: 1280}, height: {ideal: 720}}});
        videoControle.srcObject = fluxControle;
        videoControle.hidden = false;
        accueilScan.hidden = true;
        commandesScan.hidden = false;
        cadreScan.classList.add('est-en-direct');
        await videoControle.play();
        const [piste] = fluxControle.getVideoTracks();
        boutonLampe.hidden = !piste.getCapabilities?.().torch;
        boutonLampe.setAttribute('aria-pressed', 'false');
        camerasControle = (await navigator.mediaDevices.enumerateDevices()).filter(appareil => appareil.kind === 'videoinput');
        boutonRetourner.hidden = camerasControle.length < 2;
        navigator.wakeLock?.request('screen').then(veille => { if (fluxControle) veilleControle = veille; else veille.release(); }).catch(() => {});
        boucleControle = setInterval(regarder, 220);
    } catch {
        couperCameraControle();
        etatScan.textContent = 'Caméra indisponible. Ouvrez le PDF du billet ou une image du QR.';
    } finally {
        boutonScanner.disabled = boutonRetourner.disabled = false;
    }
}

if (window.jsQR && contexteControle) {
    document.querySelector('#ouvrir-image-billet').hidden = false;
    imageControle.addEventListener('change', () => {
        const [fichier] = imageControle.files;
        lireFichier(fichier).finally(() => { imageControle.value = ''; });
    });
    // Un billet peut aussi être déposé dans le cadre ou collé.
    for (const type of ['dragenter', 'dragover']) cadreScan.addEventListener(type, evenement => {
        if (!evenement.dataTransfer?.types.includes('Files')) return;
        evenement.preventDefault();
        cadreScan.classList.add('est-depot');
    });
    cadreScan.addEventListener('dragleave', evenement => { if (!cadreScan.contains(evenement.relatedTarget)) cadreScan.classList.remove('est-depot'); });
    cadreScan.addEventListener('drop', evenement => {
        evenement.preventDefault();
        cadreScan.classList.remove('est-depot');
        lireFichier(evenement.dataTransfer.files[0]);
    });
    document.addEventListener('paste', evenement => {
        const fichier = evenement.clipboardData?.files[0];
        if (!fichier || evenement.target.closest?.('#ps-chatbot')) return;
        evenement.preventDefault();
        lireFichier(fichier);
    });

    if (navigator.mediaDevices?.getUserMedia) {
        boutonScanner.hidden = false;
        boutonScanner.addEventListener('click', () => ouvrirCamera());
        document.querySelector('#scan-arreter').addEventListener('click', () => {
            couperCameraControle();
            fermerResultat();
            boutonScanner.focus({preventScroll: true});
        });
        boutonRetourner.addEventListener('click', () => {
            const actuelle = fluxControle?.getVideoTracks()[0].getSettings().deviceId;
            const position = camerasControle.findIndex(appareil => appareil.deviceId === actuelle);
            ouvrirCamera({deviceId: {exact: camerasControle[(position + 1) % camerasControle.length].deviceId}});
        });
        boutonLampe.addEventListener('click', async () => {
            const allumer = boutonLampe.getAttribute('aria-pressed') !== 'true';
            try {
                await fluxControle.getVideoTracks()[0].applyConstraints({advanced: [{torch: allumer}]});
                boutonLampe.setAttribute('aria-pressed', String(allumer));
                boutonLampe.setAttribute('aria-label', allumer ? 'Éteindre la lampe' : 'Allumer la lampe');
            } catch { boutonLampe.hidden = true; }
        });
    }
}
window.addEventListener('pagehide', couperCameraControle);

/* ---------- Liste : recherche, filtres, arrivées en un clic ---------- */
const outilsParticipants = document.querySelector('#participants-outils');
const champRecherche = outilsParticipants.querySelector('input');
const filtresParticipants = [...outilsParticipants.querySelectorAll('[data-filtre]')];
const erreurParticipants = document.querySelector('#participants-erreur');
const normaliser = valeur => valeur.normalize('NFD').replace(/\p{Diacritic}/gu, '').trim().toLowerCase();
const zonesDirectes = new Map([...document.querySelectorAll('[data-direct]')].map(zone => [zone, zone.innerHTML]));

function filtrerParticipants() {
    const termes = normaliser(champRecherche.value).split(/\s+/);
    const etat = filtresParticipants.find(bouton => bouton.getAttribute('aria-pressed') === 'true').dataset.filtre;
    const lignes = [...document.querySelectorAll('[data-participant-reservation]')];
    let visibles = 0;
    for (const ligne of lignes) {
        const texte = normaliser(ligne.dataset.participantRecherche);
        ligne.hidden = (etat !== 'tous' && ligne.dataset.etat !== etat) || !termes.every(terme => texte.includes(terme));
        if (!ligne.hidden) visibles++;
        for (const bouton of ligne.querySelectorAll('[data-arrivee]')) bouton.hidden = false;
    }
    outilsParticipants.hidden = !lignes.length;
    for (const bouton of filtresParticipants) {
        // « En attente » et « Annulés » n’apparaissent que s’ils servent.
        bouton.hidden = ['attente', 'annule'].includes(bouton.dataset.filtre) && bouton.getAttribute('aria-pressed') !== 'true'
            && !Number(bouton.querySelector('span').textContent);
    }
    document.querySelector('#participants-aucun-resultat').hidden = !lignes.length || visibles !== 0;
}
champRecherche.addEventListener('input', filtrerParticipants);
for (const bouton of filtresParticipants) bouton.addEventListener('click', () => {
    for (const autre of filtresParticipants) autre.setAttribute('aria-pressed', String(autre === bouton));
    filtrerParticipants();
});
filtrerParticipants();

// Relit la page et remplace seulement ce qui a changé : plusieurs entrées peuvent travailler en même temps.
let lectureListe = 0;
async function actualiserListe(reservation) {
    const numero = ++lectureListe;
    try {
        const reponse = await fetch(location.href, {cache: 'no-store'});
        if (!reponse.ok) return;
        const page = new DOMParser().parseFromString(await reponse.text(), 'text/html');
        if (numero !== lectureListe) return;
        const actif = document.activeElement?.closest?.('[data-participant-reservation]')?.dataset.participantReservation;
        for (const [zone, avant] of zonesDirectes) {
            const neuf = page.querySelector(`[data-direct="${zone.dataset.direct}"]`)?.innerHTML;
            if (neuf === undefined || neuf === avant) continue;
            zone.innerHTML = neuf;
            zonesDirectes.set(zone, neuf);
        }
        filtrerParticipants();
        if (actif && !document.activeElement?.closest?.('[data-participant-reservation]')) {
            document.querySelector(`[data-participant-reservation="${actif}"] button:not([hidden])`)?.focus({preventScroll: true});
        }
        if (reservation) document.querySelector(`[data-participant-reservation="${reservation}"]`)?.classList.add('vient-d-arriver');
    } catch {}
}
setInterval(() => {
    if (!document.hidden && !document.querySelector('dialog[open]')) actualiserListe();
}, 15000);

document.querySelector('.participants-table').addEventListener('click', async evenement => {
    const bouton = evenement.target.closest('[data-arrivee]');
    if (!bouton) return;
    const {participantReservation: reservation} = bouton.closest('tr').dataset;
    bouton.disabled = true;
    erreurParticipants.textContent = '';
    try {
        const contenu = await envoyerControle(bouton.dataset.arrivee, {reservation_id: reservation, ...(bouton.dataset.place && {billet_id: bouton.dataset.place})});
        const etat = /data-etat="(\w+)"/.exec(contenu)?.[1];
        await actualiserListe(etat === 'arrive' ? reservation : null);
        if (!['arrive', 'valide', 'utilise'].includes(etat)) erreurParticipants.textContent = 'Cette réservation a changé.';
    } catch {
        erreurParticipants.textContent = 'L’arrivée n’a pas été enregistrée. Réessayez.';
    } finally {
        bouton.disabled = false;
    }
});

const dialogueRetirer = document.querySelector('#dialogue-retirer');
let retraitDemande;
document.querySelector('.participants-table').addEventListener('submit', evenement => {
    const formulaire = evenement.target.closest('[data-retirer]');
    if (!formulaire || !dialogueRetirer.showModal) return;
    evenement.preventDefault();
    retraitDemande = formulaire;
    dialogueRetirer.querySelector('h2 span').textContent = formulaire.dataset.retirer;
    dialogueRetirer.returnValue = '';
    dialogueRetirer.showModal();
});
dialogueRetirer.addEventListener('close', () => { if (dialogueRetirer.returnValue === 'oui') retraitDemande?.submit(); });
