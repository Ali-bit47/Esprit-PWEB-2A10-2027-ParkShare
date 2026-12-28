# ParkShare · Événements et réservations

Module PHP/MySQL du site ParkShare. Il s’ouvre depuis le menu « Événements » du site et du back office.

1. Installer le site (voir le README à la racine), puis importer `database/evenements_module.sql` dans phpMyAdmin.
2. Ouvrir `index.php?action=evenements` pour les participants, ou `index.php?action=admin_evenements` avec un compte administrateur.

La connexion MySQL utilise `config/config.php` du site. La base s’appelle `parkshare_evenements`. environnement’environnement `PS_DB_EVENEMENTS` permet d’en choisir une autre.

Le module n’a pas de comptes à lui : il utilise la connexion du site. Les colonnes `reservations.participant`, `evenements.propose_par` et `preferences_participants.participant` contiennent le numéro du compte (`users.id`). Le nom, l’e-mail et le téléphone sont lus dans `users`. La gestion demande la permission `evenements.manage`.

## Réglages facultatifs (Windows)

- **E-mails par Gmail** : lancer `gmail.ps1 -Email adresse@gmail.com -Site http://localhost/ParkShare -Base parkshare` et coller un mot de passe d’application Google. Il est chiffré dans le profil Windows, jamais dans le projet. `rappels.ps1` crée alors la tâche Windows qui envoie les messages toutes les 5 minutes (`rappels.ps1 -Supprimer` pour l’enlever).
- **Fonctions IA** : lancer `connect-claude.ps1`, ou définir la variable d’environnement `ANTHROPIC_API_KEY`.

Sans ces réglages, le module fonctionne. Les e-mails restent en attente et les fonctions IA sont limitées.

## Lien avec le site

- `config/site.php` partage la session, le compte connecté et les permissions du site.
- `views/entete.php` et `views/pied.php` affichent la barre, le menu et le pied de page communs. Une modification de ces fichiers communs apparaît donc aussi ici.
- `public/site.php` reprend `base.css`, `front.css` et `back.css` pour ces éléments communs.
- `public/style.css` contient le reste, avec les couleurs de la charte.

## Parcours de démonstration

- Avec un premier compte, proposer un événement, choisir une localité et un parking, puis sélectionner les places libres sur le plan.
- Avec un compte administrateur, dans le back office, confirmer et publier la proposition.
- Avec un deuxième compte, ouvrir l’événement et demander deux places. Le formulaire propose des places voisines sur le plan. Les places séparées sont possibles sur demande. Le lien invités du plan permet aussi de sélectionner une place mise à disposition par l’organisateur.

## Fonctions de démonstration

- **Liste d’attente**. Lorsqu’un groupe de places se libère, la première demande reçoit une offre visible dans Mes réservations. Elle reste valable jusqu’à 30 minutes ou jusqu’au début de l’événement. L’expiration est traitée à la prochaine consultation de la fiche ou des réservations, ou lors d’une action sur la file.
- **Billet QR**. Le participant ouvre son billet dans Mes réservations. Dans Participants, l’admin peut scanner le QR si le navigateur le permet, ou saisir le code, puis valider l’arrivée.
- **Réservations dans le back office**. Dans Participants, l’admin peut ajouter une réservation pour un compte du site, changer le nom, le téléphone ou le nombre de places, la retirer, puis la supprimer définitivement. Voir controllers/ReservationsAdmin.php.
- **Estimation parking**. Le plan affiche le tarif, la durée, le prix par place et un total mis à jour à chaque place. Le tarif de démonstration est de 2 DT en extérieur ou 3 DT en intérieur par place et par heure.
- **Occupation simulée**. Les parkings de démo ont des étages presque pleins, partagés ou vides. Le calcul dépend du parking, de l’étage et du jour, sans rien écrire dans la base. Voir **occupationDemo()** dans models/ParkingRepository.php.
- **Annulation d’une proposition**. Tant que l’admin n’a pas répondu, l’organisateur peut retirer sa proposition depuis Mes propositions avec « Annuler ». Ses places de parking sont libérées et la proposition disparaît de sa liste. L’admin la garde dans la gestion des événements, avec le statut Annulé.
- **Modification des places**. Le formulaire de modification contient le plan du parking, pour l’organisateur (brouillon ou proposition en attente) et pour l’admin. Les places sont enregistrées avec le reste, en une seule fois. Les places déjà attribuées ne peuvent pas être retirées.
- **Refus d’une proposition**. L’admin saisit un motif. L’organisateur le retrouve dans Mes propositions et peut corriger et renvoyer l’événement.

## Organisation

- `models/` contient les attributs, constructeurs, getters et setters.
- `controllers/` contient les actions, le CRUD et les règles métier des événements, des réservations et du parking.
- `views/` contient l’affichage. `public/controle-saisie.js` valide les formulaires dans le navigateur.
- `config/` contient la connexion PDO et le chargement des fichiers.

Les localités proviennent du catalogue [GeoNames](https://www.geonames.org/) sous licence CC BY 4.0, avec un complément pour les Berges du Lac. Le fond de carte utilise Leaflet et OpenStreetMap. Les noms, visuels et disponibilités des parkings servent à la démonstration.
