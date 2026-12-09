(function () {
  'use strict';
  if (!window.PSValidator) { return; }

  var FORUM_NAME = { min: 3, max: 80 };
  var FORUM_DESCRIPTION = { min: 10, max: 500 };
  var TITLE = { min: 5, max: 160 };
  var CONTENT = { min: 20, max: 5000 };
  var NAME_RE = /^[\p{L}0-9][\p{L}0-9 &'’,.\-()]*$/u;
  var NO_TAGS_RE = /^[^<>]*$/;
  var IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
  var IMAGE_MAX = 2 * 1024 * 1024;
  var COMMENT = { min: 2, max: 1000 };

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

  function isOther(form) {
    return form.elements.forum_id && form.elements.forum_id.value === 'other';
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
      new_forum: [
        ['custom', function (v, f) { return !isOther(f) || v.trim() !== ''; }, 'Écrivez le nom du thème.'],
        ['custom', function (v, f) { var n = v.trim().length; return !isOther(f) || (n >= FORUM_NAME.min && n <= FORUM_NAME.max); }, 'Le nom du thème doit contenir entre ' + FORUM_NAME.min + ' et ' + FORUM_NAME.max + ' caractères.'],
        ['custom', function (v, f) { return !isOther(f) || NAME_RE.test(v.trim()); }, 'Le nom commence par une lettre ou un chiffre ; seuls & \' , . - ( ) sont acceptés comme symboles.']
      ],
      title: [
        ['required', 'Le titre est obligatoire.'],
        ['minLen', TITLE.min, 'Le titre doit contenir entre ' + TITLE.min + ' et ' + TITLE.max + ' caractères.'],
        ['maxLen', TITLE.max, 'Le titre doit contenir entre ' + TITLE.min + ' et ' + TITLE.max + ' caractères.'],
        ['pattern', NO_TAGS_RE, 'Les caractères < et > ne sont pas autorisés.'],
        ['custom', function (v) { return countLetters(v) >= 3; }, 'Le titre doit contenir au moins 3 lettres.'],
        ['custom', function (v) { return !isShouting(v); }, 'N’écrivez pas le titre entièrement en majuscules.'],
        ['custom', function (v) { return !bannedWordIn(v, banned); }, 'Le titre contient un mot interdit.']
      ],
      image: [
        ['optional'],
        ['custom', function (v, f) { var file = f.elements.image.files[0]; return !file || IMAGE_TYPES.indexOf(file.type) !== -1; }, 'Formats acceptés : JPG, PNG, WEBP ou GIF.'],
        ['custom', function (v, f) { var file = f.elements.image.files[0]; return !file || file.size <= IMAGE_MAX; }, 'L’image ne doit pas dépasser 2 Mo.']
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


  Array.prototype.forEach.call(document.querySelectorAll('form'), function (form) {
    var input = form.elements.image;
    var preview = form.querySelector('#image-preview');
    if (!input || input.type !== 'file' || !preview) { return; }
    var img = preview.querySelector('img');
    input.addEventListener('change', function () {
      var file = input.files[0];
      if (!file || IMAGE_TYPES.indexOf(file.type) === -1 || file.size > IMAGE_MAX) {
        preview.hidden = true;
        return;
      }
      var reader = new FileReader();
      reader.onload = function () {
        img.src = reader.result;
        preview.hidden = false;
        form.classList.add('is-expanded');
      };
      reader.readAsDataURL(file);
    });
    var remove = preview.querySelector('#image-remove');
    if (remove) {
      remove.addEventListener('click', function () {
        input.value = '';
        preview.hidden = true;
        input.dispatchEvent(new Event('input'));
      });
    }
  });


  var composer = document.querySelector('.fb-composer');
  if (composer) {
    composer.addEventListener('focusin', function (event) {
      if (event.target.matches('input, textarea, select')) { composer.classList.add('is-expanded'); }
    });
    composer.addEventListener('submit', function () { composer.classList.add('is-expanded'); }, true);
  }


  function send(form) {
    return fetch(form.action, {
      method: 'POST',
      body: new FormData(form),
      headers: { 'X-Requested-With': 'fetch' },
      credentials: 'same-origin'
    }).then(function (response) {
      var type = response.headers.get('Content-Type') || '';
      if (!response.ok || type.indexOf('application/json') === -1) { throw new Error('fallback'); }
      return response.json();
    });
  }


  document.addEventListener('submit', function (event) {
    var form = event.target.closest('.js-like-form');
    if (!form) { return; }
    event.preventDefault();
    var button = form.querySelector('button');
    button.disabled = true;
    send(form).then(function (data) {
      button.disabled = false;
      if (!data.ok) { return; }
      button.classList.toggle('is-liked', data.liked);
      button.setAttribute('aria-pressed', data.liked ? 'true' : 'false');
      var counter = form.closest('.fb-post').querySelector('.js-like-count b');
      if (counter) { counter.textContent = data.count; }
    }).catch(function () { form.submit(); });
  });


  function commentError(value, banned) {
    var v = value.trim();
    if (v === '') { return 'Écrivez un commentaire.'; }
    if (v.length < COMMENT.min || v.length > COMMENT.max) { return 'Le commentaire doit contenir entre ' + COMMENT.min + ' et ' + COMMENT.max + ' caractères.'; }
    if (!NO_TAGS_RE.test(v)) { return 'Les caractères < et > ne sont pas autorisés.'; }
    if (bannedWordIn(v, banned)) { return 'Le commentaire contient un mot interdit. Restez courtois.'; }
    if (PHONE_RE.test(v) || EMAIL_RE.test(v)) { return 'Pas de numéro ni d’email dans les commentaires : les échanges passent par ParkShare.'; }
    return null;
  }

  var commentBanned = (function () {
    var holder = document.querySelector('[data-banned]');
    return holder ? bannedListOf(holder) : ['idiot', 'imbecile', 'cretin', 'connard', 'salaud', 'abruti', 'debile'];
  })();

  document.addEventListener('submit', function (event) {
    var form = event.target.closest('.js-comment-form');
    if (!form) { return; }
    event.preventDefault();
    var input = form.elements.content;
    var errorBox = form.querySelector('.js-comment-error');
    var message = commentError(input.value, commentBanned);
    errorBox.textContent = message || '';
    errorBox.classList.toggle('show', !!message);
    input.classList.toggle('is-invalid', !!message);
    if (message) { input.focus(); return; }

    var button = form.querySelector('button[type=submit]');
    button.disabled = true;
    send(form).then(function (data) {
      button.disabled = false;
      if (!data.ok) {
        errorBox.textContent = data.message;
        errorBox.classList.add('show');
        return;
      }
      var post = form.closest('.fb-post');
      post.querySelector('.js-comment-list').insertAdjacentHTML('beforeend', data.html);
      var count = post.querySelector('.js-comment-count b');
      if (count) { count.textContent = data.count; }
      input.value = '';
      input.classList.remove('is-invalid');
    }).catch(function () { form.submit(); });
  });

  document.addEventListener('input', function (event) {
    if (event.target.closest('.js-comment-form')) {
      var box = event.target.closest('.js-comment-form').querySelector('.js-comment-error');
      box.textContent = '';
      box.classList.remove('show');
      event.target.classList.remove('is-invalid');
    }
  });

  document.addEventListener('click', function (event) {
    var button = event.target.closest('.js-focus-comment');
    if (button) {
      var target = document.getElementById(button.getAttribute('data-target'));
      if (target) { target.focus(); }
    }
  });


  var searchOther = document.getElementById('search-other');
  if (searchOther) {
    var searchInput = document.getElementById('q');
    searchOther.addEventListener('click', function () {
      searchInput.value = '';
      searchInput.placeholder = 'Écrivez ce que vous cherchez…';
      searchInput.closest('form').classList.add('is-free');
      searchInput.focus();
    });
    searchInput.addEventListener('blur', function () { searchInput.closest('form').classList.remove('is-free'); });
  }


  var bot = document.getElementById('forum-bot');
  if (bot) {
    var panel = document.getElementById('bot-panel');
    var toggle = document.getElementById('bot-toggle');
    var botForm = document.getElementById('bot-form');
    var messages = document.getElementById('bot-messages');
    var botInput = document.getElementById('bot-message');
    var botError = document.getElementById('bot-error');

    var setOpen = function (open) {
      panel.hidden = !open;
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      bot.classList.toggle('is-open', open);
      if (open) { botInput.focus(); }
    };
    toggle.addEventListener('click', function () { setOpen(panel.hidden); });
    document.getElementById('bot-close').addEventListener('click', function () { setOpen(false); });
    Array.prototype.forEach.call(document.querySelectorAll('.js-open-bot'), function (b) {
      b.addEventListener('click', function () { setOpen(true); });
    });

    var addMessage = function (text, who, links) {
      var div = document.createElement('div');
      div.className = 'fb-bot-msg is-' + who;
      text.split('\n').forEach(function (line, i) {
        if (i) { div.appendChild(document.createElement('br')); }
        div.appendChild(document.createTextNode(line));
      });
      (links || []).forEach(function (link) {
        var a = document.createElement('a');
        a.href = link.url;
        a.className = 'fb-bot-link';
        a.textContent = link.title;
        var small = document.createElement('small');
        small.textContent = link.forum;
        a.appendChild(small);
        div.appendChild(a);
      });
      messages.appendChild(div);
      messages.scrollTop = messages.scrollHeight;
      return div;
    };

    var ask = function (question) {
      var q = question.trim();
      botError.textContent = '';
      botError.classList.remove('show');
      if (q === '') { botError.textContent = 'Écrivez votre question.'; botError.classList.add('show'); return; }
      if (q.length > 300) { botError.textContent = 'Votre question est trop longue (300 caractères maximum).'; botError.classList.add('show'); return; }
      addMessage(q, 'user');
      botInput.value = q;
      var typing = addMessage('…', 'bot');
      send(botForm).then(function (data) {
        typing.remove();
        addMessage(data.reply, 'bot', data.links);
      }).catch(function () {
        typing.remove();
        addMessage('Désolé, je ne peux pas répondre pour le moment. Réessayez dans un instant.', 'bot');
      });
      botInput.value = '';
    };

    botForm.addEventListener('submit', function (event) {
      event.preventDefault();
      ask(botInput.value);
    });
    document.getElementById('bot-other').addEventListener('click', function () {
      botInput.placeholder = 'Écrivez ce que vous voulez demander…';
      botForm.classList.add('is-free');
      botInput.focus();
    });
    botInput.addEventListener('blur', function () { botForm.classList.remove('is-free'); });
    Array.prototype.forEach.call(bot.querySelectorAll('[data-ask]'), function (b) {
      b.addEventListener('click', function () { ask(b.getAttribute('data-ask')); });
    });
  }


  Array.prototype.forEach.call(document.querySelectorAll('#new-forum-field'), function (box) {
    var form = box.closest('form');
    var select = form.elements.forum_id;
    var update = function () {
      var other = select.value === 'other';
      box.hidden = !other;
      if (other) { form.classList.add('is-expanded'); }
    };
    select.addEventListener('change', function () {
      update();
      if (select.value === 'other') { form.elements.new_forum.focus(); }
    });
    update();
  });


  Array.prototype.forEach.call(document.querySelectorAll('.fb-file'), function (box) {
    var input = box.querySelector('input[type=file]');
    var name = box.querySelector('.fb-file-name');
    var empty = name.textContent;
    input.addEventListener('change', function () {
      name.textContent = input.files[0] ? input.files[0].name : empty;
      box.classList.toggle('has-file', !!input.files[0]);
    });
    var form = box.closest('form');
    var remove = form.querySelector('#image-remove');
    if (remove) {
      remove.addEventListener('click', function () {
        name.textContent = empty;
        box.classList.remove('has-file');
      });
    }
  });
})();
