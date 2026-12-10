/**
 * ParkShare — comportements communs (Front Office et Back Office).
 * Pas de JavaScript inline dans les vues : la Content-Security-Policy l'interdit.
 *
 * 1. Afficher / masquer un mot de passe        4. Notifications (toasts) qui disparaissent seules
 * 2. Indicateur de robustesse du mot de passe   5. Recherche dynamique des utilisateurs
 * 3. Fenêtre de confirmation (remplace confirm) 6. Bouton « retour en haut »
 */
(function () {
  'use strict';

  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

  // ---------------------------------------------------------------
  // 1. Afficher / masquer un mot de passe (délégation : un seul écouteur)
  // ---------------------------------------------------------------
  document.addEventListener('click', function (event) {
    var btn = event.target.closest('.pw-toggle');
    if (!btn) { return; }
    var input = document.getElementById(btn.getAttribute('data-target'));
    if (!input) { return; }
    var show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.classList.toggle('shown', show);
    btn.setAttribute('aria-label', show ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
  });

  // ---------------------------------------------------------------
  // 2. Robustesse du mot de passe
  // ---------------------------------------------------------------
  $$('[data-strength]').forEach(function (meter) {
    var id = meter.getAttribute('data-strength');
    var input = document.getElementById(id);
    var label = document.getElementById(id + '-strength-label');
    if (!input) { return; }
    input.addEventListener('input', function () {
      var v = input.value, score = 0;
      if (v.length >= 8) { score++; }
      if (/[A-Z]/.test(v) && /[a-z]/.test(v)) { score++; }
      if (/\d/.test(v)) { score++; }
      if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) { score++; }
      if (!v) { score = 0; }
      meter.setAttribute('data-level', String(score));
      if (label) { label.textContent = ['', 'Faible', 'Moyen', 'Bon', 'Excellent'][score]; }
    });
  });

  // ---------------------------------------------------------------
  // 3. Fenêtre de confirmation dans la page (aucune alerte du navigateur)
  //    <form class="js-confirm" data-confirm="Message ?" data-confirm-label="Supprimer" data-danger="1">
  // ---------------------------------------------------------------
  var modal = null, pendingForm = null, pendingSubmitter = null;

  function buildModal() {
    modal = document.createElement('div');
    modal.className = 'modal-backdrop';
    modal.hidden = true;
    modal.innerHTML =
      '<div class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-title">' +
        '<div class="modal-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4M12 17h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg></div>' +
        '<h3 id="modal-title">Confirmation</h3>' +
        '<p class="modal-text"></p>' +
        '<div class="modal-actions">' +
          '<button type="button" class="btn js-modal-cancel">Annuler</button>' +
          '<button type="button" class="btn btn-primary js-modal-ok">Confirmer</button>' +
        '</div>' +
      '</div>';
    document.body.appendChild(modal);
    $('.js-modal-cancel', modal).addEventListener('click', closeModal);
    $('.js-modal-ok', modal).addEventListener('click', function () {
      var form = pendingForm;
      var submitter = pendingSubmitter;
      closeModal();
      if (form) {
        // form.submit() n'inclut pas le bouton déclencheur : on transmet sa valeur
        // (ex. <button name="decision" value="approuvee">) via un champ caché.
        if (submitter && submitter.name) {
          var hidden = document.createElement('input');
          hidden.type = 'hidden';
          hidden.name = submitter.name;
          hidden.value = submitter.value || '';
          form.appendChild(hidden);
        }
        form.submit(); // submit() ne redéclenche pas l'événement : pas de boucle
      }
    });
    modal.addEventListener('click', function (e) { if (e.target === modal) { closeModal(); } });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) { closeModal(); } });
  }

  function openModal(form) {
    if (!modal) { buildModal(); }
    pendingForm = form;
    var danger = form.getAttribute('data-danger') === '1';
    $('.modal-text', modal).textContent = form.getAttribute('data-confirm') || 'Confirmer cette action ?';
    var ok = $('.js-modal-ok', modal);
    ok.textContent = form.getAttribute('data-confirm-label') || 'Confirmer';
    ok.className = 'btn js-modal-ok ' + (danger ? 'btn-danger-solid' : 'btn-primary');
    modal.classList.toggle('danger', danger);
    modal.hidden = false;
    $('.js-modal-cancel', modal).focus();
  }

  function closeModal() {
    modal.hidden = true;
    pendingForm = null;
    pendingSubmitter = null;
  }

  // Délégation sur document : fonctionne aussi pour les lignes chargées par la recherche dynamique.
  // Les écouteurs de validation (forms.js) sont sur le formulaire lui-même et passent avant.
  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!form.matches('form.js-confirm') || event.defaultPrevented) { return; }
    event.preventDefault();
    pendingSubmitter = event.submitter || null;
    openModal(form);
  });

  // ---------------------------------------------------------------
  // 4. Notifications : disparaissent seules, fermables à la main
  // ---------------------------------------------------------------
  $$('.toast').forEach(function (toast, i) {
    var close = function () {
      toast.classList.add('hide');
      setTimeout(function () { toast.remove(); }, 300);
    };
    var btn = $('.toast-close', toast);
    if (btn) { btn.addEventListener('click', close); }
    setTimeout(close, (toast.classList.contains('toast-error') ? 7000 : 4500) + i * 400);
  });

  // ---------------------------------------------------------------
  // 5. Recherche dynamique : <form data-live="id-du-bloc-résultats">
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
        // Réinitialisation générique : seuls les champs présents dans le formulaire sont vidés
        // (la page Utilisateurs a q/role/statut/sort, les autres modules seulement q/statut).
        ['q', 'role', 'statut'].forEach(function (name) {
          if (liveForm.elements[name]) { liveForm.elements[name].value = ''; }
        });
        if (liveForm.elements.sort) { liveForm.elements.sort.value = 'recent'; }
        syncChips();
        load();
        if (liveForm.elements.q) { liveForm.elements.q.focus(); }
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

  // ---------------------------------------------------------------
  // 6. Bouton « retour en haut »
  // ---------------------------------------------------------------
  var top = $('.back-to-top');
  if (top) {
    window.addEventListener('scroll', function () { top.classList.toggle('show', window.scrollY > 300); }, { passive: true });
  }
})();
