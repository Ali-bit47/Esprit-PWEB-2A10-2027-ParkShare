// Les gros mots deviennent des étoiles pendant la saisie. Le serveur refait le même contrôle à l'envoi.
(() => {
    const adresse = document.currentScript.dataset.motif;
    const champs = 'textarea, input:not([type]), input[type=text], input[type=search]';
    const exclus = /password|jeton|token|mail|telephone|url|lien|billet/i;
    let motifs = [];

    const concerne = champ => champ instanceof Element && champ.matches(champs) && !champ.readOnly
        && !exclus.test(champ.name) && !exclus.test(champ.id) && !/password/.test(champ.autocomplete);
    const recherche = champ => champ.name === 'q' || champ.type === 'search' || !!champ.closest('#recherche-evenements');

    // Le mot en cours de frappe attend l'espace ou la sortie du champ : « con » peut devenir « concert ».
    function moderer(champ, enCours) {
        if (!motifs.length || !concerne(champ)) return false;
        const valeur = champ.value;
        let debut = -1;
        let fin = -1;
        if (enCours && document.activeElement === champ && champ.selectionEnd !== null) {
            debut = valeur.slice(0, champ.selectionEnd).search(/\S*$/);
            fin = champ.selectionEnd + valeur.slice(champ.selectionEnd).search(/\s|$/);
        }
        const trouves = motifs.flatMap(motif => [...valeur.matchAll(motif)]).filter(m => !m[1] && (m[0].match(/\p{L}/gu)?.length ?? 0) > 1
            && !(debut >= 0 && m.index < fin && m.index + m[0].length > debut));
        for (const m of trouves) {
            const etoiles = m[0].replace(/\S/g, '*');
            champ.setRangeText(etoiles, m.index, m.index + m[0].length, 'preserve');
        }
        return trouves.length > 0;
    }

    // En phase de capture, le brouillon, l'aperçu et l'assistant ne voient que le texte déjà corrigé.
    document.addEventListener('input', evenement => moderer(evenement.target, true), true);
    document.addEventListener('focusout', evenement => {
        const champ = evenement.target;
        // Une recherche en cours garde ses résultats.
        if (moderer(champ, false) && !recherche(champ)) champ.dispatchEvent(new Event('input', {bubbles: true}));
    }, true);
    document.addEventListener('submit', evenement => {
        for (const champ of evenement.target.elements ?? []) moderer(champ, false);
    }, true);

    fetch(adresse).then(reponse => reponse.json()).then(donnees => {
        motifs = donnees.motifs.map(motif => new RegExp(motif, 'giu'));
        document.querySelectorAll(champs).forEach(champ => moderer(champ, true));
    }).catch(() => { /* Le serveur masque de toute façon les mots à l'envoi. */ });
})();
