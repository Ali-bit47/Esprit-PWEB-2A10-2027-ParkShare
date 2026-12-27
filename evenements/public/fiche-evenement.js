// « Voir les détails » : la carte s’élargit depuis sa place, sa photo passe derrière le texte, puis tout revient au départ.
(() => {
    const resultats = document.querySelector('#resultats-evenements');
    const modale = document.querySelector('#fiche-modale');
    if (!resultats || !modale?.showModal || !modale.animate) return;

    const panneau = modale.querySelector('.fiche-modale-carte');
    const photo = modale.querySelector('.fiche-modale-photo');
    const voile = modale.querySelector('.fiche-modale-voile');
    const contenu = modale.querySelector('.fiche-modale-contenu');
    const defile = modale.querySelector('.fiche-modale-defile');
    const mouvementReduit = matchMedia('(prefers-reduced-motion: reduce)');
    const OUVERTURE = {duration:640, easing:'cubic-bezier(.3,.05,.12,1)'};
    const FERMETURE = {duration:480, easing:'cubic-bezier(.4,0,.15,1)'};
    const FOND = '#26323A';
    const OMBRE = ['rgb(24 14 10 / 0)', 'rgb(24 14 10 / .5)'];

    let carte = null;       // Carte d’origine, cachée tant que sa version agrandie est ouverte.
    let copie = null;       // Copie du texte de la carte, pour passer d’une version à l’autre en fondu.
    let declencheur = null; // Lien cliqué, qui reprend le focus à la fermeture.
    let enFermeture = false;

    const px = ({left, top, width, height}) => ({left:left + 'px', top:top + 'px', width:width + 'px', height:height + 'px'});
    const animees = () => [modale, ...modale.querySelectorAll('*')].flatMap(element => element.getAnimations());
    const visible = element => element?.isConnected && element.getClientRects().length > 0;

    // Garde la page immobile derrière la carte sans la décaler quand sa barre de défilement disparaît.
    function bloquerPage(bloquer) {
        const racine = document.documentElement;
        const largeurBarre = innerWidth - racine.clientWidth;
        racine.style.overflow = bloquer ? 'hidden' : '';
        racine.style.paddingRight = bloquer && largeurBarre ? largeurBarre + 'px' : '';
    }

    // Place de la photo dans la carte : toute la carte, ou une vignette dans la liste.
    function cadrePhoto() {
        const fiche = carte.getBoundingClientRect(), image = carte.querySelector('.photo').getBoundingClientRect();
        return px({left:image.left - fiche.left, top:image.top - fiche.top, width:image.width, height:image.height});
    }

    // La carte s’étire en largeur en restant à sa hauteur dans la page, sans jamais sortir de l’écran.
    function placer() {
        const depart = carte.getBoundingClientRect();
        const marge = innerWidth < 700 ? 10 : 24;
        const place = innerWidth - 2 * marge;
        const width = Math.min(place, Math.max(1040, Math.min(1480, depart.width * 1.65)));
        Object.assign(contenu.style, {width:width + 'px', height:'auto'});
        const height = Math.min(innerHeight - 2 * marge, Math.max(contenu.offsetHeight, innerWidth < 700 ? 0 : Math.min(depart.height, 620)));
        contenu.style.height = height + 'px';
        const borner = (valeur, fin) => Math.max(marge, Math.min(valeur, fin - marge));
        const arrivee = px({left:borner(depart.left, innerWidth - width), top:borner(depart.top, innerHeight - height), width, height});
        Object.assign(panneau.style, arrivee);
        return arrivee;
    }

    function copierCarte() {
        const {width, height} = carte.getBoundingClientRect();
        copie = document.createElement('div');
        copie.className = 'fiche-modale-copie' + (carte.closest('.explorer-liste-compacte') ? ' explorer-liste-compacte' : '');
        copie.inert = true;
        copie.setAttribute('aria-hidden', 'true');
        const double = carte.cloneNode(true);
        double.querySelector('template')?.remove();
        double.removeAttribute('tabindex');
        double.style.visibility = '';
        Object.assign(copie.style, {width:width + 'px', height:height + 'px', opacity:0});
        copie.append(double);
        panneau.append(copie);
    }

    function ouvrir(fiche, lien) {
        carte = fiche;
        declencheur = lien;
        const source = carte.querySelector('.photo');
        photo.src = source.currentSrc || source.src;
        const details = carte.querySelector('.fiche-modele').content.cloneNode(true);
        contenu.querySelector('.fiche-pied')?.remove();
        contenu.append(details.querySelector('.fiche-pied'));
        defile.replaceChildren(details);

        const depart = px(carte.getBoundingClientRect());
        const style = getComputedStyle(carte);
        const [rayon, fond] = [style.borderRadius, style.backgroundColor];
        const vignette = cadrePhoto();
        bloquerPage(true);
        modale.showModal();
        const arrivee = placer();
        defile.scrollTop = 0;
        panneau.focus({preventScroll:true});
        copierCarte();
        carte.style.visibility = 'hidden';
        if (mouvementReduit.matches) return;

        modale.animate({backgroundColor:OMBRE}, {...OUVERTURE, easing:'ease-out'});
        panneau.animate([{...depart, borderRadius:rayon, backgroundColor:fond}, {...arrivee, borderRadius:'26px', backgroundColor:FOND}], OUVERTURE);
        photo.animate([{...vignette, opacity:1}, {left:0, top:0, width:arrivee.width, height:arrivee.height, opacity:getComputedStyle(photo).opacity}],
            parseFloat(vignette.width) < parseFloat(depart.width) * .9 ? {...OUVERTURE, duration:400} : OUVERTURE); // La vignette de la liste remplit vite la carte.
        voile.animate({opacity:[0, 1]}, {...OUVERTURE, easing:'ease-out'});
        copie.animate({opacity:[1, 0]}, {duration:190, easing:'ease-out'});
        [contenu.firstElementChild, ...defile.children, contenu.querySelector('.fiche-pied')].forEach((element, rang) => element.animate(
            {opacity:[0, 1], transform:['translateX(-22px)', 'none']},
            {duration:420, delay:230 + rang * 55, easing:'cubic-bezier(.2,.8,.25,1)', fill:'backwards'}
        ));
    }

    async function fermer() {
        if (enFermeture || !modale.open) return;
        enFermeture = true;
        if (!mouvementReduit.matches) {
            // Repart de l’image affichée à cet instant, même pendant l’ouverture.
            const lire = (element, ...noms) => { const style = getComputedStyle(element); return Object.fromEntries(noms.map(nom => [nom, style[nom]])); };
            const maintenant = {
                fond:lire(modale, 'backgroundColor'),
                panneau:{...px(panneau.getBoundingClientRect()), ...lire(panneau, 'borderRadius', 'backgroundColor')},
                photo:lire(photo, 'left', 'top', 'width', 'height', 'opacity'),
                voile:lire(voile, 'opacity'), copie:lire(copie, 'opacity')
            };
            const textes = [contenu.firstElementChild, ...defile.children, contenu.querySelector('.fiche-pied')].map(element => [element, lire(element, 'opacity', 'transform')]);
            animees().forEach(animation => animation.cancel());
            const rester = {...FERMETURE, fill:'forwards'};
            textes.forEach(([element, etat]) => element.animate([etat, {opacity:0, transform:'translateX(-14px)'}], {duration:170, easing:'ease-out', fill:'forwards'}));
            modale.animate([maintenant.fond, {backgroundColor:OMBRE[0]}], rester);
            let retour;
            if (visible(carte)) {
                const style = getComputedStyle(carte);
                retour = panneau.animate([maintenant.panneau, {...px(carte.getBoundingClientRect()), borderRadius:style.borderRadius, backgroundColor:style.backgroundColor}], rester);
                photo.animate([maintenant.photo, {...cadrePhoto(), opacity:1}], rester);
                voile.animate([maintenant.voile, {opacity:0}], rester);
                copie.animate([maintenant.copie, {opacity:1}], {duration:260, delay:FERMETURE.duration - 260, easing:'ease-in', fill:'both'});
            } else {
                retour = panneau.animate({opacity:[1, 0]}, {duration:220, fill:'forwards'});
            }
            await retour.finished.catch(() => {});
        }
        modale.close();
    }

    // Remet tout en état, même si le navigateur ferme la fiche lui-même.
    modale.addEventListener('close', () => {
        if (carte) carte.style.visibility = '';
        animees().forEach(animation => animation.cancel());
        copie?.remove();
        copie = carte = null;
        enFermeture = false;
        bloquerPage(false);
        declencheur?.focus({preventScroll:true});
        declencheur = null;
    });
    modale.addEventListener('cancel', evenement => {
        evenement.preventDefault();
        fermer();
    });
    modale.addEventListener('click', evenement => {
        if (evenement.target === modale || evenement.target.closest('.fiche-modale-retour')) fermer();
    });
    addEventListener('resize', () => {
        if (modale.open && !enFermeture && visible(carte)) placer();
    });

    resultats.addEventListener('click', evenement => {
        const lien = evenement.target.closest('.event-details');
        const fiche = lien?.closest('.carte-resultat');
        if (!fiche?.querySelector('.fiche-modele') || evenement.button || evenement.ctrlKey || evenement.metaKey || evenement.shiftKey || evenement.altKey) return;
        evenement.preventDefault();
        if (!modale.open) ouvrir(fiche, lien);
    });
})();
