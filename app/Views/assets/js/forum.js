(function () {
  'use strict';
  if (!window.PSValidator) { return; }

  var FORUM_NAME = { min: 3, max: 80 };
  var FORUM_DESCRIPTION = { min: 10, max: 500 };
  var TITLE = { min: 5, max: 160 };
  var CONTENT = { min: 20, max: 5000 };
  var NAME_RE = /^[\p{L}0-9][\p{L}0-9 &'’,.\-()]*$/u;
  var NO_TAGS_RE = /^[^<>]*$/;

  var PHONE_RE = /(^|[^\d])(?:(?:\+|00)216[\s.\-]?)?[234579]\d(?:[\s.\-]?\d){6}(?!\d)/;
  var EMAIL_RE = /[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}/i;
  var URL_RE = /\b(?:https?:\/\/|www\.)\S+/i;

  function hasContactDetails(text) {
    return PHONE_RE.test(text) || EMAIL_RE.test(text) || URL_RE.test(text);
  }

  function normalize(text) {
    return ' ' + text.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, ' ') + ' ';
  }

  function bannedWordIn(text, banned) {
    var n = normalize(text);
    for (var i = 0; i < banned.length; i++) {
      if (n.indexOf(' ' + banned[i] + ' ') !== -1) { return banned[i]; }
    }
    return null;
  }

  function bannedListOf(form) {
    try { return JSON.parse(form.getAttribute('data-banned') || '[]'); } catch (e) { return []; }
  }

  function isShouting(text) {
    var letters = text.replace(/[^\p{L}]/gu, '');
    return letters.length >= 10 && letters === letters.toUpperCase();
  }

  function countLetters(text) {
    return (text.match(/\p{L}/gu) || []).length;
  }

  var search = [
    ['optional'],
    ['maxLen', 100, '100 caractères maximum.'],
    ['pattern', NO_TAGS_RE, 'Les caractères < et > ne sont pas autorisés.']
  ];

  function publicationRules(form) {
    var banned = bannedListOf(form);
    return {
      forum_id: [['required', 'Choisissez un thème.']],
      title: [
        ['required', 'Le titre est obligatoire.'],
        ['minLen', TITLE.min, 'Le titre doit contenir entre ' + TITLE.min + ' et ' + TITLE.max + ' caractères.'],
        ['maxLen', TITLE.max, 'Le titre doit contenir entre ' + TITLE.min + ' et ' + TITLE.max + ' caractères.'],
        ['pattern', NO_TAGS_RE, 'Les caractères < et > ne sont pas autorisés.'],
        ['custom', function (v) { return countLetters(v) >= 3; }, 'Le titre doit contenir au moins 3 lettres.'],
        ['custom', function (v) { return !isShouting(v); }, 'N’écrivez pas le titre entièrement en majuscules.'],
        ['custom', function (v) { return !bannedWordIn(v, banned); }, 'Le titre contient un mot interdit.']
      ],
      content: [
        ['required', 'Le message est obligatoire.'],
        ['minLen', CONTENT.min, 'Le message doit contenir entre ' + CONTENT.min + ' et ' + CONTENT.max + ' caractères.'],
        ['maxLen', CONTENT.max, 'Le message doit contenir entre ' + CONTENT.min + ' et ' + CONTENT.max + ' caractères.'],
        ['custom', function (v) { return !bannedWordIn(v, banned); }, 'Le message contient un mot interdit. Restez courtois.']
      ]
    };
  }

  PSValidator.attach('form-forum', {
    name: [
      ['required', 'Le nom du thème est obligatoire.'],
      ['minLen', FORUM_NAME.min, 'Le nom doit contenir entre ' + FORUM_NAME.min + ' et ' + FORUM_NAME.max + ' caractères.'],
      ['maxLen', FORUM_NAME.max, 'Le nom doit contenir entre ' + FORUM_NAME.min + ' et ' + FORUM_NAME.max + ' caractères.'],
      ['pattern', NAME_RE, 'Le nom commence par une lettre ou un chiffre ; seuls & \' , . - ( ) sont acceptés comme symboles.']
    ],
    description: [
      ['required', 'La description est obligatoire.'],
      ['minLen', FORUM_DESCRIPTION.min, 'La description doit contenir entre ' + FORUM_DESCRIPTION.min + ' et ' + FORUM_DESCRIPTION.max + ' caractères.'],
      ['maxLen', FORUM_DESCRIPTION.max, 'La description doit contenir entre ' + FORUM_DESCRIPTION.min + ' et ' + FORUM_DESCRIPTION.max + ' caractères.'],
      ['pattern', NO_TAGS_RE, 'Les caractères < et > ne sont pas autorisés.']
    ],
    status: [['required', 'Choisissez un statut.'], ['oneOf', ['open', 'closed'], 'Choisissez un statut valide.']]
  });

  var publicationForm = document.getElementById('form-publication');
  if (publicationForm) {
    PSValidator.attach('form-publication', publicationRules(publicationForm));
  }

  var adminPublicationForm = document.getElementById('form-admin-publication');
  if (adminPublicationForm) {
    var rules = publicationRules(adminPublicationForm);
    rules.status = [['required', 'Choisissez un statut.'], ['oneOf', ['published', 'pending', 'hidden'], 'Choisissez un statut valide.']];
    PSValidator.attach('form-admin-publication', rules);
  }

  PSValidator.attach('form-report', {
    reason: [['required', 'Choisissez un motif de signalement.'], ['oneOf', ['spam', 'insulte', 'arnaque', 'hors_sujet'], 'Motif invalide.']]
  });

  PSValidator.attach('form-forum-search', { q: search });
  PSValidator.attach('form-forum-filters', { q: search });
  PSValidator.attach('form-publication-filters', { q: search });

  Array.prototype.forEach.call(document.querySelectorAll('[data-counter]'), function (counter) {
    var form = counter.closest('form');
    var input = form && form.elements[counter.getAttribute('data-counter')];
    if (!input) { return; }
    var max = parseInt(counter.getAttribute('data-max'), 10);
    var update = function () {
      var length = input.value.trim().length;
      counter.textContent = length + ' / ' + max + ' caractères';
      counter.classList.toggle('is-over', length > max);
    };
    input.addEventListener('input', update);
    update();
  });

  var warning = document.getElementById('contact-warning');
  if (warning && publicationForm) {
    var check = function () {
      warning.hidden = !hasContactDetails(publicationForm.elements.title.value + ' ' + publicationForm.elements.content.value);
    };
    publicationForm.elements.title.addEventListener('input', check);
    publicationForm.elements.content.addEventListener('input', check);
    check();
  }
})();
