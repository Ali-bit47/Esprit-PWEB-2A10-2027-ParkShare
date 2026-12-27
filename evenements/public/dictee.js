// Dictée : la voix remplit la zone de texte de l'assistant, puis l'analyse part toute seule.
function brancherDictee(box) {

    const zone = box.querySelector('[data-dictee]');
    if (!zone || zone.dataset.pret) return;
    zone.dataset.pret = '1';
    const form = box.querySelector('form');
    const text = box.querySelector('textarea');
    const submit = box.querySelector('[type=submit]');
    const micro = zone.querySelector('button');
    const libelle = micro.querySelector('span');
    const langue = zone.querySelector('select');
    const etat = zone.querySelector('[role=status]');
    const Reconnaissance = window.SpeechRecognition || window.webkitSpeechRecognition;
    const ATTENTE_DEBUT = 10000;
    const ATTENTE_PAUSE = Number(zone.dataset.pause) || 5000;
    const interrompue = 'La dictée s’est interrompue. Réessayez ou écrivez votre texte.';
    const erreurs = {
        'not-allowed': 'Le micro est bloqué. Autorisez-le dans les réglages du navigateur pour ce site, puis réessayez.',
        'service-not-allowed': 'La dictée est désactivée dans ce navigateur. Écrivez votre texte ou essayez Chrome, Edge ou Safari.',
        'audio-capture': 'Aucun micro détecté. Branchez-en un, puis réessayez.',
        'network': 'Le service vocal du navigateur est injoignable. Vérifiez votre connexion, ou ouvrez cette page dans Chrome, Edge ou Safari.',
        'language-not-supported': 'Cette langue n’est pas disponible dans ce navigateur. Choisissez-en une autre.'
    };
    let ecoute = null;      // reconnaissance en cours
    let actif = false;      // l'utilisateur n'a pas encore terminé
    let demarree = false;   // le micro s'est vraiment ouvert
    let entendu = false;
    let probleme = '';
    let minuteur;

    function afficher() {
        zone.classList.toggle('ps-ecoute', !!ecoute);
        libelle.textContent = ecoute ? 'Terminer' : 'Dicter';
        text.readOnly = !!ecoute;
    }
    function patienter(duree) {
        clearTimeout(minuteur);
        minuteur = setTimeout(terminer, duree);
    }
    function demarrer() {
        if (ecoute || submit.disabled) return;
        // Opera annonce la dictée mais n'a pas de service vocal : elle échoue toujours.
        if (!Reconnaissance || /\bOPR\//.test(navigator.userAgent)) {
            etat.textContent = 'La dictée ne fonctionne pas dans ce navigateur. Ouvrez cette page dans Chrome, Edge ou Safari, ou écrivez votre texte.';
            return;
        }
        if (!window.isSecureContext) {
            etat.textContent = 'Le micro ne fonctionne que sur une adresse sécurisée (https). Écrivez votre texte.';
            return;
        }
        actif = true;
        demarree = false;
        entendu = false;
        probleme = '';
        etat.textContent = 'Autorisez le micro si le navigateur le demande.';
        lancer();
    }
    function lancer() {
        const r = ecoute = new Reconnaissance();
        const debut = text.value.trim();
        r.lang = langue.value;
        r.interimResults = true;
        // Sous Android, le mode continu répète les mots : on enchaîne des écoutes courtes.
        r.continuous = !/Android/i.test(navigator.userAgent);
        let lancee = false;
        r.onstart = () => {
            lancee = demarree = true;
            if (ecoute !== r || !actif) return;
            etat.textContent = 'Je vous écoute… Faites une pause ou appuyez sur Terminer quand vous avez fini.';
            if (!entendu) patienter(ATTENTE_DEBUT);
        };
        r.onresult = event => {
            if (ecoute !== r) return;
            const dit = [...event.results].map(resultat => resultat[0].transcript.trim()).filter(Boolean).join(' ');
            if (!dit) return;
            entendu = true;
            text.value = (debut ? debut + ' ' : '').concat(dit).slice(0, text.maxLength);
            text.dispatchEvent(new Event('input', {bubbles:true}));
            text.scrollTop = text.scrollHeight;
            if (!actif) return;
            if (text.value.length >= text.maxLength) terminer();
            else patienter(ATTENTE_PAUSE);
        };
        r.onerror = event => {
            if (ecoute !== r || event.error === 'no-speech') return;
            actif = false;
            probleme = erreurs[event.error] || interrompue;
        };
        r.onend = () => {
            if (ecoute === r && actif && !lancee) {
                actif = false;
                probleme = interrompue;
            }
            finir(r);
        };
        afficher();
        try {
            r.start();
        } catch {
            actif = false;
            probleme = interrompue;
            finir(r);
        }
    }
    function terminer() {
        if (!ecoute || !actif) return;
        actif = false;
        clearTimeout(minuteur);
        etat.textContent = 'Transcription en cours…';
        const r = ecoute;
        r.stop();
        // Certains navigateurs n'annoncent pas toujours la fin de l'écoute.
        setTimeout(() => finir(r), 3000);
    }
    function finir(r) {
        if (ecoute !== r) return;
        // Le navigateur coupe parfois l'écoute de lui-même, ou la langue vient de changer.
        if (actif) return lancer();
        ecoute = null;
        clearTimeout(minuteur);
        r.abort();
        afficher();
        etat.textContent = probleme || (entendu ? '' : demarree
            ? 'Je n’ai rien entendu. Vérifiez votre micro et réessayez.'
            : 'Le micro ne s’est pas ouvert. Acceptez la demande du navigateur, à côté de l’adresse de la page, puis réessayez.');
        if (probleme || !entendu) return;
        form.dataset.voix = '1';
        form.requestSubmit();
    }
    function annuler() {
        const r = ecoute;
        ecoute = null;
        actif = false;
        clearTimeout(minuteur);
        r?.abort();
        etat.textContent = '';
        afficher();
    }

    try {
        const choix = localStorage.getItem('parkshare-langue-dictee');
        if ([...langue.options].some(option => option.value === choix)) langue.value = choix;
    } catch {}
    langue.addEventListener('change', () => {
        try { localStorage.setItem('parkshare-langue-dictee', langue.value); } catch {}
        if (actif) ecoute?.stop();
    });
    micro.addEventListener('click', () => ecoute ? terminer() : demarrer());
    box.addEventListener('close', annuler);
    // « Préparer le brouillon » pendant l'écoute : on attend les derniers mots avant d'analyser.
    box.addEventListener('submit', event => {
        if (!ecoute) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        terminer();
    }, true);
    const raccourci = box.id === 'ps-helper' ? document.querySelector('[data-dicter]') : null;
    raccourci?.addEventListener('click', () => {
        document.querySelector('[data-open-helper]').click();
        micro.focus();
        demarrer();
    });
    zone.hidden = false;
    if (raccourci) raccourci.hidden = false;
}
document.querySelectorAll('#ps-helper, #ps-chat').forEach(brancherDictee);
