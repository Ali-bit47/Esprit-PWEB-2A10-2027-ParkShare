const fichier = document.querySelector('#image-fichier');
const lien = document.querySelector('#image-url');
const apercu = document.querySelector('#image-apercu');
const vide = document.querySelector('#image-vide');
const depot = document.querySelector('#image-depot');
const nom = document.querySelector('#image-nom');
const erreur = document.querySelector('#image-erreur');
const retirerImage = document.querySelector('#retirer-image-proposition');
const ajouterLien = document.querySelector('#lien-image-proposition');
const zoneLien = document.querySelector('#zone-image-url');
const imageActuelle = apercu.getAttribute('src');
const champImageSuggeree = fichier.form.elements.image_suggestion;
const visuelsEvenement = JSON.parse(champImageSuggeree?.dataset.visuels ?? '[]');
let imageLocale;
let attente;

function messageImage(message) {
    erreur.textContent = message;
    erreur.hidden = !message;
}

function afficherImage(source) {
    apercu.hidden = !source;
    // À la modification, l’image déjà enregistrée ne se retire pas : la croix annule seulement le nouveau choix.
    if (retirerImage) retirerImage.hidden = !source || source === imageActuelle;
    vide.hidden = Boolean(source);
    if (source) apercu.src = source;
    else apercu.removeAttribute('src');
}

function proposerImageEvenement(source) {
    if (!champImageSuggeree || !visuelsEvenement.includes(source) || fichier.files.length || lien.value.trim() || imageActuelle) return;
    champImageSuggeree.value = source;
    champImageSuggeree.dispatchEvent(new Event('change', {bubbles:true}));
}

champImageSuggeree?.addEventListener('change', () => {
    if (visuelsEvenement.includes(champImageSuggeree.value) && !fichier.files.length && !lien.value.trim()) {
        messageImage('');
        afficherImage(champImageSuggeree.value);
    }
});

function effacerSuggestionImage() {
    if (!champImageSuggeree?.value) return;
    champImageSuggeree.value = '';
    champImageSuggeree.dispatchEvent(new Event('change', {bubbles:true}));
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
    effacerSuggestionImage();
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
    effacerSuggestionImage();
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
else if (champImageSuggeree?.value) champImageSuggeree.dispatchEvent(new Event('change'));


if (retirerImage) retirerImage.addEventListener('click', () => {
    effacerSuggestionImage();
    clearTimeout(attente);
    libererApercu();
    fichier.value = '';
    lien.value = '';
    nom.textContent = '';
    messageImage('');
    afficherImage(imageActuelle);
});

if (ajouterLien) {
    zoneLien.hidden = !lien.value;
    ajouterLien.setAttribute('aria-expanded', String(!zoneLien.hidden));
    ajouterLien.addEventListener('click', () => {
        zoneLien.hidden = !zoneLien.hidden;
        ajouterLien.setAttribute('aria-expanded', String(!zoneLien.hidden));
        if (!zoneLien.hidden) lien.focus();
    });
}

// À la création, propose une photo libre d’après le titre tant que l’utilisateur n’a pas choisi la sienne.
const autrePhoto = document.querySelector('#autre-photo');
if (autrePhoto) {
    const champs = fichier.form.elements;
    const etatPhoto = document.querySelector('#etat-photo-auto');
    let photos = [];
    let position = 0;
    let urlAuto = '';
    let titreCherche = '';
    let delaiPhoto;
    let requetePhoto;

    const photoLibre = () => !fichier.files.length && champs.image_auto.value !== '0'
        && (!lien.value.trim() || lien.value === urlAuto);

    function enregistrerChoix() {
        champs.credit_photo.dispatchEvent(new Event('change', {bubbles:true}));
    }

    function poserPhoto() {
        const photo = photos[position];
        urlAuto = photo.url;
        lien.value = photo.url;
        champs.image_suggestion.value = '';
        champs.credit_photo.value = JSON.stringify(photo);
        messageImage('');
        afficherImage(photo.url);
        etatPhoto.textContent = '';
        autrePhoto.hidden = photos.length < 2;
        enregistrerChoix();
    }

    function retirerPhotoAuto() {
        if (lien.value === urlAuto) lien.value = '';
        urlAuto = '';
        champs.credit_photo.value = '';
    }

    const cleTitre = () => champs.titre.value.trim() + '|' + champs.categorie.value;

    async function chercherPhoto() {
        const titre = champs.titre.value.trim();
        const cle = cleTitre();
        if (titre.length < 3 || cle === titreCherche || !photoLibre()) return;
        requetePhoto?.abort();
        const controleur = requetePhoto = new AbortController();
        etatPhoto.textContent = 'Recherche d’une photo…';
        try {
            const reponse = await fetch('assistant.php', {method:'POST', signal:controleur.signal, body:new URLSearchParams({
                mode:'photo', texte:titre, categorie:champs.categorie.value, jeton:champs.jeton.value
            })});
            const resultat = await reponse.json();
            if (!reponse.ok) throw new Error(resultat.error);
            if (controleur.signal.aborted) return;
            titreCherche = cle;
            if (!photoLibre()) return;
            photos = resultat.photos;
            position = 0;
            if (photos.length) {
                poserPhoto();
                return;
            }
            retirerPhotoAuto();
            autrePhoto.hidden = true;
            champs.image_suggestion.value = resultat.image_suggestion ?? '';
            afficherImage(champs.image_suggestion.value || null);
            etatPhoto.textContent = resultat.image_suggestion
                ? ''
                : 'Aucune photo trouvée pour ce titre. Vous pouvez ajouter la vôtre.';
            enregistrerChoix();
        } catch {
            if (!controleur.signal.aborted) etatPhoto.textContent = 'Recherche de photo indisponible. Une image sera choisie à l’enregistrement.';
        }
    }

    function planifierPhoto() {
        clearTimeout(delaiPhoto);
        delaiPhoto = setTimeout(chercherPhoto, 700);
    }

    champs.titre.addEventListener('input', planifierPhoto);
    champs.titre.addEventListener('change', planifierPhoto);
    champs.categorie.addEventListener('change', planifierPhoto);
    autrePhoto.addEventListener('click', () => {
        champs.image_auto.value = '';
        // Le titre a changé depuis la dernière recherche, ou le brouillon vient d’être restauré.
        if (!photos.length || cleTitre() !== titreCherche) {
            const actuelle = lien.value;
            titreCherche = '';
            chercherPhoto().then(() => {
                if (actuelle && lien.value === actuelle && photos.length > 1) {
                    position = 1;
                    poserPhoto();
                }
            });
            return;
        }
        position = (position + 1) % photos.length;
        poserPhoto();
    });
    // Une image fournie par l’utilisateur remplace la photo automatique.
    for (const champ of [fichier, lien]) champ.addEventListener(champ === lien ? 'input' : 'change', () => {
        if (!fichier.files.length && lien.value === urlAuto) return;
        requetePhoto?.abort();
        autrePhoto.hidden = true;
        etatPhoto.textContent = '';
        champs.image_auto.value = '';
        champs.credit_photo.value = '';
    });
    apercu.addEventListener('error', () => {
        if (!urlAuto || lien.value !== urlAuto) return;
        photos.splice(position, 1);
        position = 0;
        if (photos.length) {
            poserPhoto();
        } else {
            retirerPhotoAuto();
            autrePhoto.hidden = true;
            etatPhoto.textContent = 'Photo indisponible. Vous pouvez ajouter la vôtre.';
        }
    });
    retirerImage?.addEventListener('click', () => {
        requetePhoto?.abort();
        clearTimeout(delaiPhoto);
        urlAuto = '';
        champs.credit_photo.value = '';
        champs.image_auto.value = '0';
        autrePhoto.hidden = !photos.length;
        etatPhoto.textContent = '';
        enregistrerChoix();
    });
    // Attend que le brouillon local soit restauré par parking-proposition.js.
    document.addEventListener('DOMContentLoaded', () => {
        if (lien.value) {
            if (apercu.hidden) lireLien();
            try {
                if (JSON.parse(champs.credit_photo.value).url === lien.value) urlAuto = lien.value;
            } catch {}
            autrePhoto.hidden = !urlAuto;
            titreCherche = cleTitre();
        } else {
            planifierPhoto();
        }
    });
}
