/**
 * Zone d'envoi d'image : clic ou glisser-déposer, aperçu, bouton « Retirer ».
 * Le serveur (MaterielController::validateImage) refait les mêmes contrôles : ceci n'est qu'un confort.
 */
(function () {
  'use strict';
  var box = document.getElementById('uploader');
  var input = document.getElementById('image');
  if (!box || !input) { return; }

  var zone = box.querySelector('.dropzone');
  var preview = box.querySelector('.dz-preview');
  var img = preview.querySelector('img');
  var nameEl = preview.querySelector('.dz-name');
  var sizeEl = preview.querySelector('.dz-size');
  var clearBtn = document.getElementById('image-clear');
  var removeFlag = document.getElementById('remove_image');
  var note = document.getElementById('image-note');
  var error = document.querySelector('.field-error[data-for="image"]');

  var current = box.getAttribute('data-current') || ''; // image déjà enregistrée (page de modification)
  var removed = false;
  var TYPES = ['image/jpeg', 'image/png', 'image/webp'];
  var MAX = 2 * 1024 * 1024;

  var fmtSize = function (bytes) {
    return bytes < 1048576 ? Math.max(1, Math.round(bytes / 1024)) + ' Ko' : (bytes / 1048576).toFixed(1).replace('.', ',') + ' Mo';
  };

  var setError = function (message) {
    if (error) { error.textContent = message; error.classList.toggle('show', !!message); }
    zone.classList.toggle('is-invalid', !!message);
  };

  // Affiche l'état courant : fichier choisi > image actuelle > zone vide
  var refresh = function () {
    var file = input.files && input.files[0];
    if (file) {
      var reader = new FileReader();
      reader.onload = function () { img.src = reader.result; };
      reader.readAsDataURL(file);
      nameEl.textContent = file.name;
      sizeEl.textContent = fmtSize(file.size);
      zone.hidden = true; preview.hidden = false; note.hidden = true;
    } else if (current && !removed) {
      img.src = current;
      nameEl.textContent = 'Image actuelle';
      sizeEl.textContent = '';
      zone.hidden = true; preview.hidden = false; note.hidden = true;
    } else {
      zone.hidden = false; preview.hidden = true; note.hidden = !removed;
    }
  };

  var problem = function (file) {
    if (TYPES.indexOf(file.type) === -1) { return 'Format invalide : JPG, PNG ou WebP uniquement.'; }
    if (file.size > MAX) { return 'L’image ne doit pas dépasser 2 Mo.'; }
    return '';
  };

  var accept = function (file) {
    var message = problem(file);
    if (message) { input.value = ''; setError(message); refresh(); return; }
    setError('');
    removed = false;
    removeFlag.value = '';
    refresh();
  };

  input.addEventListener('change', function () {
    var file = input.files && input.files[0];
    if (file) { accept(file); } else { refresh(); }
  });

  clearBtn.addEventListener('click', function () {
    setError('');
    if (input.files && input.files.length) {
      input.value = '';                 // annule le nouveau fichier (retour à l'image actuelle s'il y en a une)
    } else if (current) {
      removed = true;                   // supprime l'image enregistrée au prochain « Enregistrer »
      removeFlag.value = '1';
    }
    refresh();
  });

  // Glisser-déposer sur toute la zone
  ['dragenter', 'dragover'].forEach(function (type) {
    box.addEventListener(type, function (event) { event.preventDefault(); zone.classList.add('drag'); });
  });
  ['dragleave', 'drop'].forEach(function (type) {
    box.addEventListener(type, function () { zone.classList.remove('drag'); });
  });
  box.addEventListener('drop', function (event) {
    event.preventDefault();
    var file = event.dataTransfer && event.dataTransfer.files[0];
    if (!file) { return; }
    try {
      var transfer = new DataTransfer();
      transfer.items.add(file);
      input.files = transfer.files;     // pour que le fichier soit bien envoyé avec le formulaire
    } catch (e) { /* très vieux navigateur : le clic reste disponible */ }
    accept(file);
  });

  refresh();
})();
