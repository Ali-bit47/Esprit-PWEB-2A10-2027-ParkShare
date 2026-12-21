const fichier = document.querySelector('#image-fichier');
const lien = document.querySelector('#image-url');
const apercu = document.querySelector('#image-apercu');
const vide = document.querySelector('#image-vide');
const depot = document.querySelector('#image-depot');
const nom = document.querySelector('#image-nom');
const erreur = document.querySelector('#image-erreur');
const imageActuelle = apercu.getAttribute('src');
let imageLocale;
let attente;

function messageImage(message) {
    erreur.textContent = message;
    erreur.hidden = !message;
}

function afficherImage(source) {
    apercu.hidden = !source;
    vide.hidden = Boolean(source);
    if (source) apercu.src = source;
    else apercu.removeAttribute('src');
}

function libererApercu() {
    if (imageLocale) URL.revokeObjectURL(imageLocale);
    imageLocale = null;
}

function lireLien() {
    const source = lien.value.trim();
    if (!source) {
        afficherImage(imageActuelle);
        return;
    }
    try {
        const adresse = new URL(source);
        if (!['https:', 'http:'].includes(adresse.protocol)) throw new Error();
        afficherImage(adresse.href);
    } catch {
        afficherImage(imageActuelle);
        messageImage('Utilisez une adresse commençant par https:// ou http://.');
    }
}

function lireFichier() {
    clearTimeout(attente);
    libererApercu();
    messageImage('');
    const selection = fichier.files[0];
    nom.textContent = '';
    if (!selection) {
        lireLien();
        return;
    }
    if (!/\.(jpe?g|png|webp)$/i.test(selection.name) || selection.size > 5000000) {
        fichier.value = '';
        lireLien();
        messageImage('Choisissez une image JPG, PNG ou WebP de 5 Mo maximum.');
        return;
    }
    lien.value = '';
    nom.textContent = selection.name;
    imageLocale = URL.createObjectURL(selection);
    afficherImage(imageLocale);
}

fichier.addEventListener('change', lireFichier);
lien.addEventListener('input', () => {
    clearTimeout(attente);
    fichier.value = '';
    nom.textContent = '';
    libererApercu();
    messageImage('');
    attente = setTimeout(lireLien, 250);
});
apercu.addEventListener('error', () => {
    afficherImage(null);
    messageImage('Aperçu indisponible. Vérifiez que le lien ouvre directement l’image.');
});
depot.addEventListener('dragover', event => {
    event.preventDefault();
    depot.classList.add('survol');
});
depot.addEventListener('dragleave', () => depot.classList.remove('survol'));
depot.addEventListener('drop', event => {
    event.preventDefault();
    depot.classList.remove('survol');
    if (!event.dataTransfer.files.length) return;
    const transfert = new DataTransfer();
    transfert.items.add(event.dataTransfer.files[0]);
    fichier.files = transfert.files;
    lireFichier();
});
if (lien.value) lireLien();
