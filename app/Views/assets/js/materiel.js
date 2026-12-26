/**
 * ParkShare — module Matériel et Catégories (Back Office).
 * Fichier propre au module (chargé via $extraScripts) : aucun fichier global n'est modifié.
 * Pas de JavaScript inline dans les vues : la Content-Security-Policy l'interdit.
 *
 * 1. Validation des formulaires (mêmes règles que MaterielController / CategorieMaterielController en PHP)
 * 2. Recherche dynamique des listes (<form data-results="id-du-bloc">) + puces d'état
 */
(function () {
  'use strict';

  // ---------------------------------------------------------------
  // 1. Validation (PSValidator est fourni par validation.js, chargé avant ce fichier)
  // ---------------------------------------------------------------
  if (window.PSValidator) {
    var NO_TAGS = [/^[^<>]*$/, 'Les caractères < et > ne sont pas autorisés.'];

    // JJ/MM/AAAA valide et pas dans le futur
    var pastOrTodayDate = function (v) {
      var m = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(v.trim());
      if (!m) { return false; }
      var d = new Date(+m[3], +m[2] - 1, +m[1]);
      if (d.getFullYear() !== +m[3] || d.getMonth() !== +m[2] - 1 || d.getDate() !== +m[1]) { return false; }
      var today = new Date(); today.setHours(0, 0, 0, 0);
      return d <= today;
    };

    PSValidator.attach('form-categorie', {
      nom: [
        ['required', 'Le nom de la catégorie est obligatoire.'],
        ['minLen', 2, 'Le nom doit contenir au moins 2 caractères.'],
        ['maxLen', 80, 'Le nom ne doit pas dépasser 80 caractères.'],
        ['pattern', /^[\p{L}0-9][\p{L}0-9 '’&.,\/\-]*$/u, 'Caractères non autorisés (lettres, chiffres, espaces et & . , / - \' acceptés).']
      ],
      description: [
        ['optional'],
        ['maxLen', 255, 'La description ne doit pas dépasser 255 caractères.'],
        ['pattern', NO_TAGS[0], NO_TAGS[1]]
      ]
    });

    PSValidator.attach('form-materiel', {
      reference: [
        ['required', 'La référence est obligatoire.'],
        ['pattern', /^[A-Za-z0-9][A-Za-z0-9_\-]{2,29}$/, 'De 3 à 30 caractères : lettres, chiffres, tiret ou _ (exemple : CAM-001).']
      ],
      nom: [
        ['required', 'Le nom du matériel est obligatoire.'],
        ['minLen', 2, 'Le nom doit contenir au moins 2 caractères.'],
        ['maxLen', 100, 'Le nom ne doit pas dépasser 100 caractères.'],
        ['pattern', /^[\p{L}0-9][\p{L}0-9 '’&.,()\/+\-]*$/u, 'Caractères non autorisés (lettres, chiffres, espaces et & . , ( ) / + - \' acceptés).']
      ],
      categorie_id: [
        ['required', 'Choisissez une catégorie.']
      ],
      etat: [
        ['required', 'Choisissez un état.'],
        ['oneOf', ['en_service', 'en_panne', 'en_maintenance', 'hors_service'], 'État invalide.']
      ],
      quantite: [
        ['required', 'La quantité est obligatoire.'],
        ['pattern', /^\d{1,6}$/, 'La quantité doit être un nombre entier positif.'],
        ['custom', function (v) { return +v <= 100000; }, 'La quantité ne peut pas dépasser 100 000.']
      ],
      prix_unitaire: [
        ['optional'],
        ['pattern', /^\d{1,7}([.,]\d{1,3})?$/, 'Prix invalide (exemple : 45,500).']
      ],
      emplacement: [
        ['optional'],
        ['maxLen', 100, 'L’emplacement ne doit pas dépasser 100 caractères.'],
        ['pattern', NO_TAGS[0], NO_TAGS[1]]
      ],
      date_acquisition: [
        ['optional'],
        ['custom', pastOrTodayDate, 'Date invalide : format JJ/MM/AAAA, pas dans le futur.']
      ],
      description: [
        ['optional'],
        ['maxLen', 500, 'La description ne doit pas dépasser 500 caractères.'],
        ['pattern', NO_TAGS[0], NO_TAGS[1]]
      ]
    });

    PSValidator.attach('form-materiel-filters', {
      q: [['optional'], ['maxLen', 100, '100 caractères maximum.'], ['pattern', NO_TAGS[0], NO_TAGS[1]]]
    });
    PSValidator.attach('form-categories-filters', {
      q: [['optional'], ['maxLen', 100, '100 caractères maximum.'], ['pattern', NO_TAGS[0], NO_TAGS[1]]]
    });
  }

  // ---------------------------------------------------------------
  // 2. Recherche dynamique : 250 ms après la dernière frappe ou au changement d'un filtre,
  //    seul le bloc des résultats est rechargé (index.php?...&partial=1).
  // ---------------------------------------------------------------
  var form = document.querySelector('form[data-results]');
  if (!form) { return; }
  var results = document.getElementById(form.getAttribute('data-results'));
  if (!results) { return; }

  var chips = Array.prototype.slice.call(document.querySelectorAll('.js-etat-chip'));
  var timer = null, controller = null;

  var params = function (page) {
    var p = new URLSearchParams();
    new FormData(form).forEach(function (value, key) { if (value !== '') { p.set(key, value); } });
    if (page && page !== '1') { p.set('page', page); }
    return p;
  };

  var queryIsValid = function () {
    var q = form.elements.q.value;
    return q.length <= 100 && !/[<>]/.test(q); // même règle que PHP et que la validation ci-dessus
  };

  var syncChips = function () {
    if (!form.elements.etat) { return; }
    chips.forEach(function (chip) {
      chip.classList.toggle('active', chip.getAttribute('data-etat') === form.elements.etat.value);
    });
  };

  var load = function (page) {
    if (!queryIsValid()) { return; }
    var p = params(page);
    history.replaceState(null, '', 'index.php?' + p.toString()); // rechargement ou partage = mêmes résultats

    if (controller) { controller.abort(); }
    controller = new AbortController();
    p.set('partial', '1');
    results.classList.add('loading');

    fetch('index.php?' + p.toString(), { credentials: 'same-origin', signal: controller.signal })
      .then(function (response) {
        // Session expirée ou droits retirés : le serveur affiche la bonne page
        if (response.redirected || !response.ok) { window.location.reload(); return null; }
        return response.text();
      })
      .then(function (html) { if (html !== null) { results.innerHTML = html; } })
      .catch(function (error) { if (error.name !== 'AbortError') { form.submit(); } })
      .finally(function () { results.classList.remove('loading'); });
  };

  form.addEventListener('input', function (event) {
    if (event.target.name !== 'q') { return; }
    clearTimeout(timer);
    timer = setTimeout(load, 250);
  });
  form.addEventListener('change', function (event) {
    if (event.target.tagName === 'SELECT') { syncChips(); load(); }
  });
  form.addEventListener('submit', function (event) { event.preventDefault(); clearTimeout(timer); load(); });

  var reset = form.querySelector('.js-reset');
  if (reset) {
    reset.addEventListener('click', function (event) {
      event.preventDefault();
      form.elements.q.value = '';
      Array.prototype.forEach.call(form.querySelectorAll('select'), function (s) { s.selectedIndex = 0; });
      syncChips();
      load();
      form.elements.q.focus();
    });
  }

  chips.forEach(function (chip) {
    chip.addEventListener('click', function () {
      form.elements.etat.value = chip.getAttribute('data-etat');
      syncChips();
      load();
    });
  });

  // Pagination chargée dynamiquement elle aussi
  results.addEventListener('click', function (event) {
    var link = event.target.closest('a.js-live-link');
    if (!link) { return; }
    event.preventDefault();
    load(new URL(link.href, window.location.href).searchParams.get('page'));
  });
})();
