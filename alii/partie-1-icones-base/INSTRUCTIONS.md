# Partie 1 · Système d'icônes, styles de base et README

**Responsable :** ____________________ · **Branche :** `feature/v2-icones-base` · **3 fichiers**

**Dépend de :** Aucune. **Cette PR doit être fusionnée en premier** : toutes les autres parties utilisent `icon()`.

## Ce que change cette partie

- `app/helpers.php` : nouvelles fonctions `icon('nom')` (icônes SVG intégrées) et `pw_toggle('champ')` (bouton œil des mots de passe).
- `assets/css/base.css` : styles des icônes, des boutons-icônes, des notifications, de la fenêtre de confirmation et du message d'erreur sur une ligne ; suppression des anciens styles `.alert`.
- `README.md` : nouvelle section « Interface » (icônes, notifications, recherche dynamique).

## Fichiers (ne modifier que ceux-ci)

- `app/helpers.php`
- `app/Views/assets/css/base.css`
- `README.md`

## Étapes

```bash
# 1. Partir de main à jour
git checkout main
git pull origin main
git checkout -b feature/v2-icones-base

# 2. Appliquer les changements (méthode recommandée : seules les lignes modifiées changent)
git apply --3way chemin/vers/partie-1-icones-base/partie-1.patch
git status
```

Si `git apply` refuse le patch : copie à la place le contenu du dossier `fichiers/` de cette partie à la racine du projet (mêmes chemins), puis vérifie avec `git diff` que tu n'écrases pas une modification de ton équipe.

```bash
# 3. Tester en local (XAMPP ou php -S localhost:8000), puis enregistrer
git add app/helpers.php app/Views/assets/css/base.css README.md
git commit -m "feat(ui): système d'icônes SVG, styles de base et README"
git push -u origin feature/v2-icones-base
```

## À tester avant d'ouvrir la Pull Request

- [ ] Le site s'affiche toujours (accueil, connexion, back office).
- [ ] Normal à ce stade : les messages flash et le bouton « Afficher » des mots de passe sont un peu moins bien stylés. Les PR 3, 5 et 6 les remplacent.

## Pull Request (à copier sur GitHub)

**Base :** `main` ← **Compare :** `feature/v2-icones-base`

**Titre :** Système d'icônes, styles de base et README

**Description :**

```
## Objectif
Système d'icônes, styles de base et README.

## Changements
- `app/helpers.php` : nouvelles fonctions `icon('nom')` (icônes SVG intégrées) et `pw_toggle('champ')` (bouton œil des mots de passe).
- `assets/css/base.css` : styles des icônes, des boutons-icônes, des notifications, de la fenêtre de confirmation et du message d'erreur sur une ligne ; suppression des anciens styles `.alert`.
- `README.md` : nouvelle section « Interface » (icônes, notifications, recherche dynamique).

## Comment tester
- Le site s'affiche toujours (accueil, connexion, back office).
- Normal à ce stade : les messages flash et le bouton « Afficher » des mots de passe sont un peu moins bien stylés. Les PR 3, 5 et 6 les remplacent.

## Dépendances
Aucune. Cette PR doit être fusionnée en premier : toutes les autres parties utilisent `icon()`.

Closes #<numéro de la carte du Project Board>
```

Demande la relecture d'un autre membre, puis fusionne quand c'est validé.

## Ce que tu dois savoir expliquer à la validation

- Pourquoi des icônes SVG écrites dans le code plutôt qu'une bibliothèque (Font Awesome…) : notre Content-Security-Policy (`default-src 'self'`) bloque les fichiers externes, et il n'y a rien à télécharger.
- `static $paths` : le tableau des icônes n'est créé qu'une fois par requête, même si `icon()` est appelée 50 fois.
