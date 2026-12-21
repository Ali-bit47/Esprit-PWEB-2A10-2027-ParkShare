# ParkShare · Événements et réservations

Module de démonstration PHP/MySQL utilisable séparément du reste du projet.

1. Démarrer Apache et MySQL dans XAMPP.
2. Placer le dépôt dans le dossier servi par Apache.
3. Importer `evenements/database/demo.sql` dans phpMyAdmin. Le script utilise la base `parkshare_demo_evenements`.
4. Ouvrir `http://localhost/<dossier-du-depot>/evenements/public/`.

Le sélecteur de profils simule les rôles de la démo. Le compte MySQL local se configure dans `config/database.php`.

## Parcours de démonstration

- Avec Amina, proposer un événement, choisir une localité et un parking, puis sélectionner les places libres sur le plan.
- Avec le profil Admin, confirmer et publier la proposition.
- Avec Youssef, ouvrir l’événement et tester la réservation par nombre de places. Le lien invités du plan permet de sélectionner une place mise à disposition par l’organisateur.

## Organisation

- `models/` contient les attributs, constructeurs, getters et setters.
- `controllers/` contient les actions, le CRUD et les règles métier des événements, des réservations et du parking.
- `views/` contient l’affichage. `public/controle-saisie.js` valide les formulaires dans le navigateur.
- `config/` contient la connexion PDO et le chargement des fichiers.

Les localités proviennent du catalogue [GeoNames](https://www.geonames.org/) sous licence CC BY 4.0, avec un complément pour les Berges du Lac. Le fond de carte utilise Leaflet et OpenStreetMap. Les noms, visuels et disponibilités des parkings servent à la démonstration.
