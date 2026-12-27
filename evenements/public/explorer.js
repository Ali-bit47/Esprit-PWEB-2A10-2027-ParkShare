(() => {
    const results = document.querySelector('#resultats-evenements');
    const form = document.querySelector('#recherche-evenements');
    const calendar = document.querySelector('.explorer-calendrier');
    const arrows = document.querySelectorAll('[data-evenement]');
    const liste = document.querySelector('#explorer-vue-liste');
    const categorie = form.elements.categorie;
    const boutonsCategories = document.querySelectorAll('[data-categorie-filtre]');
    const partage = document.querySelector('#explorer-message-partage');
    let vueListe = false;
    boutonsCategories.forEach(button => button.addEventListener('click', () => {
        categorie.value = button.dataset.categorieFiltre;
        boutonsCategories.forEach(option => option.setAttribute('aria-pressed', String(option === button)));
        form.requestSubmit();
    }));
    liste.addEventListener('click', () => {
        vueListe = !vueListe;
        liste.setAttribute('aria-pressed', String(vueListe));
        liste.textContent = vueListe ? 'Voir le carousel' : 'Voir la liste';
        results.classList.toggle('explorer-liste-compacte', vueListe);
        showCard();
    });
    results.addEventListener('click', async event => {
        const bouton = event.target.closest('[data-partager]');
        if (!bouton) return;
        const url = new URL(bouton.closest('[data-detail]').dataset.detail, location.href);
        try {
            await navigator.clipboard.writeText(url.href);
            partage.hidden = false;
            partage.textContent = 'Lien de l’événement copié.';
        } catch {
            window.prompt('Copiez le lien de l’événement', url.href);
        }
    });
    const selectedDay = form.elements.jour;
    const weekend = document.querySelector('#explorer-weekend');
    const favoriteFilter = document.querySelector('#explorer-favoris');
    const favoriteField = form.elements.favoris;
    const storageKey = 'parkshare-favoris:' + form.dataset.profil;
    let favoriteIds = new Set();
    try {
        const stored = JSON.parse(localStorage.getItem(storageKey) ?? '[]');
        if (Array.isArray(stored)) favoriteIds = new Set(stored.filter(id => typeof id === 'string' && /^\d+$/.test(id)));
    } catch {
        // Keep favorites available for the current page if storage is blocked.
    }
    const favoriteValue = () => [...favoriteIds].join(',') || 'aucun';
    function refreshFavorites() {
        favoriteFilter.setAttribute('aria-pressed', String(!!favoriteField.value));
        results.querySelectorAll('[data-favori]').forEach(button => {
            const saved = favoriteIds.has(button.dataset.favori);
            button.hidden = false;
            button.setAttribute('aria-pressed', String(saved));
            button.setAttribute('aria-label', saved ? 'Retirer des favoris' : 'Ajouter aux favoris');
        });
    }
    results.addEventListener('click', event => {
        const heart = event.target.closest('[data-favori]');
        if (!heart) return;
        const id = heart.dataset.favori;
        if (favoriteIds.has(id)) favoriteIds.delete(id);
        else favoriteIds.add(id);
        try {
            localStorage.setItem(storageKey, JSON.stringify([...favoriteIds]));
        } catch {
            // In-memory favorites stay available until the page reloads.
        }
        refreshFavorites();
        if (favoriteField.value) {
            favoriteField.value = favoriteValue();
            form.requestSubmit();
        }
    });
    favoriteFilter.addEventListener('click', () => {
        favoriteField.value = favoriteField.value ? '' : favoriteValue();
        refreshFavorites();
        form.requestSubmit();
    });
    const allDates = document.querySelector('#explorer-toutes-dates');
    const eventDates = new Set(calendar.dataset.jours.split(','));
    const days = document.querySelector('#explorer-jours');
    const month = document.querySelector('#explorer-mois');
    const format = options => new Intl.DateTimeFormat('fr-TN', {...options, timeZone: 'UTC'});
    const monthFormat = format({month: 'long', year: 'numeric'});
    const weekdayFormat = format({weekday: 'short'});
    const dateFormat = format({dateStyle: 'full'});
    const key = date => date.toISOString().slice(0, 10);
    const cards = () => [...results.querySelectorAll('.carte-resultat')];
    const initialDay = selectedDay.value || cards()[0]?.dataset.jour || key(new Date());
    const anchor = new Date(initialDay + 'T12:00:00Z');
    let firstDay = new Date(Number.isNaN(anchor.getTime()) ? Date.now() : anchor);
    firstDay.setUTCDate(firstDay.getUTCDate() - 2);

    let active = 0;
    function highlightFeaturedDay() {
        const featuredDay = !vueListe && !selectedDay.value ? cards()[active]?.dataset.jour : null;
        days.querySelectorAll('[data-day]').forEach(button =>
            button.classList.toggle('jour-en-vedette', button.dataset.day === featuredDay));
    }
    function showCard() {
        const entries = cards();
        liste.hidden = entries.length === 0;
        entries.forEach((entry, index) => { entry.hidden = !vueListe && active !== index; });
        arrows.forEach(arrow => { arrow.hidden = vueListe || entries.length < 2; });
        highlightFeaturedDay();
    }
    results.addEventListener('explorer:selectionner', event => {
        const index = cards().findIndex(card => card.dataset.detail === event.detail);
        if (index < 0) return;
        active = index;
        showCard();
        cards()[active].focus({preventScroll: true});
        cards()[active].scrollIntoView({block: 'nearest'});
    });
    arrows.forEach(arrow => arrow.addEventListener('click', () => {
        const count = cards().length;
        if (count < 2) return;
        active = (active + Number(arrow.dataset.evenement) + count) % count;
        showCard();
    }));
    new MutationObserver(() => {
        active = 0;
        showCard();
        refreshFavorites();
    }).observe(results, {childList: true});
    showCard();

    function renderCalendar() {
        const dates = Array.from({length: 4}, (_, offset) => {
            const date = new Date(firstDay);
            date.setUTCDate(date.getUTCDate() + offset);
            return date;
        });
        const firstMonth = monthFormat.format(dates[0]);
        const lastMonth = monthFormat.format(dates[3]);
        month.textContent = firstMonth === lastMonth ? firstMonth : firstMonth + ' – ' + lastMonth;
        days.replaceChildren(...dates.map(date => {
            const button = document.createElement('button');
            const label = document.createElement('span');
            const number = document.createElement('strong');
            button.type = 'button';
            button.dataset.day = key(date);
            button.setAttribute('aria-label', dateFormat.format(date));
            button.setAttribute('aria-pressed', String(selectedDay.value === button.dataset.day));
            if (eventDates.has(button.dataset.day)) {
                button.classList.add('jour-avec-evenement');
                button.setAttribute('aria-label', dateFormat.format(date) + ', événements prévus');
            }
            label.textContent = weekdayFormat.format(date);
            number.textContent = date.getUTCDate();
            button.append(label, number);
            return button;
        }));
        highlightFeaturedDay();
    }
    calendar.querySelectorAll('[data-periode]').forEach(button => button.addEventListener('click', () => {
        firstDay.setUTCDate(firstDay.getUTCDate() + 4 * Number(button.dataset.periode));
        renderCalendar();
    }));
    function refreshDateFilters() {
        const hasWeekend = form.elements.periode.value === 'weekend';
        weekend.setAttribute('aria-pressed', String(hasWeekend));
        allDates.setAttribute('aria-pressed', String(!selectedDay.value && !hasWeekend));
        days.querySelectorAll('[data-day]').forEach(day =>
            day.setAttribute('aria-pressed', String(day.dataset.day === selectedDay.value)));
        highlightFeaturedDay();
    }
    function selectDate(value) {
        form.elements.periode.value = '';
        selectedDay.value = value;
        refreshDateFilters();
        form.requestSubmit();
    }
    allDates.addEventListener('click', () => {
        if (selectedDay.value || form.elements.periode.value) selectDate('');
    });
    weekend.addEventListener('click', () => {
        form.elements.periode.value = form.elements.periode.value ? '' : 'weekend';
        selectedDay.value = '';
        refreshDateFilters();
        form.requestSubmit();
    });
    results.addEventListener('click', event => {
        const next = event.target.closest('[data-prochaine-date]');
        if (!next) return;
        firstDay = new Date(next.dataset.prochaineDate + 'T12:00:00Z');
        renderCalendar();
        selectDate(next.dataset.prochaineDate);
        days.firstElementChild?.focus();
    });
    days.addEventListener('click', event => {
        const button = event.target.closest('[data-day]');
        if (!button) return;
        selectDate(selectedDay.value === button.dataset.day ? '' : button.dataset.day);
    });
    renderCalendar();
    refreshDateFilters();
    refreshFavorites();
    calendar.hidden = false;
    if (favoriteField.value && favoriteField.value !== favoriteValue()) {
        favoriteField.value = favoriteValue();
        form.requestSubmit();
    }
})();
