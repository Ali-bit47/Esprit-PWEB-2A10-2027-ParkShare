<?php
declare(strict_types=1);

require __DIR__ . '/../config/bootstrap.php';

header('Content-Type: application/json; charset=UTF-8');
$ville = localiteParking((int) ($_GET['ville'] ?? 0));
if (!$ville) {
    http_response_code(404);
    echo '[]';
    exit;
}
$debut = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', (string) ($_GET['debut'] ?? ''));
$fin = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', (string) ($_GET['fin'] ?? ''));
$creneauValide = $debut && $fin && $fin > $debut;
$db = connexion();
$horsEvenement = 0;
if (isset($_GET['hors_evenement'])) {
    ouvrirSession(['read_and_close' => true]);
    $profil = profilEvenements();
    $proprietaire = requete($db, 'SELECT propose_par FROM evenements WHERE id=?', [(int) $_GET['hors_evenement']])->fetchColumn();
    if ($proprietaire !== false && ($profil === 'Admin' || $proprietaire === $profil)) $horsEvenement = (int) $_GET['hors_evenement'];
}
$parkings = catalogueParking($db, $ville);
$idPlan = filter_input(INPUT_GET, 'plan', FILTER_VALIDATE_INT);
if ($idPlan) {
    foreach ($parkings as $parking) {
        if ((int) $parking['id'] !== $idPlan) continue;
        $bloquees = $creneauValide
            ? placesIndisponibles($db, $idPlan, (int) $parking['niveaux'], $debut->format('Y-m-d H:i:s'), $fin->format('Y-m-d H:i:s'), $horsEvenement)
            : [];
        require __DIR__ . '/../views/helpers.php';
        header('Content-Type: text/html; charset=UTF-8');
        $parkingModele = new ParkingModel(nomAfficheParking($idPlan, $parking), (int) $parking['niveaux']);
        $parkingCouvert = $parkingModele->getNiveaux() > 1;
        $params = $parNiveau = $selectionGardee = [];
        $maPlace = null;
        $ouvert = $editionPlan = false;
        $placesEvenement = $horsEvenement ? requete($db, 'SELECT p.*, q.parking_id FROM places_evenement p JOIN quotas_parking q ON q.id=p.quota_id
            WHERE q.evenement_id=?', [$horsEvenement])->fetchAll() : [];
        // Dans le formulaire de modification, les places se cochent. Un créneau passé reste en lecture seule.
        $modification = isset($_GET['modification']) && $horsEvenement && $creneauValide && ($placesEvenement ? $fin : $debut)->getTimestamp() > time();
        $vuePlan = $modification ? 'modification' : 'apercu';
        $prises = $modification ? placesBloquees($db, $idPlan, $debut->format('Y-m-d H:i:s'), $fin->format('Y-m-d H:i:s'), $horsEvenement) : [];
        foreach ($placesEvenement as $place) {
            $attribuee = $place['invite'] !== null || $place['reservation_id'] !== null || $place['cle_invite'] !== null;
            if ((int) $place['parking_id'] !== $idPlan && !($modification && $attribuee)) continue;
            if (!$attribuee && isset($prises[$place['niveau']][$place['numero']])) continue;
            if ($place['niveau'] < $parkingModele->getNiveaux()) $parNiveau[$place['niveau']][$place['numero']] = $place;
        }
        $niveau = $modification && $parNiveau ? min(array_keys($parNiveau)) : 0;
        $tarif = tarifParking($parkingModele->getNiveaux());
        $duree = $creneauValide ? $fin->getTimestamp() - $debut->getTimestamp() : 0;
        ?>
        <div data-nom="<?= e($parkingModele->getNom()) ?>" data-tarif="<?= $tarif ?>" data-duree="<?= $duree ?>">
          <?php if ($modification): ?><input type="hidden" name="plan_parking" value="<?= $idPlan ?>"><?php endif ?>
          <p class="apercu-prix"><?php if ($duree): ?><?= e(montantDT($tarif)) ?> par heure × <?= e(dureeCourte($duree)) ?> = <strong><?= e(montantDT((int) round($tarif * $duree / 3600))) ?> par place</strong><?php else: ?>Choisissez le créneau pour voir les places libres et le prix. Tarif : <?= e(montantDT($tarif)) ?> par heure et par place.<?php endif ?></p>
          <?php require __DIR__ . '/../views/plan-parking.php'; ?>
        </div>
        <?php
        exit;
    }
    http_response_code(404);
    echo '{}';
    exit;
}
foreach ($parkings as &$parking) {
    $parking['nom'] = nomAfficheParking((int) $parking['id'], $parking);
    $parking['description'] = descriptionParking((int) $parking['niveaux']);
    $parking += visuelParking((int) $parking['id'], (int) $parking['niveaux'], $parking['ville'] ?? $ville['nom']);
    $parking['tarif_millimes'] = tarifParking((int) $parking['niveaux']);
    $parking['libres'] = null;
    if ($creneauValide) {
        $bloquees = placesIndisponibles($db, (int) $parking['id'], (int) $parking['niveaux'], $debut->format('Y-m-d H:i:s'), $fin->format('Y-m-d H:i:s'), $horsEvenement);
        $parking['libres'] = 60 * (int) $parking['niveaux'] - array_sum(array_map('count', $bloquees));
    }
}
unset($parking);
echo json_encode($parkings, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
