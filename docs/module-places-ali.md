# Module Places de parking et réservations (Ali)

## Ce que fait le module
- **Propriétaire** : publie un parking (adresse choisie sur la carte, tarif, photo facultative), puis **dessine son plan** dans un éditeur
  (grille : places standard / PMR / électrique / moto / hors service, **entrée**, **sortie**, allées). Il **nomme les places comme il veut**
  (outil « Nommer une place » : A1, A2, VIP…) ; sans nom choisi, la numérotation automatique par rangée s'applique (préfixe facultatif) et chaque type de place a son tarif.
- **Client** : recherche (lieu, date, heure, durée, tri prix/distance, filtres), carte des résultats, puis **choisit sa place sur le plan**
  (libre / occupée / sa place), voit le total, réserve. « Mes réservations », annulation.
- **Administrateur** : voit tous les parkings, leurs propriétaires, toutes les réservations ; peut modifier n'importe quel parking.

## Fichiers du module (uniquement ceux-ci)
| Rôle | Fichiers |
|---|---|
| Contrôleurs (requête → modèle → vue, aucun SQL) | `app/Controllers/PlaceController.php`, `app/Controllers/ReservationController.php`, `app/Controllers/AllowsMap.php` (trait CSP des pages avec carte) |
| Modèles (données, règles métier, SQL) | `app/Models/PlaceModel.php` (parkings), `PlaceSpot.php` (place), `PlanModel.php` (plan : lecture, validation, numérotation, enregistrement), `PhotoModel.php` (photo), `ReservationModel.php` (créneau, validation, réservation, listes) |
| Vues Front | `app/Views/pages/front/places/index.php`, `app/Views/pages/front/reservations/{form,mine,received,show}.php` |
| Vues Back / gestion | `app/Views/pages/back/places/{index,form,plan}.php` |
| Assets | `css/places.css`, `js/places-forms.js`, `js/places-map.js`, `js/places-plan.js`, `js/places-seats.js`, `uploads/places/` (photos) |
| Base de données | `database/places.sql` (tables `parkings`, `places_parking`, `plan_elements`, `reservations_parking`) |

## Fichiers communs modifiés (à signaler à l'équipe)
| Fichier | Modification |
|---|---|
| `app/routes.php` | routes du module (voir ci-dessous) |
| `app/Controllers/HomeController.php` | transmet les données réelles de l'accueil (`PlaceModel::homeData()`) à la vue |
| `app/Views/pages/front/home.php` | la fausse carte et les parkings fictifs sont remplacés par la **vraie carte** (Leaflet/OpenStreetMap, prix dans les bulles) et les vrais parkings (`PlaceModel::homeData()`, transmis par `HomeController`) ; bouton « Louer ma place » → création d'un parking (propriétaire/admin), inscription (visiteur), profil (client) |
| `app/Views/includes/navbar.php` + `assets/css/front.css` | le rôle s'affiche à côté du prénom (pastille « Propriétaire », « Automobiliste »…) |

## Routes ajoutées dans `app/routes.php`
Les anciennes lignes `ModuleController` de `places`, `reservations` et `admin_places` sont remplacées par :
```php
'places'              => ['PlaceController', 'index'],
'mes_places'          => ['PlaceController', 'mine'],
'place_create'        => ['PlaceController', 'create'],
'place_edit'          => ['PlaceController', 'edit'],
'place_delete'        => ['PlaceController', 'delete'],
'place_plan'          => ['PlaceController', 'plan'],
'reservation_new'     => ['ReservationController', 'form'],
'reservation_store'   => ['ReservationController', 'store'],
'reservation_show'    => ['ReservationController', 'show'],
'reservation_cancel'  => ['ReservationController', 'cancel'],
'reservation_edit'    => ['ReservationController', 'edit'],
'reservation_delete'  => ['ReservationController', 'delete'],
'reservations_recues' => ['ReservationController', 'received'],
'reservations'        => ['ReservationController', 'mine'],      // Mes réservations
'admin_places'        => ['PlaceController', 'admin'],
'admin_reservations'  => ['ReservationController', 'admin'],
```
`config/permissions.php`, la navbar et la sidebar n'ont **pas** été modifiées (permissions existantes : `places.publish`, `places.manage`, `reservations.make`).
Les propriétaires accèdent à leurs parkings par le bouton « Gérer mes parkings » de la page Trouver une place.

> Attention : `reservations` (Mes réservations) est partagée avec le module Événements. Le module de l'événementiel
> peut ajouter ses réservations dans la même page, ou utiliser sa propre clé.

## QR code d'entrée
- Après sa réservation, le client voit un **QR code** (et un code de 16 caractères) sur la page de sa réservation et dans « Mes réservations » (bouton « QR code »).
- À l'entrée, le propriétaire le **scanne avec l'appareil photo de son téléphone** : la page « Valider une arrivée » s'ouvre (connexion propriétaire requise) et il clique sur « Valider l'arrivée ».
- Secours : « Réservations reçues » contient un champ pour saisir le code du client.
- Règles : arrivée valable de 30 minutes avant le début jusqu'à la fin ; une seule validation par réservation ; une réservation annulée est refusée ; après validation la réservation ne peut plus être annulée.
- Le QR contient l'adresse du site telle qu'elle est ouverte par le client. Pour scanner avec un téléphone sur XAMPP, ouvrir le site par l'adresse IP du PC (par exemple `http://192.168.1.20/parkshare-team/`) et non par `localhost`, avec le PC et le téléphone sur le même Wi-Fi.
- Fichiers : `app/Models/QrCode.php` (générateur écrit sans bibliothèque), routes `reservation_scan`, `reservation_arrival`, `reservation_check`.

## Installation
1. phpMyAdmin : importer `database/parkshare.sql` (si ce n'est pas déjà fait), puis `database/places.sql`. Base déjà importée avant l'ajout du QR code : importer seulement `database/places_qr_migration.sql` (ajoute la colonne `arrivee_le`).
2. Le dossier `app/Views/assets/uploads/places/` doit être accessible en écriture (XAMPP : c'est le cas par défaut).
3. Comptes de démonstration (mots de passe du script parkshare.sql) : `proprietaire@parkshare.tn` (Sarra, parking « Résidence Les Jardins du Lac »),
   `amine.jlassi@gmail.com` (Amine, « Garage privé Ennasr 2 »), `client@parkshare.tn`, `admin@parkshare.tn`.

## Sécurité
Requêtes préparées partout · jeton CSRF sur chaque POST · droits revérifiés à chaque action (un propriétaire ne touche que ses parkings,
un client ne voit que ses réservations) · réservation en transaction avec verrou (pas de double réservation) · photo contrôlée puis
ré-encodée (JPEG, nom aléatoire, scripts interdits dans le dossier) · carte : la politique CSP est assouplie uniquement sur les pages
avec carte, et uniquement pour unpkg (Leaflet) et OpenStreetMap · toutes les valeurs affichées sont échappées.

## Modification et suppression des réservations

- Modifier (`reservation_edit`, GET/POST) : client propriétaire de la réservation ou admin, tant qu'elle est confirmée, non terminée et sans arrivée validée. Coordonnées toujours modifiables ; créneau modifiable seulement si pas encore commencé (chevauchement revérifié en transaction, prix recalculé).
- Supprimer (`reservation_delete`, POST + CSRF) : réservation annulée ou terminée pour le client ; l'admin peut supprimer toutes les réservations. Une réservation confirmée doit d'abord être annulée.

## Respect du MVC

- Modèles : SQL, validation, règles métier, formatage des valeurs (prix, distance, URL de photo, libellés).
- Contrôleurs : lecture de la requête, droits, CSRF, appel des modèles, choix de la vue et des données transmises (listes de durées, d'heures, de types).
- Vues : affichage uniquement ; aucun appel statique à une classe modèle, aucun SQL.

## Architecture MVC de tout le projet

- Aucun SQL en dehors des modèles ; `UserModel` contient désormais l'accès à la table `users`, la validation et les règles métier des comptes.
- Les contrôleurs ne contiennent ni SQL ni HTML.
- Les vues n'appellent aucune classe modèle ni contrôleur et ne lisent aucune superglobale.
- Aucun commentaire dans le code (PHP, JS, CSS, SQL).
