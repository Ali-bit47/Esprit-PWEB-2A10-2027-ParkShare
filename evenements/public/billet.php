<?php
declare(strict_types=1);

require __DIR__ . '/../config/bootstrap.php';
require __DIR__ . '/../views/helpers.php';

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');
$id = filter_input(INPUT_GET, 'evenement', FILTER_VALIDATE_INT);
$code = is_string($_GET['code'] ?? null) ? $_GET['code'] : '';
$billet = $id > 0 ? controleBillet(connexion(), $id, $code) : ['etat' => 'invalide'];
$etat = $billet['etat'];
$visible = in_array($etat, ['valide', 'utilise'], true);
if ($etat === 'invalide') http_response_code(404);
[$libelle, $icone] = match ($etat) {
    'valide' => ['Réservation confirmée', '✓'],
    'utilise' => ['Arrivée enregistrée', '✓'],
    'annule' => ['Billet annulé', '×'],
    default => ['Billet introuvable', '×'],
};
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<title>Mon billet · ParkShare</title>
<?php require __DIR__ . '/../views/tete-styles.php' ?>
</head>
<body class="page-billet-public">
<main class="billet-public-carte">
  <header class="controle-marque"><img src="../../app/Views/assets/img/logo.png" alt="ParkShare"></header>
  <?php if ($visible): ?><img class="controle-photo" src="<?= e(photoEvenement($billet)) ?>" alt=""><?php endif ?>
  <section class="controle-corps">
    <h1>Mon billet</h1>
    <p class="controle-statut controle-statut-<?= e($etat) ?>"><span aria-hidden="true"><?= e($icone) ?></span> <?= e($libelle) ?></p>
    <?php if ($visible): ?>
      <ul class="controle-infos">
        <li><?= e($billet['titre']) ?></li>
        <li><?= e(($billet['adresse_lieu'] ?? '') ?: $billet['lieu']) ?></li>
        <?php if ($billet['parking_id']): ?><li><?= e(nomAfficheParking((int) $billet['parking_id'], $billet)) ?></li><?php endif ?>
        <li><?= e(dateLisible($billet['date_debut'])) ?></li>
      </ul>
      <p class="controle-places"><?= $billet['places'] ? e(implode(' / ', $billet['places'])) : 'Place non attribuée' ?></p>
      <?php if ($billet['arrive_le']): ?><p class="controle-arrivee">Arrivée validée à <?= e(date('H \h i', strtotime($billet['arrive_le']))) ?></p><?php endif ?>
    <?php endif ?>
  </section>
</main>
</body>
</html>
