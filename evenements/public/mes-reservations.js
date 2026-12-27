// Mes réservations et Mes propositions. « Annuler » d’un formulaire revient en arrière ; une annulation passe toujours par une confirmation.
(() => {
    const retours = document.querySelectorAll('[data-retour-etape]');
    const internes = ['reservations', 'changer-places', 'calendrier'];
    let precedente = null;
    try {
        const url = new URL(document.referrer);
        if (url.origin === location.origin && url.pathname.startsWith(location.pathname.replace(/[^/]*$/, ''))) precedente = url;
    } catch { /* Page ouverte directement : le lien mène aux événements. */ }
    try {
        // Après une modification, la page précédente est celle-ci : on garde celle d’avant.
        if (precedente && !internes.includes(precedente.searchParams.get('page'))) sessionStorage.setItem('parkshare-retour', precedente.href);
        const adresse = precedente && sessionStorage.getItem('parkshare-retour');
        if (adresse) retours.forEach(lien => { lien.href = adresse; });
    } catch { /* Sans stockage, le lien mène aux événements. */ }

    for (const bouton of document.querySelectorAll('[data-fermer-coordonnees]')) {
        bouton.addEventListener('click', () => {
            const details = bouton.closest('details');
            details.open = false;
            details.querySelector('summary').focus();
        });
    }

    for (const bouton of document.querySelectorAll('[data-liberer]')) {
        const dialogue = document.getElementById(bouton.dataset.liberer);
        bouton.addEventListener('click', () => dialogue.showModal());
        dialogue.addEventListener('click', evenement => { if (evenement.target === dialogue) dialogue.close(); });
        dialogue.querySelector('[data-confirmer-liberer]').addEventListener('submit', evenement => {
            const confirmer = evenement.target.querySelector('button');
            if (confirmer.hasAttribute('aria-disabled')) return evenement.preventDefault();
            confirmer.setAttribute('aria-disabled', 'true');
            confirmer.textContent = 'Un instant…';
        });
    }

    // Retirer une archive sans recharger la page. En cas de souci, le formulaire part normalement.
    for (const formulaire of document.querySelectorAll('.archive-retirer')) {
        formulaire.addEventListener('submit', async evenement => {
            evenement.preventDefault();
            const ligne = formulaire.closest('.archive-ligne');
            const bouton = formulaire.querySelector('button');
            if (bouton.disabled) return;
            bouton.disabled = true;
            try {
                const reponse = await fetch(location.pathname, {method:'POST', body:new FormData(formulaire)});
                const page = new DOMParser().parseFromString(await reponse.text(), 'text/html');
                const remettre = page.querySelector('.flash-reservations.confirmee [data-remettre]');
                if (!reponse.ok || !remettre) throw new Error();
                if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    ligne.style.overflow = 'hidden';
                    await ligne.animate({opacity:[1, 0], transform:['none', 'translateX(28px)'], height:[ligne.offsetHeight + 'px', '56px']}, {duration:260, easing:'ease-out'}).finished;
                }
                const avis = document.createElement('div');
                avis.className = 'archive-avis';
                const texte = document.createElement('span');
                texte.setAttribute('role', 'status');
                avis.append(texte, document.importNode(remettre, true));
                ligne.replaceWith(avis);
                texte.textContent = '« ' + ligne.dataset.archive + ' » ne s’affiche plus dans vos archives.';
                avis.querySelector('button').focus({preventScroll:true});
                const nombre = document.querySelectorAll('.archive-ligne').length;
                const compteur = document.querySelector('[data-nombre-archives]');
                compteur.textContent = nombre;
                compteur.hidden = !nombre;
            } catch {
                bouton.disabled = false;
                formulaire.submit();
            }
        });
    }

    // Plusieurs places : un bouton ouvre tous les billets. Les liens « Voir mes billets » les ouvrent directement.
    for (const bouton of document.querySelectorAll('[data-voir-billets]')) {
        const dialogue = document.getElementById(bouton.dataset.voirBillets);
        bouton.addEventListener('click', () => dialogue.showModal());
        dialogue.addEventListener('click', evenement => { if (evenement.target === dialogue) dialogue.close(); });
    }
    const adresse = new URL(location.href);
    if (adresse.searchParams.has('ouvrir')) {
        document.querySelector('#billet-' + Number(adresse.searchParams.get('billet')) + ' [data-voir-billets]')?.click();
        adresse.searchParams.delete('ouvrir');
        history.replaceState(history.state, '', adresse);
    }

    const grand = document.querySelector('#billet-en-grand');
    for (const bouton of document.querySelectorAll('[data-agrandir-billet]')) {
        const billet = bouton.closest('.reservation-billet');
        const ouvrir = () => {
            grand.querySelector('[data-grand-qr]').replaceChildren(billet.querySelector('.qr-billet img').cloneNode());
            for (const nom of ['titre', 'places']) grand.querySelector('[data-grand-' + nom + ']').textContent = billet.querySelector('[data-billet-' + nom + ']')?.textContent ?? '';
            grand.showModal();
        };
        bouton.hidden = false;
        bouton.addEventListener('click', ouvrir);
        billet.querySelector('.qr-billet').addEventListener('click', ouvrir);
    }
    grand?.addEventListener('click', evenement => { if (evenement.target === grand) grand.close(); });
})();
