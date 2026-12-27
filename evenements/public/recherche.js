const recherche = document.querySelector('#recherche-evenements');
const resultats = document.querySelector('#resultats-evenements');

if (recherche && resultats) {
    let attente;
    let requeteEnCours;

    async function actualiser() {
        const params = new URLSearchParams(new FormData(recherche));
        for (const [nom, valeur] of params) {
            if (valeur === '') params.delete(nom);
        }
        const url = new URL('index.php', location.href);
        url.search = params.toString();

        requeteEnCours?.abort();
        const requete = new AbortController();
        requeteEnCours = requete;
        resultats.setAttribute('aria-busy', 'true');
        try {
            const reponse = await fetch(url, {signal: requete.signal});
            if (!reponse.ok) throw new Error('Recherche indisponible');
            const page = new DOMParser().parseFromString(await reponse.text(), 'text/html');
            const contenu = page.querySelector('#resultats-evenements');
            if (!contenu) throw new Error('Résultats indisponibles');
            if (requete.signal.aborted) return;
            resultats.replaceChildren(...contenu.childNodes);
            history.replaceState(null, '', url);
        } catch (erreur) {
            if (!requete.signal.aborted) location.assign(url);
        } finally {
            if (requeteEnCours === requete) resultats.removeAttribute('aria-busy');
        }
    }

    function planifier(delai) {
        clearTimeout(attente);
        requeteEnCours?.abort();
        attente = setTimeout(actualiser, delai);
    }

    // Un nouveau mot ou une nouvelle catégorie remplace le choix de la recherche IA.
    function quitterSelection() {
        if (!recherche.elements.selection?.value) return;
        recherche.elements.selection.value = '';
        document.querySelector('#effacer-selection')?.remove();
    }
    document.querySelectorAll('[data-categorie-filtre]').forEach(bouton => bouton.addEventListener('click', quitterSelection));

    recherche.addEventListener('input', (event) => {
        if (event.target.name === 'q') quitterSelection();
        if (['q', 'lieu'].includes(event.target.name)) planifier(200);
    });
    recherche.addEventListener('change', (event) => {
        if (event.target.name !== 'q') planifier(0);
    });
    recherche.addEventListener('submit', (event) => {
        event.preventDefault();
        planifier(0);
    });
}
