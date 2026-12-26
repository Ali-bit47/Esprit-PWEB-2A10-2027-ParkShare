/**
 * ParkShare — règles de validation de chaque formulaire (côté client).
 * Les mêmes règles existent côté serveur dans AuthController::validateUserInput() :
 * JavaScript améliore le confort, PHP garantit la sécurité.
 */
(function () {
  'use strict';
  if (!window.PSValidator) { return; }

  var NAME_RE = /^[\p{L}][\p{L} '\-]{1,49}$/u;
  var USERNAME_RE = /^[a-zA-Z0-9._\-]{3,50}$/;

  var nom = [
    ['required', 'Le nom est obligatoire.'],
    ['pattern', NAME_RE, 'Le nom doit contenir de 2 à 50 lettres (espaces, tirets et apostrophes acceptés).']
  ];
  var prenom = [
    ['required', 'Le prénom est obligatoire.'],
    ['pattern', NAME_RE, 'Le prénom doit contenir de 2 à 50 lettres (espaces, tirets et apostrophes acceptés).']
  ];
  var username = [
    ['required', 'Le nom d’utilisateur est obligatoire.'],
    ['pattern', USERNAME_RE, 'De 3 à 50 caractères : lettres, chiffres, point, _ ou - uniquement.']
  ];
  var email = [
    ['required', 'L’adresse email est obligatoire.'],
    ['email', 'Adresse email invalide (exemple : nom@domaine.tn).']
  ];
  var telephone = [
    ['required', 'Le numéro de téléphone est obligatoire.'],
    ['phoneTN', 'Numéro tunisien invalide : 8 chiffres (exemple : 22 123 456).']
  ];
  var passwordRequired = [
    ['required', 'Le mot de passe est obligatoire.'],
    ['strongPassword', 'Entre 8 et 72 caractères, avec au moins une majuscule, une minuscule et un chiffre.']
  ];
  var passwordOptional = [
    ['optional'],
    ['strongPassword', 'Entre 8 et 72 caractères, avec au moins une majuscule, une minuscule et un chiffre.']
  ];
  var confirmation = [
    ['custom', function (v, form) { return form.elements.password.value === '' || v !== ''; }, 'Confirmez le mot de passe.'],
    ['match', 'password', 'Les deux mots de passe ne correspondent pas.']
  ];

  // ---------- Inscription ----------
  PSValidator.attach('form-register', {
    nom: nom, prenom: prenom, username: username, email: email, telephone: telephone,
    role: [['required', 'Choisissez votre profil.'], ['oneOf', ['client', 'proprietaire'], 'Profil invalide.']],
    password: passwordRequired,
    password_confirm: confirmation,
    terms: [['required', 'Vous devez accepter les conditions d’utilisation.']]
  });

  // ---------- Connexion ----------
  PSValidator.attach('form-login', {
    email: [['required', 'Veuillez saisir votre adresse email.'], ['email', 'Adresse email invalide.']],
    password: [['required', 'Veuillez saisir votre mot de passe.']]
  });

  // ---------- Back Office : ajout / modification d'un utilisateur ----------
  var userForm = document.getElementById('form-user');
  if (userForm) {
    var editMode = userForm.getAttribute('data-mode') === 'edit';
    PSValidator.attach('form-user', {
      nom: nom, prenom: prenom, username: username, email: email, telephone: telephone,
      role: [['required', 'Choisissez un rôle.'], ['oneOf', ['client', 'proprietaire', 'technicien', 'admin'], 'Rôle invalide.']],
      statut: [['required', 'Choisissez un statut.'], ['oneOf', ['actif', 'bloque'], 'Statut invalide.']],
      password: editMode ? passwordOptional : passwordRequired,
      password_confirm: confirmation
    });
  }

  // ---------- Mon profil ----------
  PSValidator.attach('form-profile', {
    nom: nom, prenom: prenom, username: username, email: email, telephone: telephone
  });

  // ---------- Changer le mot de passe ----------
  PSValidator.attach('form-password', {
    current_password: [['required', 'Saisissez votre mot de passe actuel.']],
    password: passwordRequired.concat([['different', 'current_password', 'Le nouveau mot de passe doit être différent de l’actuel.']]),
    password_confirm: confirmation
  });

  // ---------- Suppression de son compte ----------
  PSValidator.attach('form-delete-account', {
    confirm_password: [['required', 'Saisissez votre mot de passe pour confirmer.']]
  });

  // ---------- Recherche de place (accueil) ----------
  PSValidator.attach('form-search', {
    lieu: [
      ['required', 'Indiquez un quartier ou une adresse.'],
      ['minLen', 2, 'Au moins 2 caractères.'],
      ['maxLen', 100, '100 caractères maximum.'],
      ['pattern', /^[\p{L}0-9 '\-,.]+$/u, 'Caractères non autorisés.']
    ],
    date: [
      ['required', 'Choisissez une date.'],
      ['futureDate', 'Date invalide : format JJ/MM/AAAA, aujourd’hui ou plus tard.']
    ],
    duree: [['required', 'Choisissez une durée.'], ['oneOf', ['1', '2', '3', '4', '6', '8', '12', '24'], 'Durée invalide.']]
  });

  // ---------- Filtres de la liste des utilisateurs ----------
  PSValidator.attach('form-filters', {
    q: [['optional'], ['maxLen', 100, '100 caractères maximum.'], ['pattern', /^[^<>]*$/, 'Les caractères < et > ne sont pas autorisés.']]
  });

  // ---------- Back Office : Prestataire ----------
  var prestataireNameRe = /^[\p{L}0-9][\p{L}0-9 '\-\.]{1,119}$/u;
  var emailRe = /^[^\s@]+@[^\s@]+\.[a-zA-Z]{2,}$/;
  var urlRe = /^(https?:\/\/)?([\w\-]+\.)+[\w\-]+(\/[\w\-._~:\/?#[\]@!$&'()*+,;%=]*)?$/i;

  PSValidator.attach('form-prestataire', {
    nom: [
      ['required', 'Le nom du prestataire est obligatoire.'],
      ['pattern', prestataireNameRe, 'Nom invalide (2 à 120 caractères : lettres, chiffres, espaces, - . et apostrophes).']
    ],
    email: [
      ['required', 'L\'email est obligatoire.'],
      ['pattern', emailRe, 'Email invalide.']
    ],
    telephone: [
      ['required', 'Le téléphone est obligatoire.'],
      // phoneTN ignore espaces, points et tirets (« 22 123 456 »), comme le serveur
      ['phoneTN', 'Numéro tunisien invalide : 8 chiffres commençant par 2,3,4,5,7 ou 9.']
    ],
    site_web: [
      ['optional'],
      ['pattern', urlRe, 'URL invalide (ex: https://example.com).']
    ],
    statut: [
      ['required', 'Choisissez un statut.'],
      ['oneOf', ['actif', 'inactif'], 'Statut invalide.']
    ],
    'service_ids[]': [
      ['optional']
    ]
  });

  // ---------- Back Office : Service ----------
  var serviceNameRe = /^[\p{L}0-9][\p{L}0-9 '\-\.]{1,119}$/u;
  var prixRe = /^\d+(\.\d{1,2})?$/;

  PSValidator.attach('form-service', {
    nom: [
      ['required', 'Le nom du service est obligatoire.'],
      ['pattern', serviceNameRe, 'Nom invalide (2 à 120 caractères : lettres, chiffres, espaces, - . et apostrophes).']
    ],
    prix: [
      ['optional'], // vide = 0,00 côté serveur
      ['pattern', prixRe, 'Prix invalide (ex: 150.00).']
    ],
    unite: [
      ['required', 'Choisissez une unité.'],
      ['oneOf', ['forfait', 'heure', 'jour', 'mois'], 'Unité invalide.']
    ],
    statut: [
      ['required', 'Choisissez un statut.'],
      ['oneOf', ['actif', 'inactif'], 'Statut invalide.']
    ],
    'prestataire_ids[]': [
      ['optional']
    ]
  });

  // ---------- Front Office : recommandation de service ----------
  PSValidator.attach('form-recommandation', {
    titre: [
      ['required', 'Le titre du service souhaité est obligatoire.'],
      ['pattern', serviceNameRe, 'Titre invalide (2 à 120 caractères : lettres, chiffres, espaces, - . et apostrophes).']
    ],
    email: [
      ['required', 'Votre adresse email est obligatoire.'],
      ['email', 'Adresse email invalide (exemple : nom@domaine.tn).']
    ],
    description: [
      ['required', 'Décrivez le service souhaité.'],
      ['minLen', 10, 'La description doit contenir au moins 10 caractères.'],
      ['maxLen', 2000, '2000 caractères maximum.']
    ]
  });
})();

// ---------- Recherche rapide (barre du haut du Back Office) ----------
if (window.PSValidator) {
  PSValidator.attach('form-header-search', {
    q: [['optional'], ['maxLen', 100, '100 caractères maximum.'], ['pattern', /^[^<>]*$/, 'Caractères < et > interdits.']]
  });
}
