(function () {
  'use strict';

  var V = window.PSValidator;
  var NAME_RE = /^[\p{L}\p{N}\s'’.,\-\/()]+$/u;
  var $ = function (sel, root) { return (root || document).querySelector(sel); };
  var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

  function amount(v) {
    var s = String(v).trim().replace(',', '.');
    return /^\d+(\.\d{1,2})?$/.test(s) ? parseFloat(s) : NaN;
  }
  var priceRule = ['custom', function (v) { var n = amount(v); return n >= 0.1 && n <= 100; }, 'Le tarif doit être un nombre entre 0,1 et 100 DT.'];

  if (V) {

    V.attach('pl-form-parking', {
      nom: [['required', 'Le nom est obligatoire.'], ['minLen', 3, 'Le nom doit contenir au moins 3 caractères.'],
            ['maxLen', 120, 'Le nom ne peut pas dépasser 120 caractères.'],
            ['pattern', NAME_RE, 'Le nom ne peut contenir que des lettres, chiffres et ponctuation simple.']],
      adresse: [['required', 'L’adresse est obligatoire.'], ['minLen', 5, 'L’adresse doit contenir au moins 5 caractères.'], ['maxLen', 200, 'L’adresse ne peut pas dépasser 200 caractères.']],
      quartier: [['required', 'Le quartier est obligatoire.'], ['minLen', 2, 'Le quartier doit contenir au moins 2 caractères.'], ['maxLen', 100, 'Le quartier ne peut pas dépasser 100 caractères.']],
      ville: [['required', 'La ville est obligatoire.'], ['minLen', 2, 'La ville doit contenir au moins 2 caractères.'], ['maxLen', 80, 'La ville ne peut pas dépasser 80 caractères.']],
      type: [['required', 'Choisissez un type.'], ['oneOf', ['couvert', 'exterieur', 'garage', 'entreprise'], 'Type invalide.']],
      prix_heure: [['required', 'Le tarif est obligatoire.'], priceRule],
      description: [['optional'], ['maxLen', 1000, 'La description ne peut pas dépasser 1000 caractères.']]
    });

    V.attach('pl-form-search', {
      lieu: [['optional'], ['pattern', /^[\p{L}\p{N} '’\-,.]{1,100}$/u, 'Lieu invalide (lettres, chiffres et ponctuation simple, 100 caractères max).']],
      date: [['required', 'La date est obligatoire.'], ['futureDate', 'Date invalide ou passée : format JJ/MM/AAAA.']],
      pmax: [['optional'], ['custom', function (v) { var n = amount(v); return n >= 0.1 && n <= 100; }, 'Prix max : un nombre entre 0,1 et 100.']]
    });

    V.attach('pl-form-code', {
      code: [['required', 'Saisissez le code de la réservation.'],
             ['pattern', /^[A-Fa-f0-9\s\-]{16,25}$/, 'Code invalide : 16 caractères (chiffres de 0 à 9 et lettres de A à F).']]
    });

    V.attach('pl-form-slot', {
      date: [['required', 'La date est obligatoire.'], ['futureDate', 'Date invalide ou passée : format JJ/MM/AAAA.']]
    });

    V.attach('pl-form-edit', {
      date: [['required', 'La date est obligatoire.'], ['futureDate', 'Date invalide ou passée : format JJ/MM/AAAA.']],
      nom_client: [['required', 'Le nom est obligatoire.'],
                   ['pattern', /^[\p{L}\s'’\-]{3,100}$/u, 'Le nom doit contenir de 3 à 100 lettres (espaces, apostrophes et tirets acceptés).']],
      plaque: [['required', 'La plaque d’immatriculation est obligatoire.'],
               ['pattern', /^[A-Za-z0-9\- ]{4,15}$/, 'Plaque invalide : 4 à 15 caractères (lettres, chiffres, tiret).']],
      email: [['required', 'L’adresse email est obligatoire.'], ['email', 'Adresse email invalide (exemple : nom@domaine.tn).']],
      telephone: [['required', 'Le numéro de téléphone est obligatoire.'], ['phoneTN', 'Numéro tunisien invalide : 8 chiffres (exemple : 22 123 456).']]
    });

    V.attach('pl-form-reservation', {
      place_id: [['required', 'Choisissez votre place sur le plan.']],
      nom_client: [['required', 'Le nom est obligatoire.'],
                   ['pattern', /^[\p{L}\s'’\-]{3,100}$/u, 'Le nom doit contenir de 3 à 100 lettres (espaces, apostrophes et tirets acceptés).']],
      plaque: [['required', 'La plaque d’immatriculation est obligatoire.'],
               ['pattern', /^[A-Za-z0-9\- ]{4,15}$/, 'Plaque invalide : 4 à 15 caractères (lettres, chiffres, tiret).']],
      email: [['required', 'L’adresse email est obligatoire.'], ['email', 'Adresse email invalide (exemple : nom@domaine.tn).']],
      telephone: [['required', 'Le numéro de téléphone est obligatoire.'], ['phoneTN', 'Numéro tunisien invalide : 8 chiffres (exemple : 22 123 456).']]
    });
  }

  var photo = document.getElementById('photo');
  if (photo) {
    var preview = document.getElementById('photo-preview');
    var field = photo.closest('.field');
    var box = field.querySelector('.field-error[data-for="photo"]');
    var say = function (message) {
      if (box) { box.textContent = message || ''; box.classList.toggle('show', !!message); }
      photo.classList.toggle('is-invalid', !!message);
    };
    photo.addEventListener('change', function () {
      var file = photo.files && photo.files[0];
      if (preview) { preview.hidden = true; preview.removeAttribute('src'); }
      if (!file) { say(''); return; }
      if (['image/jpeg', 'image/png', 'image/webp'].indexOf(file.type) === -1) {
        photo.value = ''; say('Format non accepté : JPG, PNG ou WebP uniquement.'); return;
      }
      if (file.size > 2 * 1024 * 1024) {
        photo.value = ''; say('La photo est trop volumineuse (' + (file.size / 1048576).toFixed(1).replace('.', ',') + ' Mo, 2 Mo maximum).'); return;
      }
      say('');
      if (preview && window.FileReader) {
        var reader = new FileReader();
        reader.onload = function () { preview.src = String(reader.result); preview.hidden = false; };
        reader.readAsDataURL(file);
      }
    });
  }

  var search = document.getElementById('pl-form-search');
  if (search) {
    var submit = function () {
      if (search.requestSubmit) { search.requestSubmit(); } else { search.submit(); }
    };
    $$('.pl-chip input', search).forEach(function (input) { input.addEventListener('change', submit); });
    $$('select', search).forEach(function (sel) { sel.addEventListener('change', submit); });

    var locate = $('[data-locate]', search);
    var status = document.getElementById('geo-status');
    if (locate) {
      locate.addEventListener('click', function () {
        if (!navigator.geolocation) { if (status) { status.textContent = 'Géolocalisation indisponible sur cet appareil.'; } return; }
        if (status) { status.textContent = 'Recherche de votre position…'; }
        navigator.geolocation.getCurrentPosition(function (pos) {
          document.getElementById('lat').value = pos.coords.latitude.toFixed(6);
          document.getElementById('lng').value = pos.coords.longitude.toFixed(6);
          var dist = $('input[name="tri"][value="distance"]', search);
          if (dist) { dist.checked = true; }
          submit();
        }, function () {
          if (status) { status.textContent = 'Position refusée ou indisponible : les distances sont calculées depuis le centre de Tunis.'; }
        }, { timeout: 10000 });
      });
    }
  }
})();
