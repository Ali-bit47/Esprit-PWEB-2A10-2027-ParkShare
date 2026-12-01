# Organisation Git et GitHub Project · ParkShare

Objectif de la validation : un travail **réellement collaboratif**, des contributions **traçables** par membre, et **toutes les fonctionnalités intégrées** sur une seule machine.

---

## 1. Branches

```
main                         ← version stable, utilisée le jour de la validation
├── feature/gestion-utilisateurs
├── feature/places-reservations
├── feature/forum-publications
├── feature/entretien-traitement
├── feature/evenements-reservations
└── feature/categorie-materiel
```

- Personne ne pousse directement sur `main` (activer la protection de branche : *Settings → Branches → Add rule → Require a pull request*).
- Chaque membre travaille sur la branche de son module.
- Le module commun Gestion des utilisateurs : une sous-tâche par membre, chacun sur sa branche `feature/utilisateurs-<tache>` (ex. `feature/utilisateurs-crud`, `feature/utilisateurs-roles`).

## 2. Cycle de travail d’un membre

```bash
# Récupérer le projet (une seule fois)
git clone https://github.com/<organisation>/<nom-du-repo>.git
cd <nom-du-repo>

# Créer sa branche à partir de main à jour
git checkout main
git pull origin main
git checkout -b feature/places-reservations

# Travailler, puis enregistrer par petites étapes
git add app/Controllers/PlaceController.php app/Views/pages/back/places/
git commit -m "feat(places): ajout du CRUD des places de parking"

# Se remettre à jour avec main avant d'envoyer (évite les conflits le jour J)
git fetch origin
git merge origin/main
git push -u origin feature/places-reservations
```

Puis ouvrir une **Pull Request** `feature/places-reservations → main` sur GitHub, la faire relire par un autre membre, et fusionner.

### Messages de commit

| Préfixe | Usage | Exemple |
|---|---|---|
| `feat` | nouvelle fonctionnalité | `feat(utilisateurs): blocage et déblocage d'un compte` |
| `fix` | correction | `fix(auth): message générique en cas d'échec de connexion` |
| `style` | CSS / affichage | `style(back): tableau des utilisateurs responsive` |
| `docs` | documentation | `docs: étapes d'installation dans le README` |
| `refactor` | réorganisation sans changement visible | `refactor: extraction du header en partial` |

## 3. Fichiers partagés : attention aux conflits

Ces fichiers sont modifiés par tout le monde : faire des modifications **courtes**, et toujours `git merge origin/main` avant de pousser.

| Fichier | Ce que chacun y ajoute |
|---|---|
| `app/routes.php` | la ou les lignes de son module |
| `config/permissions.php` | ses permissions |
| `app/Views/partials/sidebar.php` | rien : les liens existent déjà |
| `app/Views/assets/js/forms.js` | un bloc `PSValidator.attach('form-...')` |
| `database/` | **un fichier SQL par module** (ex. `database/places.sql`) plutôt que de modifier `parkshare.sql` |

En cas de conflit : ouvrir le fichier, garder **les deux** blocs entre `<<<<<<<` et `>>>>>>>`, supprimer les marqueurs, puis `git add` et `git commit`.

## 4. GitHub Project Board

*Repository → Projects → New project → Board*, colonnes : **À faire · En cours · En revue · Terminé**.

Une carte = une *issue* assignée à un membre, liée à sa Pull Request (écrire `Closes #12` dans la description de la PR pour fermer l’issue automatiquement).

### Exemple de cartes pour le module Gestion des utilisateurs

| Issue | Assignée à |
|---|---|
| Base de données : table `users` et comptes de démonstration | |
| Inscription avec hachage du mot de passe | |
| Connexion, déconnexion, expiration de session | |
| Rôles, permissions et page 403 | |
| CRUD des utilisateurs (Back Office) | |
| Recherche, filtres, pagination, export CSV | |
| Blocage / déblocage, verrouillage anti force brute | |
| Profil : modification, mot de passe, suppression du compte | |
| Contrôles de saisie JavaScript + PHP | |
| Protection CSRF, XSS, en-têtes HTTP | |
| Intégration des templates Front et Back (layouts, includes, partials) | |
| README | |

## 5. Préparer la machine de validation

La validation se fait sur **une seule machine** :

1. Fusionner toutes les Pull Requests dans `main`, puis sur la machine : `git clone` (ou `git pull origin main`).
2. Importer `database/parkshare.sql`, puis le fichier SQL de chaque module.
3. Vérifier `config/config.php` (identifiants MySQL de cette machine).
4. Tester chaque module avec chaque rôle (comptes du README) : connexion, accès refusés (403), formulaires invalides.
5. Vérifier sur GitHub l’onglet **Insights → Contributors** : chaque membre doit avoir des commits.
