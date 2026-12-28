# Module Événements et réservations

Entités : **Evenement** (table `evenements`) et **ReservationEvenement** (table `reservations`), dans la base `parkshare_evenements`.

---

## 1. CRUD

### Événement

| Action | Front Office (membre) | Back Office (administrateur) |
|---|---|---|
| Créer | Proposer un événement | Ajouter un événement, dupliquer |
| Lire | Explorer, fiche, Mes propositions | Gestion des événements, recherche, filtres, export CSV |
| Modifier | Modifier sa proposition | Modifier, confirmer, refuser avec un motif |
| Supprimer | Annuler sa proposition en attente (statut `annule`) | Supprimer définitivement, seul ou en lot |

### Réservation

| Action | Front Office (membre) | Back Office (administrateur) |
|---|---|---|
| Créer | Réserver, rejoindre la liste d’attente | Participants, bouton **Ajouter** |
| Lire | Mes réservations, billet QR | Participants, recherche, filtres, export CSV |
| Modifier | Changer ses coordonnées ou ses places de parking | Bouton **Modifier** : nom, téléphone, nombre de places |
| Supprimer | Libérer sa place (statut `annulee`) | **Retirer** (statut `annulee`), puis **Supprimer** définitivement |

---

## 2. Jointure

Une réservation appartient à un seul événement. Un événement a plusieurs réservations.

- Clé étrangère : `reservations.evenement_id` → `evenements.id`.
- `UNIQUE (evenement_id, participant)` : un compte a une seule réservation par événement.
- Exemple dans `evenements()` : `evenements LEFT JOIN reservations` avec `SUM(r.quantite)` calcule les places réservées de chaque événement. `LEFT JOIN` garde les événements sans réservation.
- `reservationsParticipant()` part des réservations et utilise `JOIN evenements` pour afficher le titre, le lieu et la date dans Mes réservations.

---

## 3. Où se trouve le code

| Fichier de `evenements/` | Rôle |
|---|---|
| `models/EvenementModel.php`, `models/ReservationModel.php`, `models/ParkingModel.php` | Représentation des événements, réservations et parkings |
| `controllers/EvenementController.php`, `controllers/ParkingController.php` | Traitement des requêtes, contrôle des droits et transactions |
| `models/EvenementRepository.php`, `models/ParkingRepository.php` | Lecture et écriture des événements, quotas et places |
| `models/ReservationRepository.php`, `models/BilletRepository.php` | Réservations, liste d’attente et billets QR |
| `controllers/ReservationsAdmin.php` | Ajouter, modifier et supprimer une réservation dans le back office |
| `services/` | Assistant IA, chatbot, recherche, recommandations, modération et e-mails |
| `views/` | Formulaires, pages, plans et gabarits des e-mails |
| `config/bootstrap.php` | Chargement des composants du module |
| `public/controle-saisie.js`, `public/reservation-coordonnees.js`, `public/reservations-admin.js` | Contrôle de saisie en JavaScript |

---

## 4. Règles métier

1. Une réservation demande un événement **publié** et **à venir**.
2. Le total des places réservées ne dépasse jamais la **capacité**.
3. Une place de parking ne peut être attribuée qu’à une seule réservation.
4. Quand une place se libère, la première personne de la **liste d’attente** reçoit une offre valable 30 minutes au plus.
5. Chaque place a son propre **billet QR**. Un billet ne sert qu’une fois.
6. Une réservation dont le participant est arrivé ne peut plus être modifiée.
7. Une réservation active ne se supprime pas directement : il faut d’abord l’annuler.
8. La capacité d’un événement ne peut pas descendre sous le nombre de places confirmées.

L’événement est verrouillé pendant l’enregistrement (`SELECT … FOR UPDATE` dans une transaction). Deux personnes ne peuvent donc pas prendre la dernière place en même temps.

---

## 5. Contrôle de saisie

Chaque formulaire est vérifié en JavaScript pour aider la personne, puis en PHP avant l’enregistrement. PHP décide toujours, car JavaScript peut être désactivé.

| Champ | Règle |
|---|---|
| Titre, lieu | Obligatoires, 150 caractères maximum |
| Date et heure | Obligatoires, dans le futur pour publier, fin après le début |
| Prénom, nom | Obligatoires, lettres, tiret ou apostrophe, 80 caractères maximum |
| Téléphone | 8 chiffres |
| Nombre de places | Entre 1 et la capacité, et pas plus que les places restantes |
| E-mail (ajout par l’administrateur) | Adresse valide d’un compte actif du site |
| Motif de refus | Obligatoire, 500 caractères maximum |

Sécurité : requêtes préparées PDO, `htmlspecialchars()` à l’affichage avec `e()`, jeton CSRF dans les formulaires, permission `evenements.manage` pour le back office.

---

## 6. Scénario de démonstration

Préparer deux fenêtres : une avec le compte client, une fenêtre privée avec le compte administrateur.

1. **Client** : Événements, Proposer un événement. Envoyer d’abord le formulaire vide pour montrer les messages, puis le remplir et choisir les places de parking.
2. **Admin** : Gestion des événements. Refuser avec un motif ou confirmer la proposition. Elle apparaît dans Explorer.
3. **Client** : ouvrir un événement publié et réserver deux places sur le plan. Montrer le billet QR dans Mes réservations.
4. **Admin** : ouvrir Participants. Ajouter une réservation avec l’e-mail d’un autre compte.
5. **Admin** : modifier cette réservation, par exemple passer d’une à trois places. Essayer aussi un nombre trop grand pour montrer le refus.
6. **Admin** : retirer la réservation, puis la supprimer définitivement.
7. **Admin** : marquer le client comme arrivé avec son billet.
