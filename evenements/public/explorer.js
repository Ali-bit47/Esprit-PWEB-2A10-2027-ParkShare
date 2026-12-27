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
    let finPartage;
    boutonsCategories.forEach(button => button.addEventListener('click', () => {
        categorie.value = button.dataset.categorieFiltre;
        boutonsCategories.forEach(option => option.setAttribute('aria-pressed', String(option === button)));
        form.requestSubmit();
    }));
    liste.addEventListener('click', () => {
        vueListe = !vueListe;
        liste.setAttribute('aria-pressed', String(vueListe));
        liste.querySelector('span').textContent = vueListe ? 'Voir en grand' : 'Voir la liste';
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
            clearTimeout(finPartage);
            finPartage = setTimeout(() => { partage.hidden = true; }, 4000);
        } catch {
            window.prompt('Copiez le lien de l’événement', url.href);
        }
    });
    const selectedDay = form.elements.jour;
    const weekend = document.querySelector('#explorer-weekend');
    const favoriteFilter = document.querySelector('#explorer-favoris');
    const favoriteField = form.elements.favoris;
    const storageKey = 'parkshare-favoris:' + form.dataset.compte;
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
        refreshDateFilters();
        form.requestSubmit();
    });
    const allDates = document.querySelector('#explorer-toutes-dates');
    const strip = document.querySelector('#explorer-jours');
    const month = document.querySelector('#explorer-mois');
    const periods = calendar.querySelectorAll('[data-periode]');
    const format = options => new Intl.DateTimeFormat('fr-TN', {...options, timeZone: 'UTC'});
    const monthFormat = format({month: 'long', year: 'numeric'});
    const shortMonthFormat = format({month: 'short'});
    const weekdayFormat = format({weekday: 'long'});
    const dateFormat = format({dateStyle: 'full'});
    const dateOf = value => new Date(value + 'T12:00:00Z');
    const slide = () => matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
    const cards = () => [...results.querySelectorAll('.carte-resultat')];
    const tiles = () => [...strip.children];

    // Une vignette par événement affiché, dans le même ordre que les fiches.
    function renderDates() {
        strip.replaceChildren(...cards().map(card => {
            const date = dateOf(card.dataset.jour);
            const tile = document.createElement('button');
            tile.type = 'button';
            tile.className = 'explorer-date';
            tile.dataset.day = card.dataset.jour;
            tile.setAttribute('aria-label', dateFormat.format(date) + ' : ' + card.dataset.titre);
            const heading = document.createElement('span');
            const number = document.createElement('strong');
            number.textContent = date.getUTCDate();
            heading.append(number, document.createElement('small'));
            const photo = document.createElement('img');
            photo.src = card.querySelector('.photo').src;
            photo.alt = '';
            const title = document.createElement('span');
            title.className = 'explorer-date-titre';
            title.textContent = card.dataset.titre;
            tile.append(heading, photo, title);
            return tile;
        }));
        strip.hidden = !strip.children.length;
        strip.scrollLeft = 0;
    }
    const inView = tile => tile.offsetLeft >= strip.scrollLeft - 4
        && tile.offsetLeft + tile.offsetWidth <= strip.scrollLeft + strip.clientWidth + 4;

    // Le mois suit la vignette choisie. Les vignettes d’un autre mois indiquent le leur à la place du jour.
    function refreshPeriod() {
        const entries = tiles();
        const visible = entries.filter(inView);
        const reference = entries[active] && inView(entries[active]) ? entries[active] : visible[0];
        const shown = dateOf(reference?.dataset.day || selectedDay.value || new Date().toISOString().slice(0, 10));
        const label = monthFormat.format(shown);
        month.textContent = label.charAt(0).toUpperCase() + label.slice(1);
        entries.forEach(tile => {
            const date = dateOf(tile.dataset.day);
            tile.querySelector('small').textContent = (monthFormat.format(date) === label ? weekdayFormat : shortMonthFormat).format(date);
        });
        const end = strip.scrollWidth - strip.clientWidth;
        periods.forEach(button => {
            button.hidden = end < 5;
            button.disabled = button.dataset.periode < 0 ? strip.scrollLeft < 5 : strip.scrollLeft > end - 5;
        });
    }
    let active = 0;
    function highlightTile() {
        const entries = tiles();
        entries.forEach((tile, index) => tile.setAttribute('aria-pressed', String(index === active)));
        const tile = entries[active];
        if (tile && !inView(tile)) strip.scrollTo({left: tile.offsetLeft - entries[0].offsetLeft, behavior: slide()});
        refreshPeriod();
    }
    function showCard() {
        const entries = cards();
        liste.hidden = entries.length === 0;
        entries.forEach((entry, index) => { entry.hidden = !vueListe && active !== index; });
        arrows.forEach(arrow => { arrow.hidden = vueListe || entries.length < 2; });
        highlightTile();
        // La carte met en avant le même événement.
        results.dataset.affiche = entries[active]?.dataset.detail ?? '';
        results.dispatchEvent(new CustomEvent('explorer:affiche'));
    }
    function selectCard(detail) {
        const index = cards().findIndex(card => card.dataset.detail === detail);
        if (index < 0) return false;
        active = index;
        showCard();
        return true;
    }
    results.addEventListener('explorer:selectionner', event => {
        if (!selectCard(event.detail)) return;
        cards()[active].focus({preventScroll: true});
        cards()[active].scrollIntoView({block: 'nearest'});
    });
    results.addEventListener('explorer:suivre', event => selectCard(event.detail));
    arrows.forEach(arrow => arrow.addEventListener('click', () => {
        const count = cards().length;
        if (count < 2) return;
        active = (active + Number(arrow.dataset.evenement) + count) % count;
        showCard();
    }));
    new MutationObserver(() => {
        active = 0;
        renderDates();
        showCard();
        refreshFavorites();
    }).observe(results, {childList: true});
    strip.addEventListener('click', event => {
        const tile = event.target.closest('.explorer-date');
        if (!tile) return;
        active = tiles().indexOf(tile);
        showCard();
        if (vueListe) cards()[active].scrollIntoView({block: 'nearest', behavior: slide()});
    });
    periods.forEach(button => button.addEventListener('click', () => {
        const [first, second] = tiles();
        if (!second) return;
        const width = second.offsetLeft - first.offsetLeft;
        const count = Math.max(1, Math.floor((strip.clientWidth + 4) / width));
        strip.scrollBy({left: Number(button.dataset.periode) * width * count, behavior: slide()});
    }));
    strip.addEventListener('scroll', refreshPeriod, {passive: true});

    function refreshDateFilters() {
        const hasWeekend = form.elements.periode.value === 'weekend';
        weekend.setAttribute('aria-pressed', String(hasWeekend));
        allDates.setAttribute('aria-pressed', String(!selectedDay.value && !hasWeekend && !favoriteField.value));
    }
    function selectDate(value) {
        form.elements.periode.value = '';
        selectedDay.value = value;
        refreshDateFilters();
        form.requestSubmit();
    }
    allDates.addEventListener('click', () => {
        if (!selectedDay.value && !form.elements.periode.value && !favoriteField.value) return;
        favoriteField.value = '';
        refreshFavorites();
        selectDate('');
    });
    weekend.addEventListener('click', () => {
        form.elements.periode.value = form.elements.periode.value ? '' : 'weekend';
        selectedDay.value = '';
        refreshDateFilters();
        form.requestSubmit();
    });
    results.addEventListener('click', event => {
        if (!event.target.closest('[data-prochaines-dates]')) return;
        selectDate('');
        allDates.focus();
    });
    refreshDateFilters();
    refreshFavorites();
    calendar.hidden = false;
    renderDates();
    showCard();
    new ResizeObserver(refreshPeriod).observe(strip);
    if (favoriteField.value && favoriteField.value !== favoriteValue()) {
        favoriteField.value = favoriteValue();
        form.requestSubmit();
    }
})();
