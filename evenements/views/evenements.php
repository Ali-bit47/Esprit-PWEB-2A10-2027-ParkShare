<?php
$carteLieu = (($admin && $page === 'form' && (!$id || $event)) || (!$admin && $page === 'proposer' && !$id))
    && !$quotaExistant;
$carteEvenements = !$admin && $page === 'evenements';
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ParkShare · Événements</title>
    <?php if ($carteEvenements || $carteLieu): ?>
      <link rel="stylesheet" href="leaflet/leaflet.css?v=1.9.4" crossorigin="">
    <?php endif ?>
    <link rel="stylesheet" href="style.css?v=<?= filemtime(dirname(__DIR__) . '/public/style.css') ?>">
</head>
<body class="<?= $admin ? 'admin' : match ($page) { '' => 'participant accueil-image', 'evenements' => 'participant page-explorer', default => 'participant' } ?>">
<header>
  <?php require __DIR__ . '/logo.php'; ?>
  <nav>
    <?php if ($carteEvenements): ?><a href="index.php">Accueil</a><?php endif ?>
    <?php if (!$admin): ?><a href="?page=proposer">Proposer un événement</a> <a href="?page=mes-propositions">Mes propositions</a><?php endif ?>
    <a class="<?= $page !== 'reservations' ? 'menu-actif' : '' ?>" href="<?= $admin ? 'index.php' : '?page=evenements' ?>"><?= $admin ? 'Gestion des événements' : 'Événements' ?></a>
    <?php if (!$admin): ?><a class="<?= $page === 'reservations' ? 'menu-actif' : '' ?>" href="?page=reservations">Mes réservations</a><?php endif ?>
  </nav>
  <form method="post" class="profil">
    <?php champsAction('profil', 0, $jeton) ?>
    <label for="profil">Profil de démo</label>
    <select id="profil" name="profil">
      <?php foreach (['Admin', 'Amina', 'Youssef'] as $nom): ?>
        <option <?= $nom === $profil ? 'selected' : '' ?>><?= e($nom) ?></option>
      <?php endforeach ?>
    </select>
    <button class="secondaire">Changer</button>
  </form>
</header>
<?php if ($admin): ?>
<aside class="sidebar">
  <?php require __DIR__ . '/logo.php'; ?>
  <a class="menu-actif" href="index.php">Événements</a>
</aside>
<?php endif ?>
<main>
<?php if ($message): ?>
  <p role="status" class="message <?= $message[0] ? 'confirmee' : 'annulee' ?>"><?= e($message[1]) ?></p>
<?php endif ?>

<?php if (!$admin && $page === ''): ?>
  <div class="accueil-reference">
    <img src="images/accueil-original.png" width="1672" height="941" alt="ParkShare — Que souhaitez-vous faire ?">
    <?php require __DIR__ . '/logo.php'; ?>
    <a class="ref-creer" href="?page=proposer" aria-label="Créer un événement"></a>
    <a class="ref-reserver" href="?page=evenements" aria-label="Voir les événements"></a>
    <a class="ref-mes-reservations" href="?page=reservations" aria-label="Mes réservations"></a>
  </div>
<?php elseif (($admin && $page === 'form' && (!$id || $event)) || (!$admin && $page === 'proposer' && !$id)): ?>
  <a class="retour" href="<?= $admin ? 'index.php' : '?page=evenements' ?>">← Tous les événements</a>
  <h1><?= !$admin ? 'Proposer un événement' : ($id ? 'Modifier un événement' : 'Créer un événement') ?></h1>
  <?php
    $val = $saisie + ($event ?? []) + ['titre'=>'', 'lieu'=>'', 'date_debut'=>'', 'date_fin'=>null, 'statut'=>'a_valider'];
    $parkingObligatoire = !$id || !empty($event['parking_propose_id']);
  ?>
  <form method="post" enctype="multipart/form-data" novalidate data-controle="evenement" data-parking-obligatoire="<?= (int) $parkingObligatoire ?>" class="formulaire evenement-form<?= $carteLieu ? ' evenement-form-carte' : '' ?>">
    <?php champsAction($admin ? 'enregistrer' : 'proposer', $id, $jeton) ?>
    <section class="panneau evenement-infos" aria-labelledby="titre-infos">
      <h2 id="titre-infos">Informations de l’événement</h2>
      <label>Titre <input name="titre" placeholder="Atelier ParkShare" value="<?= e($val['titre']) ?>"></label>
      <?php if (!$quotaExistant): ?>
        <div class="carte-choix-lieu">
          <label for="lieu-proposition">Choisir l’emplacement sur la carte</label>
          <div class="barre-carte-lieu">
            <div class="saisie-carte-lieu">
              <input name="lieu" id="lieu-proposition" autocomplete="off" placeholder="Rechercher une ville ou un quartier…" value="<?= e($val['lieu']) ?>">
              <ul id="localites-proposition" aria-label="Suggestions de lieux" hidden></ul>
            </div>
            <button type="button" class="bouton secondaire" id="chercher-lieu">
              <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/></svg>
              Rechercher
            </button>
            <button type="button" class="bouton secondaire" id="ma-place">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2"/></svg>
              Ma position
            </button>
          </div>
          <div id="carte-lieu-proposition" aria-label="Choisir le lieu sur la carte de Tunisie"></div>
          <small id="aide-carte-lieu" role="status">Choisissez une suggestion ou cliquez sur la carte.</small>
        </div>
        <div class="choix-parking">
          <label>Parking
            <select id="parking-propose" name="parking_propose" data-selection="<?= (int) ($saisie['parking_propose'] ?? $event['parking_propose_id'] ?? 0) ?>">
              <option value="">Choisissez un parking</option>
            </select>
            <input type="hidden" id="localite-id" name="localite_id" value="<?= (int) ($saisie['localite_id'] ?? 0) ?>">
          </label>
          <button name="voir_plan" value="1" class="secondaire">Voir le plan →</button>
        </div>
        <small id="parking-disponible" aria-live="polite"></small>
        <figure class="parking-photo" id="apercu-parking" hidden>
          <img alt="Illustration du parking sélectionné">
          <figcaption>Photo d’illustration</figcaption>
        </figure>
      <?php else: ?>
        <label>Lieu <input name="lieu" readonly value="<?= e($val['lieu']) ?>"></label>
        <a class="bouton secondaire" href="parking.php?id=<?= $id ?>">Voir le plan →</a>
        <small>Le lieu et le créneau sont liés au quota déjà réservé.</small>
      <?php endif ?>
      <strong>Début du créneau</strong>
      <div class="evenement-horaire">
        <label>Date <input type="date" name="date" <?= $quotaExistant ? 'readonly' : '' ?> value="<?= e($saisie['date'] ?? substr($val['date_debut'], 0, 10)) ?>"></label>
        <label>Heure <input type="time" name="heure" <?= $quotaExistant ? 'readonly' : '' ?> value="<?= e($saisie['heure'] ?? substr($val['date_debut'], 11, 5)) ?>"></label>
      </div>
        <strong>Fin du créneau</strong>
        <div class="evenement-horaire">
          <label>Date de fin <input type="date" name="date_fin" <?= $quotaExistant ? 'readonly' : '' ?> value="<?= e($saisie['date_fin'] ?? substr((string) $val['date_fin'], 0, 10)) ?>"></label>
          <label>Heure de fin <input type="time" name="heure_fin" <?= $quotaExistant ? 'readonly' : '' ?> value="<?= e($saisie['heure_fin'] ?? substr((string) $val['date_fin'], 11, 5)) ?>"></label>
        </div>
      <?php if ($admin): ?>
      <label>Statut <select name="statut">
        <?php foreach (['brouillon', 'a_valider', 'publie', 'annule'] as $statut): ?>
          <option value="<?= $statut ?>" <?= $val['statut'] === $statut ? 'selected' : '' ?>><?= e($statuts[$statut]) ?></option>
        <?php endforeach ?>
      </select></label>
      <?php endif ?>
    </section>
    <section class="panneau evenement-image image-champ" aria-labelledby="titre-image">
      <h2 id="titre-image">Image de l’événement <span>Facultatif</span></h2>
      <div class="image-grille">
        <div class="image-apercu">
          <span class="image-etiquette">Aperçu</span>
          <img id="image-apercu" alt="Aperçu de l’image de l’événement"
               <?php if (!empty($event['image_url'])): ?>src="<?= e(photoEvenement($event)) ?>"<?php else: ?>hidden<?php endif ?>>
          <span id="image-vide" class="image-vide" <?= !empty($event['image_url']) ? 'hidden' : '' ?>>Aucune image sélectionnée</span>
        </div>
        <div class="image-depot" id="image-depot">
          <strong>Ajouter une photo</strong>
          <span>Glissez une image ici ou</span>
          <label for="image-fichier" class="bouton secondaire">Choisir un fichier</label>
          <input id="image-fichier" class="image-input" type="file" name="image_fichier" accept="image/jpeg,image/png,image/webp">
          <small id="image-nom" aria-live="polite"></small>
        </div>
      </div>
      <div class="image-separateur"><span>ou</span></div>
      <label for="image-url">Lien direct de l’image</label>
      <input id="image-url" type="url" name="image_url" placeholder="https://exemple.com/photo.jpg" value="<?= e($saisie['image_url'] ?? '') ?>">
      <small>JPG, PNG ou WebP · 5 Mo maximum</small>
      <p id="image-erreur" role="status" class="image-erreur" hidden></p>
    </section>
    <div class="actions evenement-actions">
      <a class="bouton secondaire" href="index.php">Annuler</a>
      <button><?= $admin && $id ? 'Enregistrer' : 'Continuer vers le parking' ?></button>
    </div>
  </form>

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

<?php elseif ($admin && $page === 'participants' && $event): ?>
  <a class="retour" href="<?= $admin ? 'index.php' : '?page=evenements' ?>">← Tous les événements</a>
    <h1>Participants</h1>
  <div class="panneau apercu">
    <img src="<?= e(photoEvenement($event)) ?>" alt="">
    <h2><?= e($event['titre']) ?></h2>
    <p><?= e($event['lieu']) ?> · <?= e(dateLisible($event['date_debut'])) ?></p>
  </div>
  <div class="stats">
    <div>Capacité <strong><?= e($event['capacite']) ?></strong></div>
    <div>Confirmées <strong><?= e($event['confirmees']) ?></strong></div>
    <div>Places restantes <strong><?= $event['capacite'] - $event['confirmees'] ?></strong></div>
  </div>
  <section class="panneau">
    <div class="ligne">
      <h2>Participants (<?= count($participants) ?>)</h2>
      <a class="bouton secondaire bouton-export" href="?page=export-participants&amp;id=<?= $id ?>">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m-4-4 4 4 4-4M5 16v4h14v-4"/></svg>
        Exporter CSV
      </a>
    </div>
    <?php if (!$participants): ?><p>Aucune réservation.</p><?php endif ?>
    <?php foreach ($participants as $ligne): ?>
      <div class="ligne">
        <div><strong><?= e(nomCompletParticipant($ligne)) ?></strong>
          <p><?= (int) $ligne->getQuantite() ?> place(s)<?= $ligne->getTelephone() ? ' · ' . e($ligne->getTelephone()) : '' ?></p></div>
        <div class="actions">
          <span class="badge <?= e($ligne->getStatut()) ?>"><?= e($statuts[$ligne->getStatut()]) ?></span>
          <?php if (in_array($ligne->getStatut(), ['confirmee', 'en_attente'], true)): ?>
            <form method="post">
              <?php champsAction('retirer', $id, $jeton) ?>
              <input type="hidden" name="reservation_id" value="<?= (int) $ligne->getId() ?>">
              <button class="secondaire" aria-label="Retirer <?= e($ligne->getParticipant()) ?>">Retirer</button>
            </form>
          <?php endif ?>
        </div>
      </div>
    <?php endforeach ?>
  </section>

<?php elseif (!$admin && $page === 'mes-propositions'): ?>
  <h1>Mes propositions</h1>
  <?php foreach ($events as $item): if ($item->getProposePar() !== $profil) continue; ?>
    <article class="panneau ligne">
      <strong><?= e($item->getTitre()) ?></strong>
      <span class="badge <?= e($item->getStatut()) ?>"><?= e($statuts[$item->getStatut()]) ?></span>
      <a class="bouton secondaire" href="parking.php?id=<?= (int) $item->getId() ?>">Parking</a>
    </article>
  <?php endforeach ?>
<?php elseif (!$admin && $page === 'detail' && $event && $event['statut'] === 'publie'): ?>
  <?php $reste = (int) $event['capacite'] - (int) $event['confirmees']; ?>
  <a class="retour" href="<?= $admin ? 'index.php' : '?page=evenements' ?>">← Tous les événements</a>
  <article class="panneau carte detail">
    <img class="photo" src="<?= e(photoEvenement($event)) ?>" alt="">
    <div>
      <h1><?= e($event['titre']) ?></h1>
      <p><?= e(dateLisible($event['date_debut'])) ?></p>
      <p><?= e($event['lieu']) ?></p>
      <p><span class="badge places"><?= $reste ? $reste . ' place(s) restante(s)' : 'Complet' ?></span></p>
      <?php $monStatut = $mesStatuts[$id] ?? null; ?>
      <?php if (in_array($monStatut, ['confirmee', 'en_attente'], true)): ?>
        <a class="bouton secondaire" href="?page=reservations"><?= $monStatut === 'confirmee' ? 'Réservation confirmée' : 'Vous êtes en attente' ?></a>
      <?php elseif (strtotime($event['date_debut']) > time()): ?>
        <details class="confirmation" id="reservation" <?= isset($_GET['reserver']) || $saisieReservation ? 'open' : '' ?>>
          <summary class="bouton"><?= $reste ? 'Réserver' : "Rejoindre la liste d’attente" ?></summary>
          <form method="post" class="panneau" novalidate data-controle="reservation" data-places-max="<?= (int) ($reste ?: $event['capacite']) ?>">
            <?php champsAction($reste ? 'reserver' : 'attendre', $id, $jeton) ?>
            <h2><?= $reste ? 'Confirmer la réservation' : "Rejoindre la liste d’attente" ?></h2>
            <p><?= $reste ? 'Réserver une place pour cet événement ?' : 'Votre réservation sera confirmée automatiquement si une place se libère.' ?></p>
            <div class="reservation-champs">
              <label>Prénom<input name="prenom" autocomplete="given-name" value="<?= e($saisieReservation['prenom'] ?? '') ?>"></label>
              <label>Nom<input name="nom" autocomplete="family-name" value="<?= e($saisieReservation['nom'] ?? '') ?>"></label>
              <label>Téléphone<input type="tel" name="telephone" autocomplete="tel" placeholder="+216 22 123 456" value="<?= e($saisieReservation['telephone'] ?? '') ?>"></label>
              <label>Nombre de places<input type="number" name="quantite" value="<?= e($saisieReservation['quantite'] ?? 1) ?>"></label>
            </div>
            <button>Confirmer</button>
          </form>
        </details>
      <?php endif ?>
    </div>
  </article>
<?php elseif (!$admin && $page === 'reservations'): ?>
  <h1>Mes réservations</h1>
  <?php if (!$reservations): ?><p class="panneau">Vous n’avez pas encore de réservation.</p><?php endif ?>
  <?php foreach (['Prochaines réservations', 'Réservations archivées'] as $groupe): ?>
  <h2 class="groupe"><?= $groupe ?></h2>
  <?php foreach ($reservations as $item):
      $active = in_array($item['reservation'], ['confirmee', 'en_attente'], true) && strtotime($item['date_debut']) > time();
      if ($active !== ($groupe === 'Prochaines réservations')) { continue; }
  ?>
    <article class="panneau ligne reservation"><img class="photo" src="<?= e(photoEvenement($item)) ?>" alt="">
      <div><h2><?= e($item['titre']) ?></h2><p><?= e($item['lieu']) ?> · <?= e(dateLisible($item['date_debut'])) ?></p></div>
      <div class="actions"><span><?= (int) $item['quantite'] ?> place(s)</span><span class="badge <?= e($item['reservation']) ?>"><?= e($statuts[$item['reservation']]) ?></span>
        <?php if (in_array($item['reservation'], ['confirmee', 'en_attente'], true) && strtotime($item['date_debut']) > time()): ?>
          <form method="post"><?php champsAction('annuler', (int) $item['id'], $jeton) ?><button class="secondaire"><?= $item['reservation'] === 'en_attente' ? "Quitter l’attente" : 'Annuler' ?></button></form>
        <?php endif ?>
      </div>
    </article>
  <?php endforeach ?>

<?php endforeach ?>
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
    <section class="explorer-banniere">
      <h1 class="explorer-titre">Trouver un événement</h1>
      <form method="get" class="recherche explorer-recherche" id="recherche-evenements">
        <input type="hidden" name="page" value="evenements">
        <label class="champ-evenement">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg>
          <span>Événement<input name="q" placeholder="Rechercher un événement" value="<?= e($q) ?>"></span>
        </label>
        <div class="champ-lieu">
          <label for="lieu-evenement">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 6-8 11-8 11s-8-5-8-11a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
            <span>Lieu<input id="lieu-evenement" name="lieu" list="villes-tunisie" placeholder="Ariana, Tunis, Sousse…" value="<?= e($_GET['lieu'] ?? '') ?>"></span>
          </label>
          <button type="button" class="effacer-lieu" id="effacer-lieu" aria-label="Effacer le lieu">×</button>
        </div>
        <datalist id="villes-tunisie"></datalist>
        <button class="explorer-lancer">Rechercher</button>
      </form>
    </section>
    <div class="explorer-evenements">
      <aside class="panneau explorer-lieu" aria-label="Carte">
        <div id="carte-evenements" aria-label="Carte des événements en Tunisie"></div>
        <p id="etat-carte" role="status">Chargement de la carte…</p>
      </aside>
  <?php endif ?>
  <div id="resultats-evenements" aria-live="polite">
  <?php if ($admin): ?>
    <div class="tableau"><table><thead><tr><th>Événement</th><th>Statut</th><th>Places</th><th>Actions</th></tr></thead><tbody>
  <?php endif ?>
  <?php $affiches = 0; $lieuFiltre = trim((string) ($_GET['lieu'] ?? '')); ?>
  <?php foreach ($events as $item):
      $reste = placesRestantesEvenement($item);
      if ($q !== '' && mb_stripos($item->getTitre() . ($admin ? ' ' . $item->getLieu() : ''), $q) === false) {
          continue;
      }
      if ($admin && ($_GET['statut'] ?? '') !== '' && $item->getStatut() !== $_GET['statut']) {
          continue;
      }
      if (!$admin && $lieuFiltre !== '' && mb_stripos($item->getLieu(), $lieuFiltre) === false) {
          continue;
      }
      if (!$admin && ($item->getStatut() !== 'publie' || strtotime($item->getDateDebut()) <= time())) {
          continue;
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
      <article class="panneau carte carte-resultat" data-lieu="<?= e($item->getLieu()) ?>" data-titre="<?= e($item->getTitre()) ?>" data-detail="?page=detail&amp;id=<?= (int) $item->getId() ?>">
        <img class="photo" src="<?= e(photoEvenement($item)) ?>" alt="">
        <div>
          <h2><?= e($item->getTitre()) ?></h2>
          <div class="event-meta">
            <span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 6-8 11-8 11s-8-5-8-11a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg><?= e($item->getLieu()) ?></span>
            <span><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="6" width="16" height="15" rx="2"/><path d="M8 3v6m8-6v6M4 11h16"/></svg><?= e(dateLisible($item->getDateDebut())) ?></span>
          </div>
          <span class="badge <?= $reste ? 'places' : 'complet' ?>"><?= $reste ? $reste . ' place(s) restante(s)' : 'Complet' ?></span>
          <?php $monStatut = $mesStatuts[$item->getId()] ?? null; ?>
          <?php if (in_array($monStatut, ['confirmee', 'en_attente'], true)): ?>
            <a class="bouton secondaire" href="?page=reservations"><?= $monStatut === 'confirmee' ? 'Réservation confirmée' : 'Vous êtes en attente' ?></a>
          <?php else: ?>
            <div class="event-actions">
              <a class="bouton secondaire event-details" href="?page=detail&amp;id=<?= (int) $item->getId() ?>">Voir les détails</a>
              <a class="bouton" href="?page=detail&amp;id=<?= (int) $item->getId() ?>&amp;reserver=1#reservation"><?= $reste ? 'Réserver ma place' : "Liste d’attente" ?></a>
            </div>
          <?php endif ?>
        </div>
      </article>
    <?php endif ?>
  <?php endforeach ?>
  <?php if ($admin): ?></tbody></table></div><?php endif ?>
  <?php if (!$admin): ?><p class="compte-resultats"><?= $affiches ?> résultat(s)</p><?php endif ?>
  <?php if (!$affiches): ?><p class="panneau">Aucun événement à afficher.</p><?php endif ?>
  </div>
  <?php if (!$admin): ?></div><?php endif ?>
<?php endif ?>
</main>
<script src="recherche.js" defer></script>
<?php if ($carteEvenements || $carteLieu): ?>
<script src="leaflet/leaflet.js?v=1.9.4" crossorigin="" defer></script>
<?php if ($carteEvenements): ?><script src="carte-evenements.js" defer></script><?php endif ?>
<?php endif ?>
<?php if (($admin && $page === 'form' && (!$id || $event)) || (!$admin && $page === 'proposer' && !$id)): ?><script src="image-evenement.js" defer></script><?php endif ?>
<?php if ($carteLieu): ?><script src="parking-proposition.js?v=<?= filemtime(dirname(__DIR__) . '/public/parking-proposition.js') ?>" defer></script><?php endif ?>
<script src="controle-saisie.js" defer></script>
</body>
</html>
