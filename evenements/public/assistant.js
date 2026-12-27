(() => {
    const box = document.querySelector('#ps-helper');
    if (!box) return;
    const form = box.querySelector('form');
    const text = box.querySelector('textarea');
    const output = box.querySelector('output');
    const titles = box.querySelector('#ps-titles');
    const submit = box.querySelector('[type=submit]');
    const webPhoto = document.querySelector('#ps-photo-web');
    const creating = box.dataset.mode === 'creation';
    const fields = creating ? document.querySelector('form.evenement-form').elements : null;
    const contextKeys = ['titre','categorie','lieu','date','heure','date_fin','heure_fin','description','organisateur_public','public_evenement'];
    let draft, title, request;
    document.querySelector('[data-open-helper]').onclick = () => {
        text.oninput();
        box.showModal();
        text.focus();
    };
    box.querySelector('.ps-close').onclick = () => box.close();
    box.onclose = () => request?.abort();
    text.oninput = () => {
        draft = null;
        output.textContent = '';
        titles.replaceChildren();
        webPhoto?.replaceChildren();
        submit.textContent = creating ? 'Préparer le brouillon →' : 'Rechercher →';
    };
    async function apply(d) {
        if (!creating) {
            const params = new URLSearchParams({page:'evenements'});
            for (const k of ['categorie','lieu','q','periode','places','parking','entree']) if (d[k]) params.set(k,d[k]);
            if (d.evenements) params.set('selection',d.evenements.map(e => e.id).join(','));
            if (d.date) params.set('jour',d.date);
            if (d.lieu === 'Grand Tunis') { params.delete('lieu'); params.set('gouvernorat','grand-tunis'); }
            location.assign('index.php?' + params);
            return;
        }
        for (const [key,value] of Object.entries({titre:title,categorie:d.categorie,date:d.date,heure:d.heure,date_fin:d.date_fin,heure_fin:d.heure_fin,
            description:d.description,organisateur_public:d.organisateur_public,public_evenement:d.public_evenement})) {
            if (!value || !fields[key] || (key !== 'titre' && fields[key].value.trim())) continue;
            fields[key].value = value;
            fields[key].dispatchEvent(new Event('change',{bubbles:true}));
        }
        if (d.photo_web && !fields.image_fichier.files.length && !fields.image_url.value.trim()) {
            fields.image_url.value = d.photo_web.url;
            fields.image_url.dispatchEvent(new Event('input', {bubbles:true}));
            fields.credit_photo.value = JSON.stringify(d.photo_web);
            fields.credit_photo.dispatchEvent(new Event('change', {bubbles:true}));
        }
        if (d.lieu && !fields.lieu.value.trim()) {
            const town = catalogueLocalites.find(v => v.noms.includes(normaliserLieu(d.lieu)));
            if (town) {
                await choisirLocalite(town);
                if (villeCliquee === town) {
                    const options = [...fields.parking_propose.options].filter(o => o.value && !o.disabled);
                    const choice = options.find(o => !d.parking || normaliserLieu(o.text).includes(d.parking));
                    fields.parking_propose.value = choice?.value || '';
                    fields.parking_propose.dispatchEvent(new Event('change',{bubbles:true}));
                }
            } else {
                fields.lieu.value=d.lieu;
                fields.lieu.dispatchEvent(new Event('input',{bubbles:true}));
            }
        }
        box.close();
        fields.titre.focus();
    }
    form.onsubmit = async event => {
        event.preventDefault();
        if (submit.disabled) return;
        submit.disabled = text.readOnly = true;
        try {
            if (draft) return await apply(draft);
            output.textContent='Analyse en cours…';
            request = new AbortController();
            const body = new URLSearchParams({texte:text.value,jeton:box.dataset.token,mode:box.dataset.mode});
            if (creating) {
                const contexte = Object.fromEntries(contextKeys.map(key => [key, fields[key]?.value.trim() || '']));
                const parking = fields.parking_propose?.selectedOptions[0];
                if (parking?.value) contexte.parking = parking.textContent.trim();
                body.set('contexte', JSON.stringify(contexte));
                if (!fields.image_fichier.files.length && !fields.image_url.value.trim()) body.set('photo', '1');
            }
            const response = await fetch('assistant.php',{method:'POST',signal:request.signal,
                body});
            const d = await response.json();
            if (d.error) {output.textContent=d.error;return;}
            if (d.evenements && !d.evenements.length) {
                output.textContent = 'Aucun événement à venir ne correspond à cette recherche. Essayez avec d’autres mots.';
                return;
            }
            // Avec un lieu, une date ou un parking, la liste affichée ensuite sera plus courte : seul le sujet est annoncé.
            const autresFiltres = d.lieu || d.date || d.periode || d.places || d.parking;
            const trouves = d.evenements && (autresFiltres ? d.sujet
                : d.evenements.slice(0,3).map(e => e.titre).join(', ') + (d.evenements.length > 3 ? ' + ' + (d.evenements.length - 3) + ' autre(s)' : ''));
            const summary = [trouves,d.q,({musique:'Concert',sport:'Sport',mariage:'Mariage',autre:'Autre'})[d.categorie],d.lieu,d.date,d.periode && 'Ce week-end',creating && d.heure,d.date_fin && creating && d.date_fin!==d.date && d.date_fin,creating && d.heure_fin,creating && ({'tout-public':'Tout public',enfants:'Enfants',adultes:'Adultes'})[d.public_evenement],d.parking,d.places && d.places+' place(s) côte à côte',d.entree && 'Côté entrée'].filter(Boolean);
            if (!summary.length) {output.textContent='Précisez la ville, la catégorie ou le nombre de places.';return;}
            output.textContent = d.source + ' · ' + summary.join(' · ');
            if (creating) {
                if (!fields.image_fichier.files.length && !fields.image_url.value.trim()) {
                    if (d.photo_web) {
                        const photo = document.createElement('img');
                        photo.src = d.photo_web.url;
                        photo.alt = 'Photo proposée · ' + d.photo_web.sujet;
                        const credit = document.createElement('a');
                        credit.href = d.photo_web.source;
                        credit.target = '_blank';
                        credit.rel = 'noopener noreferrer';
                        credit.textContent = [d.photo_web.auteur || 'Wikimedia Commons', d.photo_web.licence].join(' · ');
                        photo.addEventListener('error', () => {
                            d.photo_web = null;
                            webPhoto.textContent = 'La photo trouvée ne peut pas être affichée. Vous pouvez continuer et en ajouter une.';
                        }, {once:true});
                        webPhoto.replaceChildren(photo, credit);
                    } else {
                        output.textContent += '\n\nAucune photo réutilisable trouvée pour ce sujet. Vous pouvez ajouter la vôtre.';
                    }
                }
                for (const [key,label] of [['description','À propos'],['organisateur_public','Organisé par']]) {
                    if (d[key]) output.textContent += '\n\n' + label + ' · ' + d[key];
                }
            }
            if (creating) {
                const choices = [...new Set([fields.titre.value.trim(), ...d.titres].filter(Boolean))];
                title=choices[0];
                for (const item of choices) {
                    const btn=document.createElement('button');
                    btn.type='button';btn.textContent=item;
                    btn.setAttribute('aria-pressed',String(item===title));
                    btn.onclick=()=>{title=item;for (const b of titles.children) b.setAttribute('aria-pressed',String(b===btn));};
                    titles.append(btn);
                }
            }
            draft=d;
            submit.textContent=creating?'Remplir le formulaire →':'Afficher les résultats →';
        } catch (e) {
            if (e.name!=='AbortError') output.textContent='Assistant indisponible. Réessayez ou continuez manuellement.';
        } finally { submit.disabled = text.readOnly = false; }
    };
})();
