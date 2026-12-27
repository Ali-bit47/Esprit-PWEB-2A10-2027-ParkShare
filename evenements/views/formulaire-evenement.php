<?php
  // Un seul formulaire pour proposer, créer et modifier un événement, côté organisateur comme côté administrateur.
  $val = $saisie + ($event ?? []) + ['titre'=>'', 'lieu'=>'', 'date_debut'=>'', 'date_fin'=>null, 'statut'=>'a_valider'];
  if ($quotaEdition && !$val['date_fin']) $val['date_fin'] = $quotaEdition['fin'];
  $parkingObligatoire = !$id || $quotaExistant || !empty($event['parking_propose_id']);
  [$titreFormulaire, $introFormulaire] = match (true) {
      $revision => ['Modifier la proposition', 'Corrigez les informations de « ' . $event['titre'] . ' » et ses places de parking, puis enregistrez.'],
      $editionAdmin => ['Modifier un événement', 'Vous modifiez « ' . $event['titre'] . ' »' . ($planEditable ? ' et ses places de parking.' : '.')],
      $admin => ['Créer un événement', 'Préparez un événement sur ParkShare et associez-le à un parking.'],
      default => ['Proposer un événement', 'Préparez votre événement sur ParkShare et associez-le à un parking.'],
  };
  $lieuSaisi = $saisie['lieu'] ?? (($event['adresse_lieu'] ?? '') ?: $val['lieu']);
?>
<div class="proposition-entete">
  <span aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18"/></svg></span>
  <div><h1><?= $titreFormulaire ?></h1><p><?= e($introFormulaire) ?></p></div>
</div>
<div class="formulaire-retour">
  <?php if ($pageProposer): ?>
    <a class="bouton secondaire" href="?page=mes-propositions">Suivre mes propositions</a> <small id="etat-brouillon-proposition" role="status"></small> <button type="button" id="effacer-brouillon-proposition" class="secondaire" hidden>Effacer le brouillon</button>
  <?php else: ?>
    <a class="bouton secondaire" href="<?= $admin ? 'index.php' : '?page=mes-propositions' ?>">← <?= $admin ? 'Tous les événements' : 'Mes propositions' ?></a>
  <?php endif ?>
</div>
<?php if (!$id): ?><div class="ps-create"><?php require __DIR__ . '/assistant.php' ?></div><?php endif ?>
<form method="post" enctype="multipart/form-data" novalidate data-controle="evenement" data-debut="<?= e(str_replace(' ', 'T', substr($event['date_debut'] ?? '', 0, 16))) ?>"
  <?php if ($pageProposer): ?>data-brouillon-profil="<?= e($profil) ?>" data-saisie-serveur="<?= (int) (bool) $saisie ?>"<?php endif ?> data-parking-obligatoire="<?= (int) $parkingObligatoire ?>" <?= $quotaExistant ? 'data-quota-evenement="' . (int) $id . '"' : '' ?> class="formulaire evenement-form evenement-form-carte">
  <?php champsAction($revision ? 'modifier-proposition' : ($admin ? 'enregistrer' : 'proposer'), $id, $jeton) ?>
  <input type="hidden" name="image_suggestion" value="<?= e($saisie['image_suggestion'] ?? '') ?>"
    data-visuels="<?= e(json_encode(array_values(catalogueVisuelsEvenement()), JSON_THROW_ON_ERROR)) ?>">
  <input type="hidden" name="credit_photo" value="<?= e($saisie['credit_photo'] ?? '') ?>">
  <input type="hidden" name="image_auto" value="<?= ($saisie['image_auto'] ?? '') === '0' ? '0' : '' ?>">
  <section class="panneau evenement-infos" aria-labelledby="titre-infos">
    <h2 id="titre-infos">Informations de l’événement</h2>
    <div class="proposition-identite">
      <label>Titre de l’événement <input name="titre" placeholder="Atelier ParkShare" value="<?= e($val['titre']) ?>"></label>
      <label>Catégorie
        <select name="categorie">
          <option value="">Déduire du titre</option>
          <?php foreach (categoriesEvenements() as $code => $nom): ?>
            <option value="<?= e($code) ?>" <?= ($val['categorie'] ?? '') === $code ? 'selected' : '' ?>><?= e($nom) ?></option>
          <?php endforeach ?>
        </select>
      </label>
    </div>
    <div class="proposition-description">
      <label>À propos de l’événement <span class="champ-facultatif">Facultatif</span>
        <textarea name="description" rows="3" maxlength="700" placeholder="Présentez l’événement en quelques phrases. Si vous laissez ce champ vide, un texte sera écrit pour vous."><?= e($val['description'] ?? '') ?></textarea>
      </label>
      <label>Organisé par <span class="champ-facultatif">Facultatif</span>
        <input name="organisateur_public" maxlength="100" placeholder="Nom du club ou de l’association" value="<?= e($val['organisateur_public'] ?? '') ?>">
      </label>
      <?php require __DIR__ . '/options-proposition.php'; ?>
    </div>
      <div class="carte-choix-lieu">
        <label for="lieu-proposition">Lieu de l’événement</label>
        <div class="barre-carte-lieu">
          <div class="saisie-carte-lieu">
            <input name="lieu" id="lieu-proposition" autocomplete="off" placeholder="Rechercher une adresse ou un lieu en Tunisie…" value="<?= e($lieuSaisi) ?>">
            <input type="hidden" id="lieu-catalogue" name="lieu_catalogue" value="<?= e($saisie['lieu_catalogue'] ?? $event['lieu'] ?? '') ?>">
            <input type="hidden" name="latitude_lieu" value="<?= e($saisie['latitude_lieu'] ?? $event['latitude_lieu'] ?? '') ?>">
            <input type="hidden" name="longitude_lieu" value="<?= e($saisie['longitude_lieu'] ?? $event['longitude_lieu'] ?? '') ?>">
            <ul id="localites-proposition" aria-label="Suggestions de lieux" hidden></ul>
          </div>
          <button type="button" class="bouton secondaire" id="chercher-lieu">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/></svg>
            <span>Rechercher</span>
          </button>
          <button type="button" class="bouton secondaire" id="ma-place">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2"/></svg>
            <span>Ma position</span>
          </button>
        </div>
        <div class="proposition-carte-cadre">
          <div id="carte-lieu-proposition" aria-label="Choisir le lieu sur la carte de Tunisie"></div>
          <div id="atlas-proposition" hidden>
            <img src="images/atlas-tunisie-paysage.png?v=2" alt="Carte de la Tunisie entière, de Bizerte à Borj el Khadra">
            <div class="atlas-proposition-villes" aria-label="Villes sur la carte">
              <?php foreach (['Bizerte'=>[48,5], 'Tunis'=>[52,17], 'Sousse'=>[64,26], 'Kairouan'=>[46,28],
                'Sfax'=>[65,38], 'Gafsa'=>[30,42], 'Tozeur'=>[17,48], 'Gabès'=>[56,49],
                'Djerba'=>[74,49], 'Médenine'=>[65,57], 'Tataouine'=>[59,65]] as $ville => [$x,$y]): ?>
                <button type="button" class="atlas-point" style="--x:<?= $x ?>%;--y:<?= $y ?>%"
                  data-ville-proposition="<?= e($ville) ?>" aria-label="Choisir <?= e($ville) ?>" title="<?= e($ville) ?>"></button>
              <?php endforeach ?>
            </div>
          </div>
          <button type="button" id="vue-tunisie-proposition" class="secondaire" aria-controls="atlas-proposition" aria-expanded="false" hidden>Tunisie entière</button>
          <?php if ($planEditable): ?><a id="apercu-plan-proposition" class="bouton secondaire" href="#places-evenement">Modifier les places ↓</a><?php else: ?><button type="button" id="apercu-plan-proposition" class="secondaire">Voir le plan →</button><?php endif ?>
        </div>
        <small id="aide-carte-lieu" role="status">Choisissez une suggestion ou cliquez sur la carte.</small>
      </div>
      <div class="choix-parking">
        <label>Parking associé
          <select id="parking-propose" name="parking_propose" data-selection="<?= (int) ($saisie['parking_propose'] ?? ($quotaEdition['parking_id'] ?? $event['parking_propose_id'] ?? 0)) ?>">
            <option value="">Choisissez un parking</option>
          </select>
          <input type="hidden" id="localite-id" name="localite_id" value="<?= (int) ($saisie['localite_id'] ?? 0) ?>">
        </label>
      </div>
      <small id="parking-disponible" aria-live="polite"></small>
      <small id="details-parking-selectionne"></small>
      <details id="comparaison-parkings" class="parking-comparaison" hidden>
        <summary>Comparer les parkings</summary>
        <small>Distances indicatives jusqu’au centre de la localité. Les parkings de démo n’ont pas de coordonnées précises.</small>
        <ul id="options-comparaison-parkings"></ul>
      </details>
      <figure class="parking-photo" id="apercu-parking" hidden>
        <img alt="Illustration du parking sélectionné">
        <figcaption><span data-legende-parking></span> <a data-source-parking hidden></a> <a data-licence-parking hidden>Licence</a></figcaption>
      </figure>
  </section>
  <div class="proposition-droite">
    <section class="panneau proposition-creneau" aria-labelledby="titre-creneau">
      <h2 id="titre-creneau">Créneau de l’événement</h2>
      <p>Indiquez la date et l’heure de début et de fin de votre événement.</p>
      <div class="proposition-horaires">
        <strong>Début du créneau</strong>
        <div class="evenement-horaire">
          <label>Date <input type="date" name="date" value="<?= e($saisie['date'] ?? substr($val['date_debut'], 0, 10)) ?>"></label>
          <label>Heure <input type="time" name="heure" value="<?= e($saisie['heure'] ?? substr($val['date_debut'], 11, 5)) ?>"></label>
        </div>
        <strong>Fin du créneau</strong>
        <div class="evenement-horaire">
          <label>Date de fin <input type="date" name="date_fin" value="<?= e($saisie['date_fin'] ?? substr((string) $val['date_fin'], 0, 10)) ?>"></label>
          <label>Heure de fin <input type="time" name="heure_fin" value="<?= e($saisie['heure_fin'] ?? substr((string) $val['date_fin'], 11, 5)) ?>"></label>
        </div>
      </div>
    </section>
    <?php require __DIR__ . '/champ-image-evenement.php'; ?>
    <?php if ($admin): ?>
      <section class="panneau proposition-statut">
        <h2>Publication</h2>
        <label>Statut <select name="statut">
          <?php foreach (['brouillon', 'a_valider', 'publie', 'annule'] as $statut): ?>
            <option value="<?= $statut ?>" <?= $val['statut'] === $statut ? 'selected' : '' ?>><?= e($statuts[$statut]) ?></option>
          <?php endforeach ?>
        </select></label>
      </section>
    <?php endif ?>
    <section class="panneau proposition-previsualisation" aria-labelledby="titre-apercu-proposition">
      <h2 id="titre-apercu-proposition">Aperçu de la fiche</h2>
      <article class="proposition-apercu">
        <img data-apercu-photo alt="" hidden>
        <div>
          <p data-apercu-categorie></p>
          <h3 data-apercu-titre></h3>
          <p data-apercu-creneau></p>
          <p data-apercu-lieu></p>
          <p data-apercu-description></p>
          <p data-apercu-acces></p>
        </div>
      </article>
    </section>
    <section class="panneau proposition-verification" aria-labelledby="titre-verification">
      <h2 id="titre-verification">Avant de continuer</h2>
      <ul id="verification-proposition"></ul>
    </section>
<?php if ($planEditable):
    $placesLibres = array_keys(array_filter($placesEvenement, static fn ($attribuee): bool => !$attribuee));
?>
  </div>
  <section class="panneau places-evenement" id="places-evenement" aria-labelledby="titre-places-evenement" data-places-evenement="<?= (int) $id ?>"
    data-obligatoire="<?= (int) $quotaExistant ?>" data-attribuees="<?= count($placesEvenement) - count($placesLibres) ?>"
    data-actuelles="<?= e(json_encode(array_map('strval', $placesLibres), JSON_THROW_ON_ERROR)) ?>" data-choix="<?= e(json_encode($saisie['places'] ?? array_map('strval', $placesLibres), JSON_THROW_ON_ERROR)) ?>">
    <input type="hidden" name="plan_initial" value="<?= e(implode(',', array_keys($placesEvenement))) ?>">
    <div class="places-tete">
      <div>
        <h2 id="titre-places-evenement">Places de parking</h2>
        <p>Cliquez sur une place pour l’ajouter ou la retirer. Tout est enregistré en même temps que l’événement.</p>
      </div>
      <p class="places-bilan" role="status"><strong data-places-nombre></strong> <span data-places-total></span></p>
    </div>
    <p class="formulaire-note" data-places-message role="status">Chargement du plan…</p>
    <div class="places-plan" data-places-plan></div>
    <div class="places-pied">
      <button type="button" class="secondaire" data-places-retablir hidden>Revenir aux places actuelles</button>
      <?php if ($admin && $quotaExistant): ?><a href="parking.php?id=<?= $id ?>">Voir les invités et l’export</a><?php endif ?>
    </div>
  </section>
<?php endif ?>
    <div class="actions evenement-actions">
      <a class="bouton secondaire" href="<?= $revision ? '?page=mes-propositions' : 'index.php' ?>">Annuler</a>
      <button><?= $id ? 'Enregistrer' : 'Continuer vers le parking' ?></button>
    </div>
<?php if (!$planEditable): ?>
  </div>
<?php endif ?>
</form>
<?php if (!$planEditable): ?>
  <dialog id="dialogue-plan-proposition" class="proposition-dialogue" aria-labelledby="titre-plan-proposition">
    <form method="dialog"><button class="secondaire" aria-label="Fermer le plan">×</button></form>
    <h2 id="titre-plan-proposition">Plan du parking</h2>
    <p id="etat-plan-proposition" role="status"></p>
    <div id="contenu-plan-proposition"></div>
  </dialog>
<?php endif ?>
