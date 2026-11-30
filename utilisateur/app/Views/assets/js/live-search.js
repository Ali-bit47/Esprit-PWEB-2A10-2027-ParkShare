/**
 * ParkShare — recherche dynamique de la liste des utilisateurs (Back Office).
 * <form data-live="id-du-bloc-résultats"> : chaque frappe (250 ms après la dernière) ou changement
 * de filtre recharge uniquement le bloc des résultats (index.php?...&partial=1), sans recharger la page.
 * Côté serveur : UserController::index() vérifie la permission puis renvoie _results.php.
 */
(function () {
  'use strict';

  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

  // ---------------------------------------------------------------
  // Recherche dynamique : <form data-live="id-du-bloc-résultats">
  //    Chaque frappe (250 ms après la dernière) ou changement de filtre recharge
  //    uniquement le bloc des résultats (index.php?...&partial=1), sans recharger la page.
  // ---------------------------------------------------------------
  var liveForm = $('form[data-live]');
  if (liveForm) {
    var results = document.getElementById(liveForm.getAttribute('data-live'));
    var exportLink = document.getElementById('export-link');
    var chips = $$('.js-role-chip');
    var timer = null, controller = null;

    var currentParams = function (page) {
      var params = new URLSearchParams();
      new FormData(liveForm).forEach(function (value, key) {
        if (value !== '' && !(key === 'sort' && value === 'recent')) { params.set(key, value); }
      });
      if (page && page !== '1') { params.set('page', page); }
      return params;
    };

    var queryIsValid = function () {
      var q = liveForm.elements.q.value;
      return q.length <= 100 && !/[<>]/.test(q); // même règle que forms.js et que PHP
    };

    var syncChips = function () {
      chips.forEach(function (chip) {
        chip.classList.toggle('active', chip.getAttribute('data-role') === liveForm.elements.role.value);
      });
    };

    var load = function (page) {
      if (!queryIsValid()) { return; }
      var params = currentParams(page);

      // L'URL et le lien d'export suivent la recherche (rechargement ou partage = mêmes résultats)
      history.replaceState(null, '', 'index.php?' + params.toString());
      if (exportLink) {
        var exp = new URLSearchParams(params);
        exp.set('action', 'users_export');
        exp.delete('page');
        exportLink.href = 'index.php?' + exp.toString();
      }

      if (controller) { controller.abort(); } // annule la requête précédente encore en cours
      controller = new AbortController();
      params.set('partial', '1');
      results.classList.add('loading');

      fetch('index.php?' + params.toString(), { credentials: 'same-origin', signal: controller.signal })
        .then(function (response) {
          // Session expirée ou droits retirés : on laisse le serveur afficher la bonne page
          if (response.redirected || !response.ok) { window.location.reload(); return null; }
          return response.text();
        })
        .then(function (html) { if (html !== null) { results.innerHTML = html; } })
        .catch(function (error) { if (error.name !== 'AbortError') { liveForm.submit(); } })
        .finally(function () { results.classList.remove('loading'); });
    };

    liveForm.addEventListener('input', function (event) {
      if (event.target.name !== 'q') { return; }
      clearTimeout(timer);
      timer = setTimeout(load, 250);
    });
    liveForm.addEventListener('change', function (event) {
      if (event.target.tagName === 'SELECT') { syncChips(); load(); }
    });
    liveForm.addEventListener('submit', function (event) { event.preventDefault(); clearTimeout(timer); load(); });

    var reset = $('.js-reset', liveForm);
    if (reset) {
      reset.addEventListener('click', function (event) {
        event.preventDefault();
        liveForm.elements.q.value = '';
        liveForm.elements.role.value = '';
        liveForm.elements.statut.value = '';
        liveForm.elements.sort.value = 'recent';
        syncChips();
        load();
        liveForm.elements.q.focus();
      });
    }

    chips.forEach(function (chip) {
      chip.addEventListener('click', function () {
        liveForm.elements.role.value = chip.getAttribute('data-role');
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
  }

})();
