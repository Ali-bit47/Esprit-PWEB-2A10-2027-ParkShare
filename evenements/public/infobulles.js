const ciblesInfobulle = [
    '[data-infobulle]', '.action-icone[aria-label]', 'button[aria-label]:has(svg)',
    '.explorer-fleche', '[data-periode]', '#effacer-lieu', '#ouvrir-lieux',
    'button[aria-label="Fermer"]', 'button[aria-label^="Fermer le"]',
    '#retirer-image-proposition', '.leaflet-control-zoom a'
].join(',');
const infobulle = document.createElement('div');
infobulle.className = 'infobulle-parkshare';
infobulle.setAttribute('aria-hidden', 'true');
infobulle.hidden = true;
const texteInfobulle = document.createElement('strong');
const lieuInfobulle = document.createElement('small');
infobulle.append(texteInfobulle, lieuInfobulle);
let cibleInfobulle;

function masquerInfobulle() {
    cibleInfobulle = null;
    infobulle.hidden = true;
}

function positionnerInfobulle() {
    if (!cibleInfobulle?.isConnected || !cibleInfobulle.getClientRects().length) {
        masquerInfobulle();
        return;
    }
    const cible = cibleInfobulle.getBoundingClientRect();
    const milieu = cible.left + cible.width / 2;
    const {offsetWidth: largeur, offsetHeight: hauteur} = infobulle;
    const gauche = Math.max(8, Math.min(innerWidth - largeur - 8, milieu - largeur / 2));
    const enDessous = cible.top < hauteur + 18;
    infobulle.classList.toggle('infobulle-dessous', enDessous);
    infobulle.style.left = gauche + 'px';
    infobulle.style.top = (enDessous ? cible.bottom + 9 : cible.top - hauteur - 9) + 'px';
    infobulle.style.setProperty('--infobulle-pointe', Math.max(10, Math.min(largeur - 10, milieu - gauche)) + 'px');
}

function afficherInfobulle(cible) {
    if (!cible) return;
    const titre = cible.dataset.infobulle || cible.getAttribute('aria-label') || cible.title;
    if (!titre) return;
    if (!cible.dataset.infobulle && !cible.getAttribute('aria-label')) cible.setAttribute('aria-label', titre);
    cible.removeAttribute('title');
    texteInfobulle.textContent = titre;
    lieuInfobulle.textContent = cible.dataset.infobulleLieu || '';
    lieuInfobulle.hidden = !lieuInfobulle.textContent;
    cibleInfobulle = cible;
    (cible.closest('dialog') || document.body).append(infobulle);
    infobulle.hidden = false;
    positionnerInfobulle();
}

document.addEventListener('pointerover', evenement => {
    if (evenement.pointerType === 'touch') return;
    const cible = evenement.target.closest(ciblesInfobulle);
    if (cible && !cible.contains(evenement.relatedTarget)) afficherInfobulle(cible);
});
document.addEventListener('pointerout', evenement => {
    if (cibleInfobulle?.contains(evenement.target) && !cibleInfobulle.contains(evenement.relatedTarget)) masquerInfobulle();
});
document.addEventListener('focusin', evenement => {
    if (evenement.target.matches(':focus-visible')) afficherInfobulle(evenement.target.closest(ciblesInfobulle));
});
document.addEventListener('focusout', evenement => {
    if (cibleInfobulle?.contains(evenement.target)) masquerInfobulle();
});
document.addEventListener('click', evenement => {
    // Sur le plan du parking, toucher une place réservée montre aussi le nom.
    const place = evenement.target.closest?.('.place[data-infobulle]');
    if (place) afficherInfobulle(place); else masquerInfobulle();
});
document.addEventListener('keydown', evenement => {
    if (evenement.key === 'Escape') masquerInfobulle();
});
window.addEventListener('resize', masquerInfobulle);
document.addEventListener('scroll', () => {
    // Au clavier, la page défile jusqu’à la place choisie : l’infobulle la suit.
    if (cibleInfobulle?.matches('.place:focus-visible')) positionnerInfobulle(); else masquerInfobulle();
}, true);
