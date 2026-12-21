# Module Forum et publications : CRUD et règles métier (Suivi 2)

## 1. Entités et jointure

| Table | Rôle | Clés |
|---|---|---|
| `forums` | Thème du forum (créé par l'administrateur) | `id`, `name` unique, `status` (`open` / `closed`), `created_by` → `users.id` |
| `publications` | Message d'un membre dans un thème | `id`, **`forum_id` → `forums.id`** (jointure), `user_id` → `users.id`, `status` (`published` / `pending` / `hidden`) |
| `publication_reports` | Signalements (règle avancée RA4) | clé primaire (`publication_id`, `user_id`) : un signalement par membre |

Jointure principale, utilisée dans toutes les listes (`PublicationController::SELECT_WITH_JOINS`) :

```sql
SELECT p.*, f.name AS forum_name, CONCAT(u.prenom, ' ', u.nom) AS author_name, ...
FROM publications p
INNER JOIN forums f ON f.id = p.forum_id
INNER JOIN users  u ON u.id = p.user_id
```

Les listes de thèmes utilisent `LEFT JOIN publications ... GROUP BY f.id` pour compter les publications.

## 2. CRUD réalisé

| | Front Office | Back Office |
|---|---|---|
| **Forum (thème)** | Liste et recherche des thèmes, page d'un thème avec ses publications (recherche, pagination) | Liste filtrée (recherche, statut), fiche du thème avec toutes ses publications, ajout, modification, suppression, ouverture/fermeture |
| **Publication** | Lire, publier, modifier (24 h), supprimer, « Mes publications », signaler | Liste filtrée (recherche titre/contenu/auteur, thème, statut, signalées) avec pagination, ajout, modification (y compris le statut), suppression, approbation, masquage |

Architecture respectée : `Models/ForumModel.php` et `Models/PublicationModel.php` = attributs privés + getters/setters (POO, aucune requête SQL) ; requêtes **PDO préparées** dans `ForumController` et `PublicationController` ; vues dans `Views/pages/front/forum` et `Views/pages/back/forum`.

## 3. Validation des formulaires (JavaScript + PHP)

Aucun attribut HTML5 de validation (`required`, `maxlength`, `pattern`…). Les mêmes règles sont écrites deux fois :

- **JavaScript** : `app/Views/assets/js/forum.js` (moteur commun `PSValidator`), erreur affichée sous chaque champ, compteurs de caractères.
- **PHP** : `ForumController::validate()` et `PublicationController::validate()`. C'est cette validation qui protège réellement l'application (testée avec JavaScript désactivé).

| Champ | Règle |
|---|---|
| Nom du thème | obligatoire, 3 à 80 caractères, commence par une lettre ou un chiffre, symboles limités à `& ' , . - ( )`, unique |
| Description du thème | obligatoire, 10 à 500 caractères, sans `<` ni `>` |
| Statut du thème | `open` ou `closed` |
| Thème d'une publication | obligatoire, doit exister (et être ouvert en Front Office) |
| Titre | obligatoire, 5 à 160 caractères, sans `<` ni `>`, au moins 3 lettres, pas entièrement en majuscules, sans mot interdit |
| Message | obligatoire, 20 à 5000 caractères, sans mot interdit |
| Motif de signalement | `spam`, `insulte`, `arnaque` ou `hors_sujet` |
| Recherche | facultative, 100 caractères maximum, sans `<` ni `>` |

## 4. Règles métier simples

| # | Règle | Où |
|---|---|---|
| RS1 | Deux thèmes ne peuvent pas avoir le même nom (sans tenir compte des majuscules ni des accents) | `ForumController::nameTaken()` + `UNIQUE` |
| RS2 | Seul l'administrateur (permission `forum.moderate`) crée, modifie, ferme ou supprime un thème | `AuthController::requirePermission()` |
| RS3 | Un thème qui contient des publications ne peut pas être supprimé : il faut le fermer | `ForumController::delete()` + `ON DELETE RESTRICT` |
| RS4 | Un thème fermé reste lisible mais n'accepte plus de publication (il n'est pas proposé dans le formulaire, et un envoi forcé est refusé côté serveur). L'administrateur peut y publier des annonces officielles | `PublicationController::validate()` |
| RS5 | Il faut être connecté avec un profil automobiliste ou propriétaire pour publier ; un visiteur ou un technicien peut seulement lire | `requirePostPermission()` |
| RS6 | En Front Office, un membre ne modifie et ne supprime que ses propres publications (sinon erreur 403) | `requireOwner()` |
| RS7 | L'auteur peut modifier sa publication pendant **24 heures** ; ensuite il peut seulement la supprimer | `PublicationModel::isWithinEditWindow()` |
| RS8 | Un même auteur ne publie pas deux fois le même titre dans un même thème | `isDuplicate()` |
| RS9 | Les publications en attente ou masquées ne sont visibles que par leur auteur et les modérateurs | `PublicationController::show()` |

## 5. Règles métier avancées (valeur ajoutée pour ParkShare)

| # | Règle | Intérêt pour ParkShare |
|---|---|---|
| RA1 | **Modération anti-arnaque** : une publication qui contient un numéro de téléphone tunisien, une adresse email ou un lien externe est enregistrée **en attente** et n'est visible qu'après validation d'un modérateur. L'auteur est prévenu dès la saisie (avertissement JavaScript) puis après l'envoi. | Les réservations et les paiements doivent passer par ParkShare : un « louez en direct, appelez-moi » est la porte d'entrée des arnaques et fait perdre la commission de la plateforme. |
| RA2 | **Filtre de mots interdits** : un titre ou un message insultant est refusé (comparaison sans accents ni majuscules). Liste dans `PublicationController::BANNED_WORDS`. | Garder un forum respectueux entre propriétaires et automobilistes. |
| RA3 | **Anti-flood** : au plus 3 publications par membre toutes les 10 minutes. | Bloque le spam et les robots. |
| RA4 | **Signalements communautaires** : un membre signale une publication (une seule fois, jamais la sienne, avec un motif). Au **3e signalement**, la publication est masquée automatiquement et remonte dans la file de modération. Approuver une publication efface ses signalements. | La communauté modère elle-même, l'administrateur traite seulement les cas signalés. |
| RA5 | **Tableau de modération** : compteurs (publiées, en attente, masquées, signalées) et liste triée avec les publications en attente en premier. | L'administrateur voit tout de suite ce qui demande une action. |

Les seuils sont des constantes faciles à ajuster : `EDIT_WINDOW_HOURS`, `FLOOD_MAX`, `FLOOD_MINUTES`, `REPORT_THRESHOLD` dans `PublicationController`.

### Idées à discuter en coaching (non implémentées)

- Lier une discussion à une place de parking ou à un événement (clé étrangère vers le module de Malek / d'Amenallah) pour afficher les questions sur la fiche du parking.
- Réputation des membres : un membre dont les publications ne sont jamais signalées publie sans passer par la modération RA1.
- Fermeture automatique des thèmes sans activité depuis 6 mois.
- Analyse de sentiment des publications pour alerter un propriétaire quand son parking reçoit des avis négatifs.

## 6. Routes et permissions

| Route (`index.php?action=`) | Accès |
|---|---|
| `forum`, `forum_show`, `publication_show` | public |
| `forum_mine`, `publication_create`, `publication_edit`, `publication_delete`, `publication_report` | `forum.post` (automobiliste, propriétaire) ou `forum.moderate` |
| `admin_forum`, `admin_forum_show`, `forum_create`, `forum_edit`, `forum_delete`, `forum_toggle` | `forum.moderate` (admin) |
| `admin_publications`, `admin_publication_create`, `admin_publication_edit`, `admin_publication_delete`, `publication_moderate` | `forum.moderate` (admin) |

Toutes les actions qui modifient des données sont en **POST** avec **jeton CSRF**.

## 7. Installation et test rapide

1. Importer `database/parkshare.sql`, puis `database/forum.sql` (phpMyAdmin → onglet SQL). `forum.sql` recrée uniquement les tables du forum.
2. Front Office : `index.php?action=forum` (compte `client@parkshare.tn` / `Client@2026`).
3. Back Office : `index.php?action=admin_forum` (compte `admin@parkshare.tn` / `Admin@2026`).

Scénarios à montrer pendant la séance :

- Publier un message avec « appelez-moi au 22 123 456 » → il passe **en attente** (RA1), visible dans « Mes publications » et dans le Back Office.
- Publier 4 messages de suite → le 4e est refusé (RA3).
- Se connecter avec 3 comptes différents et signaler la même publication → elle est masquée (RA4).
- Essayer de supprimer « Conseils & entraide » dans le Back Office → refusé (RS3) ; fermer le thème → il disparaît du formulaire de publication (RS4).
- Désactiver JavaScript et envoyer un formulaire vide → les mêmes messages d'erreur viennent du PHP.

## 8. Version 2 : fil d'actualité, images, J'aime, commentaires et assistant

La recherche par mot-clé du Front Office est remplacée par un **fil d'actualité** (style réseau social) : bloc « Quoi de neuf ? » pour publier, publications avec image, J'aime et commentaires, thèmes dans la colonne de gauche, règles et assistant à droite. Le Back Office garde ses filtres.

### Nouvelles tables

| Table | Rôle | Clés |
|---|---|---|
| `publications.image` | Chemin de l'image jointe (facultative) | `uploads/forum/<nom aléatoire>.<ext>` |
| `publication_likes` | Mentions « J'aime » | clé primaire (`publication_id`, `user_id`) : un J'aime par membre |
| `publication_comments` | Commentaires | `publication_id` → `publications.id`, `user_id` → `users.id` (jointures) |

`database/forum.sql` ajoute ces éléments sans effacer les données existantes (il peut être relancé).

### Nouvelles règles métier

| # | Règle |
|---|---|
| RS10 | Image facultative : JPG, PNG, WEBP ou GIF, 2 Mo maximum, entre 50 et 6000 pixels. Le type est vérifié sur le contenu du fichier (`getimagesize`), pas sur son nom : un fichier PHP renommé en `.png` est refusé. Le fichier est renommé avec un nom aléatoire, et le dossier `uploads/forum` interdit l'exécution de PHP. |
| RS11 | L'image suit la publication : remplacée ou retirée en modification (dans les 24 h), supprimée du disque quand la publication est supprimée. |
| RS12 | Un membre aime une publication une seule fois ; un second clic retire la mention. On ne peut pas aimer une publication en attente ou masquée. |
| RS13 | Commentaire : 2 à 1000 caractères, sans `<` `>`, sans mot interdit, **sans numéro de téléphone ni email** (même logique anti-arnaque que RA1). |
| RS14 | Pas de commentaire sur une publication en attente/masquée ni dans un thème fermé. |
| RS15 | Un membre supprime ses propres commentaires ; un modérateur peut supprimer tous les commentaires (Front Office et page « Commentaires » du Back Office). |
| RA6 | Anti-flood des commentaires : au plus 5 commentaires par minute. |
| RA7 | **Assistant du forum (chatbot)** : répond aux questions fréquentes (publier, images, modifier, signaler, règles, réservation, tarifs…) et propose jusqu'à 3 publications du forum qui correspondent aux mots de la question (recherche PDO avec score sur le titre). |

Les J'aime, les commentaires et l'assistant fonctionnent sans recharger la page (JavaScript `fetch`, réponse JSON) et aussi **sans JavaScript** (envoi classique du formulaire).

### Nouvelles routes

| Route | Accès |
|---|---|
| `publication_like`, `comment_create`, `comment_delete` | `forum.post` ou `forum.moderate` |
| `forum_chatbot` | public (POST avec jeton CSRF) |
| `admin_comments`, `admin_comment_delete` | `forum.moderate` |

### Thème « Autre… » (proposé par un membre)

| # | Règle |
|---|---|
| RS16 | Dans le choix du thème, l'option **« Autre… »** affiche un champ libre. Le nom suit les mêmes règles qu'un thème du Back Office (3 à 80 caractères, commence par une lettre ou un chiffre). |
| RS17 | Si un thème porte déjà ce nom (sans tenir compte des majuscules ni des accents), la publication y est rangée : pas de doublon. Si ce thème est fermé, la publication est refusée. Sinon le thème est créé (ouvert, créé par le membre) et apparaît dans la liste des thèmes. |
| RA8 | Un membre peut créer au plus **3 nouveaux thèmes par jour** (limite anti-spam, sans limite pour l'administrateur). |

La règle RS2 devient : seul l'administrateur modifie, ferme ou supprime un thème ; les membres peuvent seulement en proposer un nouveau via « Autre… ».
