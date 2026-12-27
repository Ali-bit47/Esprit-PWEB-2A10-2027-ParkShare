<?php
$editionAdmin = $admin && $page === 'form' && $id && $event;
$formulaireEvenement = $revision || ($admin && $page === 'form' && (!$id || $event)) || (!$admin && $page === 'proposer' && !$id);
$pagePropositions = !$admin && $page === 'mes-propositions';
$accueilEvenements = !$admin && $page === '';
$carteEvenements = !$admin && $page === 'evenements';
$pageProposer = !$admin && $page === 'proposer' && !$id;
$pageMesReservations = !$admin && $page === 'reservations';
$pageChangement = !$admin && $page === 'changer-places';
$enteteReservation = !$admin && $page === 'detail' && $event && $event['statut'] === 'publie';
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="only light">
    <title>Événements · ParkShare</title>
    <?php if ($carteEvenements || $formulaireEvenement): ?>
      <link rel="stylesheet" href="leaflet/leaflet.css?v=1.9.4" crossorigin="">
    <?php endif ?>
<?php require __DIR__ . '/tete-styles.php' ?>
<script src="assistant.js?v=<?= filemtime(dirname(__DIR__) . '/public/assistant.js') ?>" defer></script>
</head>
<body id="top" class="<?= $admin ? 'back ' : 'front ' ?><?= $formulaireEvenement || $pagePropositions ? 'participant page-proposer' : ($admin ? ($pageParticipants ? 'admin page-participants' : 'admin') : match ($page) { '' => 'participant accueil-module', 'evenements' => 'participant page-explorer', 'detail', 'changer-places' => 'participant page-detail', 'reservations' => 'participant page-mes-reservations', default => 'participant' }) ?>">
<?php require __DIR__ . '/entete.php' ?>
<main>
<?php if ($message): ?>
  <?php if ($pageMesReservations || $pageChangement): ?>
    <div class="message flash-reservations <?= $message[0] ? 'confirmee' : 'annulee' ?>">
      <span role="status"><?= e($message[1]) ?></span>
      <?php if (isset($message[2])): ?><form method="post" data-remettre><?php champsAction('remettre-archive', (int) $message[2], $jeton) ?><button>Remettre</button></form><?php endif ?>
      <button type="button" data-fermer-message aria-label="Fermer le message" hidden>×</button>
    </div>
  <?php else: ?>
    <p role="status" class="message <?= $message[0] ? 'confirmee' : 'annulee' ?>"><?= e($message[1]) ?></p>
  <?php endif ?>
<?php endif ?>

<?php if ($accueilEvenements): ?>
  <section class="accueil-arche" aria-labelledby="titre-accueil">
    <div class="accueil-photo" aria-hidden="true">
      <img src="images/accueil-sidi-bou-said.png" alt="" fetchpriority="high">
    </div>
    <div class="accueil-intro">
      <h1 id="titre-accueil">Les événements<br> commencent <em>ici.</em></h1>
      <p>Trouvez un événement en Tunisie et choisissez votre place de parking sur le plan.</p>
      <?php if ($prochainBillet): ?>
        <a class="accueil-billet" href="?page=reservations&amp;billet=<?= (int) $prochainBillet['id'] ?>#billet-<?= (int) $prochainBillet['id'] ?>" aria-label="Voir mon billet pour <?= e($prochainBillet['titre']) ?>">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7h18v3a2 2 0 0 0 0 4v3H3v-3a2 2 0 0 0 0-4zM15 8v2m0 4v2"/></svg>
          Voir mon billet <span aria-hidden="true">→</span>
        </a>
      <?php endif ?>
    </div>
    <div class="accueil-actions">
      <a class="bouton" href="?page=evenements">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg>
        Explorer les événements
      </a>
      <a class="bouton secondaire" href="?page=proposer">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v16M4 12h16"/></svg>
        Proposer un événement
      </a>
    </div>
  </section>
<?php elseif ($formulaireEvenement): ?>
  <?php require __DIR__ . '/formulaire-evenement.php'; ?>

<?php elseif ($admin && $page === 'suppression' && $event): ?>
  <a class="retour" href="<?= $admin ? 'index.php' : '?page=evenements' ?>">← Tous les événements</a>
  <h1>Supprimer un événement</h1>
  <section class="panneau suppression">
    <h2><?= e($event['titre']) ?></h2>
    <p>La suppression est définitive. Les réservations liées à cet événement seront également supprimées.</p>
    <form method="post" class="actions">
      <?php champsAction('supprimer', $id, $jeton) ?>
      <input type="hidden" name="confirme" value="1">
      <a class="bouton secondaire" href="index.php">Annuler</a>
      <button>Supprimer définitivement</button>
    </form>
  </section>

<?php elseif ($pageParticipants): ?>
  <?php require __DIR__ . '/participants.php'; ?>

<?php elseif ($admin && $page === 'courriels'): ?>
  <?php require __DIR__ . '/courriels.php'; ?>

<?php elseif ($pagePropositions): ?>
  <?php require __DIR__ . '/mes-propositions.php'; ?>
<?php elseif (!$admin && $page === 'detail' && $event && $event['statut'] === 'publie'): ?>
  <?php
    $reste = min(placesRestantes($db, $id, (int) $event['capacite']), $planSuggestion === null ? PHP_INT_MAX : count($planSuggestion));
    $parkingPlan = $parkingsEvenements[$id] ?? null;
    $nomParkingPlan = $parkingPlan ? nomAfficheParking((int) $parkingPlan['parking_id'], $parkingPlan) : '';
    $monStatut = $mesStatuts[$id] ?? null;
    $dejaReserve = in_array($monStatut, ['confirmee', 'en_attente'], true);
    $peutReserver = !$dejaReserve && strtotime($event['date_debut']) > time();
    $avecSelection = $peutReserver && $planSuggestion !== null && $reste > 0;
  ?>
  <div class="reservation-maquette">
    <?php
      $evenementFiche = $event;
      $indicationPlaces = $reste ? $reste . ($reste === 1 ? ' place restante' : ' places restantes') : 'Complet';
      require __DIR__ . '/fiche-reservation.php';
    ?>
    <div class="reservation-parcours">
      <dialog id="aide-reservation" aria-labelledby="titre-aide-reservation">
        <form method="dialog" class="aide-reservation-fermer">
          <button type="submit" autofocus aria-label="Fermer">×</button>
        </form>
        <div class="aide-reservation-photo" aria-hidden="true"></div>
        <div class="aide-reservation-contenu">
          <h2 id="titre-aide-reservation">Comment réserver ?</h2>
          <ol>
            <li><div><strong>Choisissez vos places</strong><p>Sélectionnez vos places sur le plan de stationnement.</p></div></li>
            <li><div><strong>Renseignez vos coordonnées</strong><p>Cliquez sur Continuer, saisissez vos coordonnées, puis relisez-les avant de confirmer.</p></div></li>
            <li><div><strong>Récupérez votre billet QR</strong><p>Présentez votre billet à l’entrée du parking.</p></div></li>
          </ol>
          <?php if ($dejaReserve): ?>
            <a class="bouton aide-reservation-action" href="?page=reservations#reservation-<?= $id ?>">Voir ma réservation <span aria-hidden="true">›</span></a>
          <?php elseif ($peutReserver): ?>
            <form method="dialog">
              <button class="aide-reservation-action" value="plan"><?= $reste ? 'Choisir mes places' : 'Rejoindre la liste d’attente' ?> <span aria-hidden="true">›</span></button>
            </form>
          <?php endif ?>
        </div>
      </dialog>
  <?php if ($dejaReserve): ?>
    <a class="bouton" href="?page=reservations#reservation-<?= $id ?>"><?= $monStatut === 'confirmee' ? 'Voir ma réservation' : 'Voir ma demande en attente' ?></a>
  <?php elseif ($peutReserver): ?>
    <form method="post" id="reservation" class="reservation-page-form" <?= $avecSelection ? 'data-reservation-etapes' : '' ?> novalidate data-places-max="<?= (int) ($reste ?: $event['capacite']) ?>" data-capacite="<?= (int) $event['capacite'] ?>">
      <?php champsAction($reste ? 'reserver' : 'attendre', $id, $jeton) ?>
      <ol class="reservation-etapes" data-etapes hidden aria-label="Étapes de réservation">
        <?php foreach (($avecSelection ? ['plan' => 'Choisir mes places'] : []) + ['coordonnees' => 'Mes coordonnées', 'verification' => 'Vérifier et confirmer'] as $cleEtape => $nomEtape): ?>
          <li><button type="button" data-aller="<?= $cleEtape ?>"><span></span><b><?= $nomEtape ?></b></button></li>
        <?php endforeach ?>
      </ol>
      <section data-etape-plan>
      <div class="reservation-page-entete">
        <h2 id="titre-choix-places" tabindex="-1"><?= $reste ? 'Choisir mes places' : 'Rejoindre la liste d’attente' ?></h2>
        <?php if ($avecSelection): ?>
          <input type="hidden" name="quantite" value="0" data-quantite-plan>
          <input type="hidden" name="quantite_depuis_plan" value="1">
        <?php else: ?>
          <div class="champ-contact champ-quantite" data-champ="quantite">
            <label for="reservation-quantite">Nombre de places</label>
            <div class="champ-saisie"><input type="number" id="reservation-quantite" name="quantite" aria-describedby="reservation-quantite-erreur" value="<?= e($saisieReservation['quantite'] ?? 1) ?>"></div>
            <p class="champ-erreur" id="reservation-quantite-erreur" aria-live="polite"></p>
          </div>
        <?php endif ?>
      </div>
      <?php if ($avecSelection): ?>
        <p class="reservation-instruction">Sélectionnez vos places de parking pour l’événement.</p>
        <?php require __DIR__ . '/plan-reservation.php'; ?>
      <?php elseif ($planSuggestion !== null): ?>
        <p>Si des places se libèrent, vous aurez jusqu’à 30 minutes pour confirmer dans Mes réservations.</p>
        <label><input type="checkbox" name="places_separees" value="1"> J’accepte des places séparées si une offre se libère</label>
      <?php endif ?>
      </section>
      <div class="reservation-contact" data-contact>
      <section data-etape-coordonnees>
        <h2 tabindex="-1">Mes coordonnées</h2>
        <p class="contact-intro">Elles figurent sur votre billet et servent à vous joindre au sujet de cette réservation.</p>
        <?php if ($dernierContact && !array_filter(array_intersect_key($saisieReservation, ['prenom' => 1, 'nom' => 1, 'telephone' => 1]))): ?>
          <button type="button" class="contact-reprendre" data-reprendre data-prenom="<?= e($dernierContact['prenom']) ?>" data-nom="<?= e($dernierContact['nom']) ?>" data-telephone="<?= e($dernierContact['telephone']) ?>" data-email="<?= e($dernierContact['email'] ?? '') ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12a8 8 0 1 0 2.6-5.9M4 4v4.5h4.5"/></svg>
            <span>Reprendre mes dernières coordonnées<small><?= e($dernierContact['prenom'] . ' ' . $dernierContact['nom']) ?></small></span>
          </button>
        <?php endif ?>
        <?php $contact = $saisieReservation; $prefixeContact = 'reservation'; $contactAvecEmail = true; require __DIR__ . '/champs-coordonnees.php'; ?>
      </section>
      <section class="reservation-verification" data-etape-verification hidden>
        <div data-verification-titre hidden>
          <h2 tabindex="-1">Tout est correct ?</h2>
          <p class="contact-intro">Relisez votre nom et votre numéro avant de confirmer.</p>
        </div>
        <?php require __DIR__ . '/billet-apercu.php'; ?>
      </section>
      </div>
      <div class="reservation-recap">
        <?php if ($avecSelection): ?>
          <div class="reservation-selection"><strong>Places sélectionnées</strong><span data-puces-places></span></div>
          <output data-recap-places aria-live="polite">0 place sélectionnée</output>
          <button type="button" data-etape-suivante hidden>Continuer →</button>
        <?php endif ?>
        <button type="button" class="secondaire" data-etape-retour hidden>← Retour</button>
        <span class="contact-statut" data-statut-contact role="status"></span>
        <button type="button" data-etape-verifier hidden>Vérifier mes coordonnées →</button>
        <button type="submit" data-etape-confirmer><?= $reste ? 'Confirmer ma réservation' : 'Rejoindre la liste d’attente' ?></button>
      </div>
      <?php if ($avecSelection): ?>
        <button type="submit" class="secondaire reservation-attente" name="liste_attente" value="1">Rejoindre la liste d’attente</button>
      <?php endif ?>
    </form>
  <?php endif ?>
  <?php if ($apercuPlan && !$avecSelection): ?>
    <div class="panneau" id="apercu-plan">
      <?php $afficherApercuPlan = true; require __DIR__ . '/plan-reservation.php'; ?>
    </div>
  <?php endif ?>
    </div>
  </div>
<?php elseif ($pageChangement): ?>
  <?php
    $evenementFiche = $reservationEdition;
    $quantiteChangement = (int) $reservationEdition['quantite'];
    $indicationPlaces = $quantiteChangement . ($quantiteChangement === 1 ? ' place réservée' : ' places réservées');
    $parkingPlan = ['parking_id' => $reservationEdition['parking_id'], 'niveaux' => $reservationEdition['parking_niveaux'], 'ville' => $reservationEdition['parking_ville'] ?? $reservationEdition['lieu']];
    $nomParkingPlan = nomAfficheParking((int) $parkingPlan['parking_id'], [
        'nom' => $reservationEdition['parking_nom'], 'ville' => $reservationEdition['parking_ville'] ?: $reservationEdition['lieu'],
    ]);
  ?>
  <div class="reservation-maquette">
    <?php require __DIR__ . '/fiche-reservation.php'; ?>
    <div class="reservation-parcours">
      <a class="retour" href="?page=reservations#reservation-<?= $id ?>">← Mes réservations</a>
      <form class="reservation-page-form" method="post" data-plan-changement>
        <?php champsAction('changer-places', $id, $jeton) ?>
        <input type="hidden" name="quantite" value="<?= $quantiteChangement ?>">
        <div class="reservation-page-entete"><h2>Changer de place</h2></div>
        <p class="reservation-instruction">Choisissez une nouvelle place sur le plan. Votre réservation reste à <?= e($indicationPlaces) ?>.</p>
        <?php require __DIR__ . '/plan-reservation.php'; ?>
        <div class="reservation-recap">
          <div class="reservation-selection"><strong>Places sélectionnées</strong><span data-puces-places></span></div>
          <output data-recap-places aria-live="polite"></output>
          <button type="submit">Confirmer le changement</button>
        </div>
      </form>
    </div>
  </div>
<?php elseif (!$admin && $page === 'reservations'): ?>
  <div class="module-entete ligne">
    <h1 tabindex="-1">Mes réservations</h1>
    <a class="bouton" href="?page=evenements">Trouver un événement →</a>
  </div>
  <?php $rappels = array_filter($reservations, static fn ($item) =>
      $item['statut'] === 'publie' && $item['reservation'] === 'confirmee' && !$item['arrive_le']
      && strtotime($item['date_debut']) > time() && strtotime($item['date_debut']) <= time() + 86400); ?>
  <?php if ($rappels): ?>
    <aside class="panneau alerte-offres" aria-labelledby="titre-rappels">
      <h2 id="titre-rappels">Dans les prochaines 24 heures</h2>
      <?php foreach ($rappels as $rappel): ?>
        <p><?= e($rappel['titre']) ?> · <?= e(dateLisible($rappel['date_debut'])) ?> <a href="?page=reservations&amp;billet=<?= (int) $rappel['id'] ?>#billet-<?= (int) $rappel['id'] ?>">Voir mon billet</a>
          <?php if ($itineraireRappel = itineraireReservation($rappel)): ?><a href="<?= e($itineraireRappel) ?>" target="_blank" rel="noopener noreferrer">Itinéraire</a><?php endif ?>
        </p>
      <?php endforeach ?>
    </aside>
  <?php endif ?>
  <?php $offresActives = array_filter($reservations, static fn ($item) =>
      $item['reservation'] === 'en_attente' && strtotime($item['date_debut']) > time()
      && !empty($item['offre_jusqua']) && strtotime($item['offre_jusqua']) > time()); ?>
  <?php if ($offresActives): ?>
    <aside class="panneau alerte-offres" aria-labelledby="titre-offres">
      <h2 id="titre-offres">Une place s’est libérée</h2>
      <?php foreach ($offresActives as $offre): ?>
        <p><a href="#reservation-<?= (int) $offre['id'] ?>"><?= e($offre['titre']) ?></a> · À confirmer avant <?= e(date('H:i', strtotime($offre['offre_jusqua']))) ?></p>
      <?php endforeach ?>
    </aside>
  <?php endif ?>
  <?php $aVenir = array_filter($reservations, 'reservationAVenir'); ?>
  <?php foreach (['Prochaines réservations' => $aVenir, 'Réservations archivées' => array_diff_key($reservations, $aVenir)] as $groupe => $lignes):
      $active = $groupe === 'Prochaines réservations';
      if (!$active && !$lignes) continue;
  ?>
  <h2 class="groupe"><?= $groupe ?><?php if ($lignes): ?> <span <?= $active ? '' : 'data-nombre-archives' ?>><?= count($lignes) ?></span><?php endif ?></h2>
  <?php if (!$lignes): ?>
    <div class="reservation-vide">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7h18v3a2 2 0 0 0 0 4v3H3v-3a2 2 0 0 0 0-4zM15 8v2m0 4v2"/></svg>
      <p><strong><?= $reservations ? 'Aucune réservation à venir' : 'Vous n’avez pas encore de réservation' ?></strong>Votre billet et son QR code apparaîtront ici dès que vous aurez réservé une place.</p>
      <a class="bouton" href="?page=evenements">Trouver un événement</a>
    </div>
  <?php endif ?>
  <?php foreach ($lignes as $item): ?>
    <?php
      $reservationId = (int) $item['id'];
      $codesPlaces = str_replace(' · ', "\u{a0}·\u{a0}", $placesBillets[$item['reservation_id']] ?? '');
      $avecBillet = $item['reservation'] === 'confirmee' && $item['billet'];
    ?>
    <?php if ($active): ?>
      <?php require __DIR__ . '/reservation-carte.php'; ?>
    <?php else: ?>
      <div class="archive-ligne" data-archive="<?= e($item['titre']) ?>">
      <details class="reservation-archive" id="reservation-<?= $reservationId ?>" <?= (int) ($_GET['billet'] ?? 0) === $reservationId ? 'open' : '' ?>>
        <summary>
          <img src="<?= e(photoEvenement($item)) ?>" alt="" loading="lazy">
          <strong><?= e($item['titre']) ?></strong>
          <span><?= e($item['lieu']) ?></span>
          <span><?= e(dateLisible($item['date_debut'])) ?></span>
          <span class="badge <?= $item['reservation'] === 'annulee' ? 'annulee' : '' ?>"><?= $item['reservation'] === 'annulee' ? 'Annulée' : 'Passée' ?></span>
        </summary>
        <?php if (!$avecBillet): ?>
          <div class="reservation-archive-corps">
            <p><?= $item['reservation'] === 'annulee' ? 'Cette réservation a été annulée. Son billet ne fonctionne plus.' : 'Cet événement a déjà commencé.' ?></p>
            <?php if ($item['reservation'] === 'annulee' && evenementReservable($item)): ?><a class="bouton secondaire" href="?page=detail&amp;id=<?= $reservationId ?>&amp;reserver=1">Réserver à nouveau</a><?php endif ?>
          </div>
        <?php endif ?>
      <?php if ($avecBillet) require __DIR__ . '/billet-reservation.php'; ?>
      </details>
      <form method="post" class="archive-retirer"><?php champsAction('masquer-archive', $reservationId, $jeton) ?><button aria-label="Retirer « <?= e($item['titre']) ?> » de mes archives" title="Retirer de mes archives"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button></form>
      </div>
    <?php endif ?>
  <?php endforeach ?>
<?php endforeach ?>
  <?php if (array_filter($reservations, static fn ($item) => $item['reservation'] === 'confirmee')): ?>
    <dialog id="billet-en-grand" class="billet-en-grand" aria-labelledby="titre-billet-en-grand">
      <h2 id="titre-billet-en-grand" data-grand-titre></h2>
      <div data-grand-qr></div>
      <p class="billet-places" data-grand-places></p>
      <p>Présentez ce code à l’entrée du parking.</p>
      <form method="dialog"><button autofocus>Fermer</button></form>
    </dialog>
  <?php endif ?>
<?php else: ?>
  <?php if ($admin): ?>
    <div class="ligne">
      <h1>Gestion des événements</h1>
      <a class="bouton" href="?page=form">+ Créer un événement</a>
    </div>
    <form method="get" class="recherche" id="recherche-evenements">
      <input name="q" aria-label="Rechercher" placeholder="Rechercher par titre ou lieu" value="<?= e($q) ?>">
      <select name="statut" aria-label="Statut">
        <option value="">Tous les statuts</option>
        <?php foreach (['brouillon', 'a_valider', 'publie', 'annule'] as $statut): ?>
          <option value="<?= $statut ?>" <?= ($_GET['statut'] ?? '') === $statut ? 'selected' : '' ?>><?= e($statuts[$statut]) ?></option>
        <?php endforeach ?>
      </select>
      <noscript><button class="secondaire">Rechercher</button></noscript>
    </form>
  <?php else: ?>
    <div class="explorer-evenements">
      <div class="explorer-gauche">
    <section class="explorer-banniere">
      <h1 class="explorer-titre">Trouver un événement</h1>
      <form method="get" class="recherche explorer-recherche" id="recherche-evenements" data-profil="<?= e($profil) ?>">
        <input type="hidden" name="page" value="evenements">
        <?php if ($placesIA || $parkingIA): ?>
          <input type="hidden" name="places" value="<?= $placesIA ?>">
          <input type="hidden" name="entree" value="<?= (int)$entreeIA ?>">
          <input type="hidden" name="parking" value="<?= e($parkingIA) ?>">
        <?php endif ?>
        <input type="hidden" name="selection" value="<?= e($selectionIA) ?>">
        <input type="hidden" name="reco" value="<?= $recommandations ? '1' : '' ?>">
        <input type="hidden" name="periode" value="<?= ($_GET['periode'] ?? '') === 'weekend' ? 'weekend' : '' ?>">
        <input type="hidden" name="favoris" value="<?= e((string) ($_GET['favoris'] ?? '')) ?>">
        <input type="hidden" name="categorie" value="<?= e((string) ($_GET['categorie'] ?? '')) ?>">
        <input type="hidden" name="jour" value="<?= e((string) ($_GET['jour'] ?? '')) ?>">
        <input type="hidden" id="filtre-gouvernorat" name="gouvernorat" value="<?= e($_GET['gouvernorat'] ?? '') ?>">
        <div class="champ-evenement">
          <label>
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg>
            <input name="q" aria-label="Événement" placeholder="Rechercher un événement" value="<?= e($q) ?>">
          </label>
          <button type="button" class="ps-magic" data-open-helper aria-haspopup="dialog" aria-controls="ps-helper">✦ Recherche IA</button>
        </div>
        <div class="champ-lieu">
          <label for="lieu-evenement">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 6-8 11-8 11s-8-5-8-11a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
            <input id="lieu-evenement" name="lieu" aria-label="Lieu" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="villes-tunisie" placeholder="Tous les lieux" value="<?= e($_GET['lieu'] ?? '') ?>">
          </label>
          <button type="button" class="effacer-lieu" id="effacer-lieu" aria-label="Effacer le lieu">×</button>
          <button type="button" class="ouvrir-lieux" id="ouvrir-lieux" aria-label="Afficher les villes" aria-controls="villes-tunisie" aria-expanded="false">⌄</button>
          <ul id="villes-tunisie" class="liste-lieux" role="listbox" aria-label="Villes" hidden></ul>
        </div>
        <button type="submit" class="panorama-rechercher" aria-label="Rechercher">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg>
        </button>
      </form>
      <?php require __DIR__.'/assistant.php' ?>
      <div class="explorer-categories" role="group" aria-label="Catégorie">
        <?php foreach (['' => 'Toutes'] + categoriesEvenements() as $code => $nom): ?>
          <button type="button" data-categorie-filtre="<?= e($code) ?>" aria-pressed="<?= (string) ($_GET['categorie'] ?? '') === $code ? 'true' : 'false' ?>"><?= e($nom) ?></button>
        <?php endforeach ?>
        <?php if ($selectionIA !== ''): ?><a class="ps-clear" id="effacer-selection" href="?page=evenements" aria-label="Effacer la recherche IA">✦ Recherche IA ×</a><?php endif ?>
        <?php if ($placesIA || $parkingIA): ?><a class="ps-clear" href="?page=evenements" aria-label="Réinitialiser les filtres"><?= $placesIA ? $placesIA.' place(s) ' : '' ?><?= $entreeIA?'côté entrée ':'' ?><?= e($parkingIA) ?> ×</a><?php endif ?>
      </div>
      <button type="button" class="secondaire" id="effacer-gouvernorat" hidden></button>
    </section>
    <div class="explorer-cartographie">
      <?php if ($raccourcisWilayas): ?>
      <aside class="explorer-raccourcis" aria-label="Gouvernorats populaires">
        <h2>Gouvernorats populaires</h2>
        <div class="explorer-liste-wilayas">
        <?php foreach ($raccourcisWilayas as $code => [$nom, , $total]): ?>
          <button type="button" data-wilaya="<?= e($code) ?>" aria-pressed="false">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 6-8 11-8 11s-8-5-8-11a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg><?= e($nom) ?><span class="explorer-total"><?= (int) $total ?></span>
          </button>
        <?php endforeach ?>
        </div>
        <img class="explorer-medina" src="images/explorer-medina.webp" width="277" height="149" alt="">
      </aside>
      <?php endif ?>
      <aside id="zone-carte" class="panneau explorer-lieu" aria-labelledby="titre-zone-carte">
        <h2 id="titre-zone-carte" class="panorama-a11y">Carte des événements</h2>
        <div id="carte-evenements" aria-label="Carte des événements en Tunisie"></div>
        <div class="atlas-image" id="atlas-image" hidden>
          <div class="atlas-image-plan">
            <img src="images/atlas-tunisie-sans-epingles.png" width="1024" height="1536" alt="Vue illustrée de la Tunisie">
            <?php foreach (['Bizerte'=>[48,5], 'Tunis'=>[52,17], 'Sousse'=>[64,26], 'Kairouan'=>[46,28],
              'Sfax'=>[65,38], 'Gafsa'=>[30,42], 'Tozeur'=>[17,48], 'Gabès'=>[56,49],
              'Djerba'=>[74,49], 'Médenine'=>[65,57], 'Tataouine'=>[59,65]] as $ville => [$x,$y]): ?>
              <button type="button" class="atlas-point" style="--x:<?= $x ?>%;--y:<?= $y ?>%"
                data-ville="<?= e($ville) ?>" aria-label="Zoomer sur <?= e($ville) ?>" title="Zoomer sur <?= e($ville) ?>"></button>
            <?php endforeach ?>
            <div id="atlas-evenements" aria-label="Événements publiés"></div>
          </div>
        </div>
        <div class="atlas-vues" aria-label="Cadrage de la carte">
          <button type="button" id="carte-vue-tunisie" aria-pressed="true">Tunisie entière</button>
          <button type="button" id="carte-vue-tunis" aria-pressed="false">Grand Tunis</button>
        </div>
        <p id="etat-carte" role="status">Chargement de la carte…</p>
      </aside>
      </div>
      </div>
      <div class="explorer-colonne">
        <h2 class="explorer-liste-titre"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 2v6m10-6v6M3 10h18"/></svg>Événements à venir</h2>
        <section class="explorer-calendrier" data-jours="<?= e(implode(',', array_keys($joursEvenements))) ?>" aria-label="Filtrer par date" hidden>
          <div class="explorer-calendrier-entete">
            <button type="button" data-periode="-1" aria-label="Jours précédents">‹</button>
            <strong id="explorer-mois"></strong>
            <button type="button" data-periode="1" aria-label="Jours suivants">›</button>
          </div>
          <div id="explorer-jours"></div>
          <div class="explorer-filtres-rapides">
            <button type="button" id="explorer-toutes-dates" aria-pressed="true">Toutes les dates</button>
            <button type="button" id="explorer-weekend" aria-pressed="false">Ce week-end</button>
            <button type="button" id="explorer-favoris" aria-pressed="false">Mes favoris</button>
          </div>
        </section>
        <div class="explorer-vues">
          <button type="button" class="secondaire" id="explorer-vue-liste" aria-pressed="false" hidden>Voir la liste</button>
          <button type="button" class="secondaire" id="explorer-reco" aria-pressed="false" hidden><i aria-hidden="true">✦</i> <span>Recommandations</span></button>
        </div>
        <p id="explorer-reco-etat" role="status" hidden></p>
        <form id="explorer-gouts" data-jeton="<?= e($jeton) ?>" hidden>
          <fieldset>
            <legend>Quels événements aimez-vous ?</legend>
            <div class="gouts-idees">
              <?php foreach (centresInteret() as $cle => [$interet]): ?><label><input type="checkbox" name="interets[]" value="<?= e($cle) ?>" <?= in_array($cle, $preferences['interets'] ?? [], true) ? 'checked' : '' ?>><span><?= e($interet) ?></span></label><?php endforeach ?>
            </div>
          </fieldset>
          <label for="gouts-texte">Une précision ? <small>(facultatif)</small></label>
          <input type="text" id="gouts-texte" name="gouts" maxlength="200" autocomplete="off" value="<?= e($preferences['gouts'] ?? '') ?>" placeholder="Surtout du jazz, plutôt à Tunis, pas trop tard…">
          <div class="gouts-actions">
            <button type="submit">Enregistrer et voir mes recommandations</button>
            <button type="button" class="secondaire" data-gouts-fermer>Fermer</button>
          </div>
          <small>Vos choix sont enregistrés dans votre compte et vous pouvez les changer à tout moment. Avec les événements que vous avez réservés, aimés ou proposés, ils sont transmis à un service d’IA externe, sans votre nom.</small>
        </form>
        <p id="explorer-message-partage" role="status" hidden></p>
        <div class="explorer-carrousel">
          <button type="button" class="explorer-fleche precedente" data-evenement="-1" aria-label="Événement précédent" hidden><svg viewBox="0 0 244 393" aria-hidden="true" focusable="false"><path d="M47 12 231 197 48 381 15 348 164 198 13 45Z"/></svg></button>
          <button type="button" class="explorer-fleche suivante" data-evenement="1" aria-label="Événement suivant" hidden><svg viewBox="0 0 244 393" aria-hidden="true" focusable="false"><path d="M47 12 231 197 48 381 15 348 164 198 13 45Z"/></svg></button>

  <?php endif ?>
  <div id="resultats-evenements" aria-live="polite">
  <?php if ($admin): ?>
    <div class="tableau"><table><thead><tr><th>Événement</th><th>Statut</th><th>Places</th><th>Actions</th></tr></thead><tbody>
  <?php endif ?>
  <?php
    $affiches = 0;
    $lieuFiltre = trim((string) ($_GET['lieu'] ?? ''));
    $isoGouvernorat = (string) ($_GET['gouvernorat'] ?? '');
    $gouvernoratFiltre = !$admin ? filtreGouvernorat($isoGouvernorat, $lieuFiltre) : null;
    if ($gouvernoratFiltre && $isoGouvernorat === '') $lieuFiltre = '';
    $zonesFiltrees = $isoGouvernorat === 'grand-tunis' && !$admin
        ? array_filter(array_map('filtreGouvernorat', ['TN-11', 'TN-12', 'TN-13', 'TN-14']))
        : array_filter([$gouvernoratFiltre]);
    $localitesFiltre = $zonesFiltrees ? localitesTunisie() : [];
    $jourFiltre = (string) ($_GET['jour'] ?? '');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $jourFiltre)) $jourFiltre = '';
    $weekend = !$admin && ($_GET['periode'] ?? '') === 'weekend';
    $samedi = new DateTimeImmutable('today', new DateTimeZone('Africa/Tunis'));
    $ecartSamedi = 6 - (int) $samedi->format('N');
    $samedi = $samedi->modify(sprintf('%+d days', $ecartSamedi));
    $joursWeekend = [$samedi->format('Y-m-d'), $samedi->modify('+1 day')->format('Y-m-d')];
    $filtreFavoris = !$admin && isset($_GET['favoris']) && $_GET['favoris'] !== '';
    $idsFavoris = $filtreFavoris ? array_flip(explode(',', (string) $_GET['favoris'])) : [];
    $prochaineDate = null;
    $categorieFiltre = (string) ($_GET['categorie'] ?? '');
  ?>
  <?php if ($recommandations):
      $sources = $recommandations['sources'];
      $derniere = array_pop($sources);
  ?>
    <p class="explorer-reco-note"><?php if (!empty($recommandations['faible'])): ?>Aucun événement ne correspond vraiment à vos goûts pour le moment. Voici les plus proches.<?php else: ?><?= $recommandations['ia'] ? 'Choisis pour vous par l’assistant' : 'Choisis pour vous' ?> d’après <?= e($sources ? implode(', ', $sources) . ' et ' . $derniere : $derniere) ?>, le plus proche en premier.<?php endif ?> <button type="button" data-gouts-ouvrir>Modifier mes centres d’intérêt</button></p>
  <?php endif ?>
  <?php foreach ($events as $item):
      $reste = placesRestantesEvenement($item);
      if (!evenementCorrespond($item, $q)) {
          continue;
      }
      if (!$admin && $selectionIA !== '' && !in_array((string) $item->getId(), explode(',', $selectionIA), true)) {
          continue;
      }
      if ($admin && ($_GET['statut'] ?? '') !== '' && $item->getStatut() !== $_GET['statut']) {
          continue;
      }
      if (!$admin && $lieuFiltre !== '' && mb_stripos($item->getLieu(), $lieuFiltre) === false) {
          continue;
      }
      if ($zonesFiltrees && !array_filter($zonesFiltrees, fn ($zone) => lieuDansGouvernorat($item->getLieu(), $zone, $localitesFiltre, $item->getPosition()))) continue;
      if (!$admin && ($item->getStatut() !== 'publie' || strtotime($item->getDateDebut()) <= time())) {
          continue;
      }
      if (!$admin) {
          $categorieFiche = categorieEvenement($item);
          if (isset(categoriesEvenements()[$categorieFiltre]) && $categorieFiche !== $categorieFiltre) continue;
          $jourEvenement = substr($item->getDateDebut(), 0, 10);
          if ($filtreFavoris && !isset($idsFavoris[$item->getId()])) continue;
          if ($prochaineDate === null || $jourEvenement < $prochaineDate) $prochaineDate = $jourEvenement;
          if ($weekend && !in_array($jourEvenement, $joursWeekend, true)) continue;
          if ($jourFiltre !== '' && $jourEvenement !== $jourFiltre) continue;
      }
      $affiches++;
  ?>
    <?php if ($admin): ?>
      <tr>
        <td><div class="cellule-event"><img src="<?= e(photoEvenement($item)) ?>" alt=""><div><strong><?= e($item->getTitre()) ?></strong><br><?= e($item->getLieu()) ?><?php if ($item->getProposePar()): ?><br><small>Proposé par <?= e($item->getProposePar()) ?></small><?php endif ?></div></div></td>
        <td><span class="badge <?= e($item->getStatut()) ?>"><?= e($statuts[$item->getStatut()]) ?></span></td>
        <td><?= e($item->getPlacesConfirmees()) ?> / <?= e($item->getCapacite()) ?></td>
        <td><div class="actions">
          <?php if ($item->getStatut() === 'a_valider'): ?>
            <form method="post">
              <?php champsAction('confirmer-evenement', (int) $item->getId(), $jeton) ?>
              <button>Confirmer</button>
            </form>
            <?php if ($item->getProposePar() !== null): ?>
              <details>
                <summary>Refuser</summary>
                <form method="post">
                  <?php champsAction('refuser-evenement', (int) $item->getId(), $jeton) ?>
                  <label>Motif <textarea name="motif" rows="2"></textarea></label>
                  <button class="secondaire">Envoyer le refus</button>
                </form>
              </details>
            <?php endif ?>
          <?php endif ?>
          <a class="action-icone" href="?page=participants&amp;id=<?= (int) $item->getId() ?>" title="Participants" aria-label="Participants">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M16 3.5a4 4 0 0 1 0 7.5M22 21a7 7 0 0 0-4-6.3"/></svg>
          </a>
          <a class="action-icone" href="?page=form&amp;id=<?= (int) $item->getId() ?>" title="Modifier" aria-label="Modifier">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
          </a>
          <a class="action-icone action-supprimer" href="?page=suppression&amp;id=<?= (int) $item->getId() ?>" title="Supprimer" aria-label="Supprimer">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6"/></svg>
          </a>
        </div></td>
      </tr>
    <?php else: ?>
      <?php
        $dateCarte = new DateTimeImmutable($item->getDateDebut());
        $moisCarte = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
        $dateCarteCourte = $dateCarte->format('j') . ' ' . $moisCarte[(int) $dateCarte->format('n') - 1] . ' · ' . $dateCarte->format('H \h i');
      ?>
      <article class="panneau carte carte-resultat" data-theme="<?= e($item->getCategorie()) ?>" data-jour="<?= e(substr($item->getDateDebut(), 0, 10)) ?>" data-lieu="<?= e($item->getLieu()) ?>" <?php if ($position = $item->getPosition()): ?>data-lat="<?= $position[0] ?>" data-lng="<?= $position[1] ?>"<?php endif ?> data-titre="<?= e($item->getTitre()) ?>" data-detail="?page=detail&amp;id=<?= (int) $item->getId() ?>" tabindex="-1">
        <img class="photo" src="<?= e(photoEvenement($item)) ?>" alt="">
        <button type="button" class="explorer-coeur" data-favori="<?= (int) $item->getId() ?>" aria-label="Ajouter aux favoris" aria-pressed="false" hidden>
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21 3.8 13A5.3 5.3 0 0 1 12 6.4a5.3 5.3 0 0 1 8.2 6.6Z"/></svg>
        </button>
        <button type="button" class="explorer-partager" data-partager aria-label="Partager cet événement" title="Partager cet événement">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m9 10 6-4m-6 8 6 4"/></svg>
        </button>
        <div class="explorer-legende">
          <h2><?= e($item->getTitre()) ?></h2>
          <?php if ($recommandations): $rang = $rangs[$item->getId()]; ?><p class="explorer-raison"><?php if (empty($recommandations['faible'])): ?><strong>✦ N° <?= $rang + 1 ?> pour vous</strong><?php endif ?> <?= e($recommandations['choix'][$rang]['raison']) ?></p><?php endif ?>
          <?php $creditEvenement = $item->creditPhoto; require __DIR__ . '/credit-photo-evenement.php'; ?>
          <div class="event-meta">
            <span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 6-8 11-8 11s-8-5-8-11a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg><?= e($item->getLieu()) ?></span>
            <span><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="6" width="16" height="15" rx="2"/><path d="M8 3v6m8-6v6M4 11h16"/></svg><time datetime="<?= e($dateCarte->format(DATE_ATOM)) ?>" aria-label="<?= e(dateLisible($item->getDateDebut())) ?>"><?= e($dateCarteCourte) ?></time></span>
          </div>
          <span class="badge <?= $reste ? 'places' : 'complet' ?>"><?= $reste ? $reste . ' place(s) restante(s)' : 'Complet' ?></span>
          <?php $monStatut = $mesStatuts[$item->getId()] ?? null; ?>
          <?php if (in_array($monStatut, ['confirmee', 'en_attente'], true)): ?>
            <div class="event-reservee">
            <a class="bouton secondaire explorer-reservation-statut" href="?page=reservations">
              <?php if ($monStatut === 'confirmee'): ?>
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg>
              <?php endif ?>
              <?= $monStatut === 'confirmee' ? 'Réservation confirmée' : 'Vous êtes en attente' ?>
            </a>
            <a class="bouton secondaire event-details" href="?page=detail&amp;id=<?= (int) $item->getId() ?>">Voir les détails</a>
            </div>
          <?php else: ?>
            <div class="event-actions">
              <a class="bouton secondaire event-details" href="?page=detail&amp;id=<?= (int) $item->getId() ?>">Voir les détails</a>
              <a class="bouton" href="?page=detail&amp;id=<?= (int) $item->getId() ?>&amp;reserver=1&amp;places=<?= $placesIA ?>&amp;entree=<?= (int)$entreeIA ?>"><?= $reste ? 'Réserver ma place' : "Liste d’attente" ?></a>
            </div>
          <?php endif ?>
        </div>
        <?php require __DIR__ . '/fiche-details.php'; ?>
      </article>
    <?php endif ?>
  <?php endforeach ?>
  <?php if ($admin): ?></tbody></table></div><?php endif ?>
  <?php if (!$admin): ?><p class="compte-resultats"><?= $affiches ?> résultat(s)</p><?php endif ?>
  <?php if (!$affiches): ?>
    <div class="panneau explorer-vide">
      <p><?= $filtreFavoris && $idsFavoris === ['aucun' => 0] ? 'Vous n’avez pas encore de favoris.' : 'Aucun événement à afficher.' ?></p>
      <?php if (!$admin && $prochaineDate !== null): ?>
        <button type="button" data-prochaine-date="<?= e($prochaineDate) ?>">Voir les prochaines dates</button>
      <?php elseif (!$admin && ($q !== '' || $lieuFiltre !== '' || $isoGouvernorat !== '' || $filtreFavoris || $jourFiltre !== '' || $weekend || $categorieFiltre !== '' || $selectionIA !== '' || $recommandations)): ?>
        <a class="bouton secondaire" href="?page=evenements">Voir tous les événements</a>
      <?php endif ?>
    </div>
  <?php endif ?>
  </div>
  <?php if (!$admin): ?></div></div></div><?php endif ?>
<?php endif ?>
</main>
<?php require __DIR__ . '/pied.php' ?>
<?php if ($carteEvenements) require __DIR__ . '/fiche-modale.php'; ?>
<script src="recherche.js?v=<?= filemtime(dirname(__DIR__) . '/public/recherche.js') ?>" defer></script>
<?php if ($carteEvenements): ?><script src="fiche-evenement.js?v=<?= filemtime(dirname(__DIR__) . '/public/fiche-evenement.js') ?>" defer></script><script src="explorer.js?v=<?= filemtime(dirname(__DIR__) . '/public/explorer.js') ?>" defer></script><script src="recommandations.js?v=<?= filemtime(dirname(__DIR__) . '/public/recommandations.js') ?>" defer></script><?php endif ?>
<?php if ($carteEvenements || $formulaireEvenement): ?>
<script src="leaflet/leaflet.js?v=1.9.4" crossorigin="" defer></script>
<script src="infobulles.js?v=<?= filemtime(dirname(__DIR__) . '/public/infobulles.js') ?>" defer></script>
<?php if ($carteEvenements): ?><script src="carte-evenements.js?v=<?= filemtime(dirname(__DIR__) . '/public/carte-evenements.js') ?>" defer></script><?php endif ?>
<?php endif ?>
<?php if ($formulaireEvenement): ?><script src="image-evenement.js?v=<?= filemtime(dirname(__DIR__) . '/public/image-evenement.js') ?>" defer></script><?php endif ?>
<?php if ($formulaireEvenement): ?><script src="plan-etages.js?v=<?= filemtime(dirname(__DIR__) . '/public/plan-etages.js') ?>" defer></script><script src="parking-proposition.js?v=<?= filemtime(dirname(__DIR__) . '/public/parking-proposition.js') ?>" defer></script><?php endif ?>
<?php if ($planEditable): ?><script src="places-evenement.js?v=<?= filemtime(dirname(__DIR__) . '/public/places-evenement.js') ?>" defer></script><?php endif ?>
<?php if ($formulaireEvenement): ?><script src="proposition-extras.js?v=<?= filemtime(dirname(__DIR__) . '/public/proposition-extras.js') ?>" defer></script><?php endif ?>
<script src="controle-saisie.js?v=<?= filemtime(dirname(__DIR__) . '/public/controle-saisie.js') ?>" defer></script>
<?php if ($page === 'reservations'): ?><script src="qrcode.js" defer></script><?php endif ?>
<?php if ($admin && $page === 'participants'): ?>
<script src="jsqr.js" defer></script>
<script src="controle-billet.js?v=<?= filemtime(dirname(__DIR__) . '/public/controle-billet.js') ?>" defer></script>
<?php endif ?>
<?php if (!$admin && in_array($page, ['detail','reservations'], true)): ?><script src="reservation-coordonnees.js?v=<?= filemtime(dirname(__DIR__) . '/public/reservation-coordonnees.js') ?>" defer></script><?php endif ?>
<?php if (in_array($page, ['detail','participants','reservations','changer-places'], true)): ?><script src="options-evenement.js?v=<?= filemtime(dirname(__DIR__) . '/public/options-evenement.js') ?>" defer></script><?php endif ?>
<?php if ($pagePropositions || (!$admin && $page === 'reservations')): ?><script src="mes-reservations.js?v=<?= filemtime(dirname(__DIR__) . '/public/mes-reservations.js') ?>" defer></script><?php endif ?>
<?php if (!$admin && $page === 'reservations'): ?><script src="billet-pdf.js?v=<?= filemtime(dirname(__DIR__) . '/public/billet-pdf.js') ?>" defer></script><?php endif ?>
<?php require __DIR__ . '/moderation.php'; require __DIR__ . '/chatbot.php'; ?>
</body>
</html>

