(() => {
    const form = document.querySelector('form[data-controle="evenement"]');
    if (!form) return;
    const fields = form.elements;
    const checklist = document.querySelector('#verification-proposition');
    const photoSource = document.querySelector('#image-apercu');
    const photoPreview = form.querySelector('[data-apercu-photo]');
    const value = name => fields[name]?.value.trim() ?? '';
    const option = name => value(name) ? fields[name].selectedOptions[0]?.textContent.trim() : '';
    const dateLabel = date => date ? new Intl.DateTimeFormat('fr-TN', {dateStyle:'long', timeZone:'UTC'}).format(new Date(date + 'T12:00:00Z')) : '';
    const preview = (name, text) => {
        const element = form.querySelector('[data-apercu-' + name + ']');
        element.textContent = text;
        element.hidden = !text;
    };
    function renderPreview() {
        preview('titre', value('titre') || 'Titre de votre événement');
        preview('categorie', option('categorie'));
        preview('creneau', value('date') ? [dateLabel(value('date')), value('heure')].filter(Boolean).join(' · ') : '');
        preview('lieu', value('lieu'));
        preview('description', value('description'));
        preview('acces', option('public_evenement'));
        photoPreview.hidden = photoSource.hidden || !photoSource.getAttribute('src');
        if (!photoPreview.hidden && photoPreview.src !== photoSource.src) photoPreview.src = photoSource.src;
    }
    function focusField(name) {
        const field = fields[name];
        const panel = field.closest('details');
        if (panel) panel.open = true;
        field.focus();
    }
    function renderChecklist() {
        const start = value('date') + 'T' + value('heure');
        const end = value('date_fin') + 'T' + value('heure_fin');
        // Comme à l’enregistrement : une date passée reste possible pour un brouillon, un événement annulé ou une publication inchangée.
        const pastAllowed = ['brouillon', 'annule'].includes(value('statut')) || (value('statut') === 'publie' && start === form.dataset.debut);
        const endOptional = form.dataset.parkingObligatoire !== '1' && !value('parking_propose') && !value('date_fin') && !value('heure_fin');
        const hasSchedule = !!value('date') && !!value('heure') && (endOptional || (!!value('date_fin') && !!value('heure_fin') && end > start))
            && (pastAllowed || new Date(start + '+01:00').getTime() > Date.now());
        const parkingOptional = form.dataset.parkingObligatoire !== '1' && !value('parking_propose');
        const checks = [
            [!!value('titre'), 'Titre', 'titre'],
            [!!value('lieu') && !!value('localite_id'), 'Lieu sélectionné', 'lieu'],
            [hasSchedule, pastAllowed ? 'Créneau avec une fin après le début' : 'Créneau futur avec une fin après le début', !value('date') ? 'date' : !value('heure') ? 'heure' : !value('date_fin') ? 'date_fin' : 'heure_fin'],
            [parkingOptional || !!value('parking_propose') && !fields.parking_propose.selectedOptions[0]?.disabled, 'Parking disponible à sélectionner', 'parking_propose']
        ];
        checklist.replaceChildren(...checks.map(([ok, label, name]) => {
            const li = document.createElement('li');
            if (ok) {
                li.textContent = '✓ ' + (name !== 'parking_propose' ? label : parkingOptional ? 'Parking facultatif' : 'Parking sélectionné');
            } else {
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = 'À vérifier · ' + label;
                button.addEventListener('click', () => focusField(name));
                li.append(button);
            }
            return li;
        }));
    }
    function renderForm() {
        renderPreview();
        renderChecklist();
    }
    form.addEventListener('input', renderForm);
    form.addEventListener('change', renderForm);
    new MutationObserver(renderPreview).observe(photoSource, {attributes:true, attributeFilter:['src','hidden']});
    new MutationObserver(renderChecklist).observe(fields.parking_propose, {childList:true});
    renderForm();

    const token = fields.jeton.value;
    const section = form.querySelector('.proposition-description');
    const toolbar = document.createElement('div');
    toolbar.className = 'proposition-retouches';
    const output = document.createElement('output');
    output.setAttribute('aria-live','polite');
    for (const [label, mode, source, target] of [
        ['Améliorer le titre', 'titre', 'titre', 'titre'],
        ['Raccourcir la description', 'court', 'description', 'description']
    ]) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'secondaire';
        button.textContent = label;
        button.addEventListener('click', async () => {
            const original = value(source);
            if (!original) {
                output.textContent = 'Remplissez d’abord le champ à retoucher.';
                focusField(source);
                return;
            }
            for (const item of toolbar.querySelectorAll('button')) item.disabled = true;
            output.textContent = 'L’assistant prépare une suggestion…';
            try {
                const response = await fetch('assistant.php', {method:'POST', body:new URLSearchParams({mode, texte:original, jeton:token})});
                const data = await response.json();
                if (!response.ok) throw new Error(data.error || 'Retouche indisponible.');
                if (mode === 'titre') {
                    const heading = document.createElement('strong');
                    heading.textContent = 'Choisissez un nouveau titre';
                    const choices = document.createElement('div');
                    choices.className = 'proposition-retouches';
                    for (const title of data.titres) {
                        const choice = document.createElement('button');
                        choice.type = 'button';
                        choice.className = 'secondaire';
                        choice.textContent = title;
                        choice.addEventListener('click', () => {
                            fields.titre.value = title;
                            fields.titre.dispatchEvent(new Event('input', {bubbles:true}));
                            output.textContent = 'Titre sélectionné.';
                            focusField('titre');
                        });
                        choices.append(choice);
                    }
                    output.replaceChildren(heading, choices);
                    return;
                }
                const suggestion = document.createElement('p');
                suggestion.textContent = data.texte;
                suggestion.dir = 'auto';
                const apply = document.createElement('button');
                apply.type = 'button';
                apply.textContent = 'Appliquer la suggestion';
                apply.addEventListener('click', () => {
                    fields[target].value = data.texte;
                    fields[target].dispatchEvent(new Event('input', {bubbles:true}));
                    output.textContent = 'Suggestion appliquée.';
                    focusField(target);
                });
                output.replaceChildren(suggestion, apply);
            } catch (error) {
                output.textContent = error.message;
            } finally {
                for (const item of toolbar.querySelectorAll('button')) item.disabled = false;
            }
        });
        toolbar.append(button);
    }
    section.append(toolbar, output);
})();
