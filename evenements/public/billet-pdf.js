function chargerPhotoBillet(source) {
    return new Promise(resolve => {
        if (!source) return resolve(null);
        const photo = new Image();
        const delai = setTimeout(() => resolve(null), 3500);
        photo.crossOrigin = 'anonymous';
        photo.onload = () => { clearTimeout(delai); resolve(photo); };
        photo.onerror = () => { clearTimeout(delai); resolve(null); };
        photo.src = source;
    });
}

function imageBillet(donnees, photo) {
    const largeur = 1240;
    const hauteur = 1754;
    const canvas = document.createElement('canvas');
    canvas.width = largeur;
    canvas.height = hauteur;
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#F0EBE6';
    ctx.fillRect(0, 0, largeur, hauteur);
    const x = 65;
    const y = 47;
    const carte = 1110;
    const bas = 1707;
    const hero = 720;

    function rectangleArrondi(gauche, haut, largeur, hauteur, rayon, couleur) {
        ctx.fillStyle = couleur;
        ctx.beginPath();
        ctx.roundRect(gauche, haut, largeur, hauteur, rayon);
        ctx.fill();
    }

    function texte(contenu, gauche, hauteur, police, couleur, maximum = carte - 100) {
        ctx.font = police;
        ctx.fillStyle = couleur;
        ctx.fillText(contenu, gauche, hauteur, maximum);
    }

    ctx.save();
    ctx.beginPath();
    ctx.roundRect(x, y, carte, bas - y, 48);
    ctx.clip();
    ctx.fillStyle = '#26323A';
    ctx.fillRect(x, y, carte, hero);
    if (photo) {
        const source = Object.hasOwn(donnees, 'photoReference')
            ? [61, 153, 901, 271]
            : [0, 0, photo.naturalWidth, photo.naturalHeight];
        const [sx, sy, sw, sh] = source;
        const facteur = Math.max(carte / sw, hero / sh);
        const w = carte / facteur;
        const h = hero / facteur;
        ctx.drawImage(photo, sx + (sw - w) / 2, sy + (sh - h) / 2, w, h, x, y, carte, hero);
    }
    const ombre = ctx.createLinearGradient(0, y, 0, y + hero);
    ombre.addColorStop(0, '#26323A75');
    ombre.addColorStop(.45, '#26323A0d');
    ombre.addColorStop(1, '#26323Aec');
    ctx.fillStyle = ombre;
    ctx.fillRect(x, y, carte, hero);
    rectangleArrondi(121, 105, 62, 62, 24, '#E8623D');
    texte('P', 135, 153, 'bold 48px sans-serif', '#fff');
    texte('ParkShare', 206, 151, 'bold 53px sans-serif', '#fff');
    texte(donnees.titre, 119, 518, 'bold 91px Georgia', '#fff');
    texte(donnees.lieu || donnees.parking, 124, 594, '42px sans-serif', '#fff');
    texte(donnees.date, 124, 651, '40px sans-serif', '#fff');

    rectangleArrondi(x, 725, carte, bas - 725, 48, '#fff');
    ctx.restore();
    const centre = largeur / 2;
    ctx.fillStyle = '#F0EBE6';
    for (const bord of [x, x + carte]) {
        ctx.beginPath();
        ctx.arc(bord, 865, 27, 0, Math.PI * 2);
        ctx.fill();
    }
    rectangleArrondi(centre - 202, 782, 404, 76, 38, '#E3F1E8');
    ctx.textAlign = 'center';
    texte('✓  Confirmée', centre, 832, 'bold 42px sans-serif', '#2E7D4F');
    const placeUnique = donnees.places?.match(/^([^,]+) · ([A-Z][0-9]{2})$/u);
    if (placeUnique) {
        const [, niveau, place] = placeUnique;
        ctx.font = 'bold 88px sans-serif';
        const gauche = niveau + ' · ';
        const taille = ctx.measureText(gauche + place).width;
        ctx.textAlign = 'left';
        texte(gauche, centre - taille / 2, 1010, 'bold 88px sans-serif', '#26323A');
        texte(place, centre - taille / 2 + ctx.measureText(gauche).width, 1010, 'bold 88px sans-serif', '#E8623D');
    } else {
        const libelle = donnees.places || 'Parking réservé';
        ctx.textAlign = 'center';
        const textePlaces = libelle.split(', ');
        const lignes = [''];
        for (const valeur of textePlaces) {
            const dernier = lignes.at(-1);
            if (dernier.length + valeur.length > 74 && dernier) lignes.push(valeur);
            else lignes[lignes.length - 1] = dernier ? dernier + ', ' + valeur : valeur;
        }
        const pas = Math.min(44, 135 / lignes.length);
        lignes.forEach((ligne, index) => texte(ligne, centre, 916 + index * pas, 'bold ' + Math.min(36, pas) + 'px sans-serif', '#E8623D'));
    }

    const code = qrcode(0, 'M');
    code.addData(new URL(donnees.code, location.href).href);
    code.make();
    const modules = code.getModuleCount();
    const pixel = Math.floor(438 / (modules + 8));
    const cote = (modules + 8) * pixel;
    const qrX = Math.round(centre - cote / 2);
    const qrY = 1030;
    ctx.fillStyle = '#fff';
    ctx.fillRect(qrX, qrY, cote, cote);
    ctx.fillStyle = '#000';
    for (let ligne = 0; ligne < modules; ligne++) {
        for (let colonne = 0; colonne < modules; colonne++) {
            if (code.isDark(ligne, colonne)) ctx.fillRect(qrX + (colonne + 4) * pixel, qrY + (ligne + 4) * pixel, pixel, pixel);
        }
    }
    ctx.textAlign = 'center';
    const blocCodeY = qrY + cote + 9;
    rectangleArrondi(centre - 380, blocCodeY, 760, 88, 18, '#FFF4EF');
    texte('Code du billet', centre, blocCodeY + 32, 'bold 25px sans-serif', '#B03F1D');
    texte(donnees.referenceBillet, centre, blocCodeY + 67, 'bold 30px monospace', '#26323A', 714);
    texte('À présenter à l’entrée', centre, 1610, 'bold 31px sans-serif', '#26323A');
    texte(donnees.parking, centre, 1649, '25px sans-serif', '#55626B');
    if (donnees.consigne) texte(donnees.consigne, centre, 1680, '21px sans-serif', '#55626B');
    const jpeg = canvas.toDataURL('image/jpeg', .97).split(',')[1];
    return {largeur, hauteur, octets: Uint8Array.from(atob(jpeg), caractere => caractere.charCodeAt(0))};
}

function pdfBillet(donnees, photo) {
    const image = imageBillet(donnees, photo);
    const codePage = 'q\n595 0 0 842 0 0 cm\n/Carte Do\nQ\n';
    const objets = [
        ['<< /Type /Catalog /Pages 2 0 R >>'],
        ['<< /Type /Pages /Kids [3 0 R] /Count 1 >>'],
        ['<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /XObject << /Carte 4 0 R >> >> /Contents 5 0 R >>'],
        ['<< /Type /XObject /Subtype /Image /Width ' + image.largeur + ' /Height ' + image.hauteur
            + ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ' + image.octets.length + ' >>\nstream\n', image.octets, '\nendstream'],
        ['<< /Length ' + codePage.length + ' >>\nstream\n' + codePage + 'endstream'],
    ];
    const contenu = ['%PDF-1.4\n'];
    const offsets = [0];
    let longueur = contenu[0].length;
    objets.forEach((objet, index) => {
        offsets.push(longueur);
        const bloc = [(index + 1) + ' 0 obj\n', ...objet, '\nendobj\n'];
        contenu.push(...bloc);
        longueur += bloc.reduce((total, fragment) => total + fragment.length, 0);
    });
    contenu.push('xref\n0 6\n0000000000 65535 f \n');
    offsets.slice(1).forEach(offset => contenu.push(String(offset).padStart(10, '0') + ' 00000 n \n'));
    contenu.push('trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n' + longueur + '\n%%EOF\n');
    return new File(contenu, donnees.fichier || 'billet-parkshare.pdf', {type:'application/pdf'});
}

for (const bloc of document.querySelectorAll('[data-document-billet]')) {
    const telecharger = bloc.querySelector('[data-billet-pdf]');
    const partager = bloc.querySelector('[data-billet-partage]');
    const statut = bloc.querySelector('[data-billet-statut]');
    const photo = chargerPhotoBillet(bloc.dataset.photo);
    function sauvegarder(fichier) {
        const url = URL.createObjectURL(fichier);
        const lien = document.createElement('a');
        lien.href = url;
        lien.download = fichier.name;
        lien.click();
        setTimeout(() => URL.revokeObjectURL(url), 30000);
    }
    telecharger.hidden = false;
    telecharger.addEventListener('click', async () => {
        try {
            sauvegarder(pdfBillet(bloc.dataset, await photo));
            statut.textContent = '';
        } catch {
            statut.textContent = 'Impossible de créer le PDF. Réessayez.';
        }
    });
    partager.hidden = false;
    partager.addEventListener('click', async () => {
        try {
            const fichier = pdfBillet(bloc.dataset, await photo);
            if (navigator.share && navigator.canShare?.({files:[fichier]})) {
                await navigator.share({files:[fichier], title:'Billet ParkShare'});
            } else {
                sauvegarder(fichier);
                statut.textContent = 'PDF téléchargé. Vous pouvez maintenant l’envoyer.';
            }
        } catch (erreur) {
            if (erreur.name !== 'AbortError') statut.textContent = 'Partage indisponible. Vous pouvez télécharger le PDF.';
        }
    });
}

for (const bouton of document.querySelectorAll('[data-fermer-message]')) {
    bouton.hidden = false;
    bouton.addEventListener('click', () => {
        bouton.closest('.flash-reservations').hidden = true;
        document.querySelector('.page-mes-reservations h1')?.focus();
    });
}

for (const bouton of document.querySelectorAll('[data-copier-code-billet]')) {
    const encadre = bouton.closest('.billet-code');
    const code = encadre.querySelector('code');
    const statut = encadre.querySelector('[data-copie-billet-statut]');
    bouton.hidden = false;
    bouton.addEventListener('click', async () => {
        statut.textContent = '';
        try {
            await navigator.clipboard.writeText(code.textContent.trim());
            statut.textContent = 'Code copié';
        } catch {
            const selection = window.getSelection();
            const plage = document.createRange();
            plage.selectNodeContents(code);
            selection.removeAllRanges();
            selection.addRange(plage);
            try {
                if (!document.execCommand('copy')) throw new Error();
                selection.removeAllRanges();
                statut.textContent = 'Code copié';
            } catch {
                statut.textContent = 'Code sélectionné. Copiez-le avec Ctrl+C.';
            }
        }
    });
}
