const formulaireControle = document.querySelector('#formulaire-controle-billet');
const champCode = document.querySelector('#code-billet');
const boutonScanner = document.querySelector('#scanner-billet');
const videoControle = document.querySelector('#camera-billet');
const etatScan = document.querySelector('#etat-scan');
const dialogueControle = document.querySelector('#dialogue-controle-billet');
const resultatControle = document.querySelector('#resultat-controle-billet');
const imageControle = document.querySelector('#image-controle-billet');
const canevasControle = document.createElement('canvas');
const contexteControle = canevasControle.getContext('2d', {willReadFrequently: true});
let fluxControle;
let boucleControle;
let requeteControle;
let billetControle;

function couperCameraControle() {
    clearInterval(boucleControle);
    fluxControle?.getTracks().forEach(piste => piste.stop());
    fluxControle = null;
    videoControle.srcObject = null;
    videoControle.hidden = true;
    boutonScanner.textContent = 'Scanner le QR';
}

function lireQr(source, largeur, hauteur) {
    const rapport = Math.min(1, 1400 / Math.max(largeur, hauteur));
    canevasControle.width = Math.max(1, Math.round(largeur * rapport));
    canevasControle.height = Math.max(1, Math.round(hauteur * rapport));
    contexteControle.drawImage(source, 0, 0, canevasControle.width, canevasControle.height);
    const pixels = contexteControle.getImageData(0, 0, canevasControle.width, canevasControle.height);
    return window.jsQR(pixels.data, pixels.width, pixels.height)?.data;
}

async function afficherControle(action, billet) {
    requeteControle?.abort();
    const requete = new AbortController();
    requeteControle = requete;
    billetControle = billet;
    const corps = new FormData(formulaireControle);
    corps.set('action', action);
    corps.set('billet', billet);
    const erreur = resultatControle.querySelector('.controle-erreur');
    etatScan.textContent = 'Vérification du billet…';
    try {
        const adresse = formulaireControle.getAttribute('action') || location.href;
        const reponse = await fetch(adresse, {method: 'POST', body: corps, signal: requete.signal});
        if (!reponse.ok) throw new Error();
        const contenu = await reponse.text();
        if (requete.signal.aborted) return;
        resultatControle.innerHTML = contenu;
        actualiserArriveeParticipant();
        if (!dialogueControle.open) dialogueControle.showModal();
        resultatControle.querySelector('h2').focus();
        etatScan.textContent = '';
    } catch {
        if (requete.signal.aborted) return;
        const message = 'La vérification a échoué. Réessayez.';
        if (dialogueControle.open && erreur) erreur.textContent = message;
        else etatScan.textContent = message;
    }
}

formulaireControle.addEventListener('submit', evenement => {
    evenement.preventDefault();
    couperCameraControle();
    afficherControle('verifier-billet', champCode.value.trim());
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
    dialogueControle.close();
    champCode.value = '';
    if (!boutonScanner.hidden) boutonScanner.click();
    else champCode.focus();
});
dialogueControle.addEventListener('close', () => {
    requeteControle?.abort();
    etatScan.textContent = '';
});

function verifierScan(code) {
    couperCameraControle();
    champCode.value = code;
    afficherControle('verifier-billet', code);
}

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

if (window.jsQR && contexteControle) {
    document.querySelector('#ouvrir-image-billet').hidden = false;
    imageControle.addEventListener('change', async () => {
        const fichier = imageControle.files[0];
        if (!fichier) return;
        imageControle.value = '';
        try {
            const image = await createImageBitmap(await imageDuBillet(fichier));
            try {
                const code = lireQr(image, image.width, image.height);
                if (!code) throw new Error();
                verifierScan(code);
            } finally {
                image.close();
            }
        } catch {
            etatScan.textContent = 'QR illisible. Ouvrez le PDF original de ParkShare, une capture nette ou saisissez le code.';
        }
    });

    if (navigator.mediaDevices?.getUserMedia) {
        boutonScanner.hidden = false;
        boutonScanner.addEventListener('click', async () => {
            if (fluxControle) {
                couperCameraControle();
                etatScan.textContent = '';
                return;
            }
            boutonScanner.disabled = true;
            try {
                fluxControle = await navigator.mediaDevices.getUserMedia({video: {facingMode: {ideal: 'environment'}}});
                videoControle.srcObject = fluxControle;
                videoControle.hidden = false;
                await videoControle.play();
                boutonScanner.textContent = 'Arrêter la caméra';
                etatScan.textContent = 'Présentez le QR devant la caméra.';
                boucleControle = setInterval(() => {
                    if (!videoControle.videoWidth) return;
                    const code = lireQr(videoControle, videoControle.videoWidth, videoControle.videoHeight);
                    if (code) verifierScan(code);
                }, 280);
            } catch {
                couperCameraControle();
                etatScan.textContent = 'Caméra indisponible. Ouvrez le PDF du billet ou une image du QR.';
            } finally {
                boutonScanner.disabled = false;
            }
        });
    }
}
window.addEventListener('pagehide', couperCameraControle);

const rechercheParticipants = document.querySelector('#participants-recherche');
const lignesParticipants = [...document.querySelectorAll('[data-participant-reservation]')];
if (rechercheParticipants && lignesParticipants.length) {
    const champ = rechercheParticipants.querySelector('input');
    const aucun = document.querySelector('#participants-aucun-resultat');
    const normaliser = valeur => valeur.normalize('NFD').replace(/\p{Diacritic}/gu, '').trim().toLowerCase();
    const index = lignesParticipants.map(ligne => normaliser(ligne.dataset.participantRecherche));
    rechercheParticipants.hidden = false;
    champ.addEventListener('input', () => {
        const termes = normaliser(champ.value).split(/\s+/);
        let visibles = 0;
        lignesParticipants.forEach((ligne, i) => {
            ligne.hidden = !termes.every(terme => index[i].includes(terme));
            if (!ligne.hidden) visibles++;
        });
        aucun.hidden = visibles !== 0;
    });
}

function actualiserArriveeParticipant() {
    const resultat = resultatControle.querySelector('[data-arrivee-reservation]');
    if (!resultat) return;
    const ligne = lignesParticipants.find(item => item.dataset.participantReservation === resultat.dataset.arriveeReservation);
    if (!ligne) return;
    const statut = ligne.querySelector('[data-participant-statut]');
    if (!statut.classList.contains('est-arrive')) {
        statut.classList.remove('confirmee');
        statut.classList.add('est-arrive');
        statut.textContent = '✓ Arrivé';
        const compteur = document.querySelector('#participants-arrivees');
        compteur.textContent = Number(compteur.textContent) + 1;
    }
    ligne.querySelector('[data-participant-heure]').textContent = resultat.dataset.arriveeHeure;
}
