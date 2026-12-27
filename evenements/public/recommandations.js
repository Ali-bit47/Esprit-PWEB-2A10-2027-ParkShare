// « Recommandations » : l'assistant classe les événements selon les centres d'intérêt du compte et ses réservations.
(() => {
    const bouton = document.querySelector('#explorer-reco');
    const recherche = document.querySelector('#recherche-evenements');
    const resultats = document.querySelector('#resultats-evenements');
    if (!bouton || !recherche || !resultats) return;
    const libelle = bouton.querySelector('span');
    const etat = document.querySelector('#explorer-reco-etat');
    const gouts = document.querySelector('#explorer-gouts');
    const cases = [...gouts.querySelectorAll('[type=checkbox]')];
    const champ = recherche.elements.reco;

    const dire = message => { etat.textContent = message; etat.hidden = !message; };
    const marquer = () => bouton.setAttribute('aria-pressed', String(champ.value === '1'));
    function ouvrirGouts(ouvert) {
        gouts.hidden = !ouvert;
        if (ouvert) cases[0].focus();
    }
    function quitter() {
        champ.value = '';
        marquer();
        ouvrirGouts(false);
        dire('');
    }
    function favoris() {
        try {
            const ids = JSON.parse(localStorage.getItem('parkshare-favoris:' + recherche.dataset.compte) || '[]');
            return Array.isArray(ids) ? ids.filter(id => /^\d{1,9}$/.test(id)).slice(-80).join(',') : '';
        } catch { return ''; }
    }

    async function demander(enregistrer = false) {
        if (bouton.disabled) return;
        const envoi = enregistrer ? new URLSearchParams(new FormData(gouts)) : new URLSearchParams();
        if (enregistrer) envoi.set('enregistrer', '1');
        envoi.set('jeton', gouts.dataset.jeton);
        envoi.set('favoris', favoris());
        bouton.disabled = true;
        bouton.classList.add('en-cours');
        libelle.textContent = 'Je cherche pour vous…';
        dire('');
        try {
            const reponse = await fetch('recommandations.php', {method: 'POST', body: envoi});
            const donnees = await reponse.json();
            if (donnees.connexion) return location.assign(donnees.connexion);
            if (!reponse.ok) throw new Error(donnees.error);
            if (donnees.manque) {
                dire('Choisissez d’abord ce que vous aimez. Ensuite, vos recommandations s’afficheront directement.');
                return ouvrirGouts(true);
            }
            if (!donnees.nombre) return dire('Aucun nouvel événement à vous proposer pour le moment.');
            // Les recommandations portent sur tous les événements : un ancien filtre en cacherait une partie.
            const filtres = [...new FormData(recherche)].some(([nom, valeur]) => valeur && !['page', 'reco'].includes(nom) && !(nom === 'entree' && valeur === '0'));
            if (filtres) return location.assign('?page=evenements&reco=1');
            champ.value = '1';
            ouvrirGouts(false);
            recherche.requestSubmit();
        } catch (erreur) {
            dire(erreur instanceof TypeError || erreur instanceof SyntaxError || !erreur.message ? 'Les recommandations sont indisponibles. Réessayez.' : erreur.message);
        } finally {
            bouton.disabled = false;
            bouton.classList.remove('en-cours');
            libelle.textContent = 'Recommandations';
            marquer();
        }
    }

    bouton.addEventListener('click', () => {
        if (champ.value !== '1') return demander();
        quitter();
        recherche.requestSubmit();
    });
    gouts.addEventListener('submit', evenement => {
        evenement.preventDefault();
        if (!cases.some(choix => choix.checked) && !gouts.elements.gouts.value.trim()) return dire('Choisissez au moins un type d’événement.');
        demander(true);
    });
    gouts.querySelector('[data-gouts-fermer]').addEventListener('click', () => {
        ouvrirGouts(false);
        dire('');
        bouton.focus();
    });
    resultats.addEventListener('click', evenement => {
        if (evenement.target.closest('[data-gouts-ouvrir]')) ouvrirGouts(true);
    });
    // Une recherche par mot ou « Mes favoris » porte sur tous les événements, pas seulement sur les recommandations.
    recherche.addEventListener('input', evenement => { if (evenement.target.name === 'q' && champ.value) quitter(); });
    document.querySelector('#explorer-favoris')?.addEventListener('click', () => { if (champ.value) quitter(); });

    // Les centres d’intérêt prennent la place de la fiche : choisir un événement ou un filtre les referme.
    const refermer = () => { if (!gouts.hidden) { ouvrirGouts(false); dire(''); } };
    ['input', 'submit'].forEach(type => recherche.addEventListener(type, refermer));
    ['#explorer-jours', '#explorer-vue-liste'].forEach(cible => document.querySelector(cible).addEventListener('click', refermer, true));
    resultats.addEventListener('explorer:selectionner', refermer, true);

    marquer();
    bouton.hidden = false;
})();
