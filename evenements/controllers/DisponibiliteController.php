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
$parkings = catalogueParking($db, $ville);
foreach ($parkings as &$parking) {
    $parking['nom'] = nomAfficheParking((int) $parking['id'], $parking);
    $parking['description'] = descriptionParking((int) $parking['niveaux']);
    $parking['image'] = illustrationParking((int) $parking['id'], (int) $parking['niveaux']);
    $parking['libres'] = null;
    if ($creneauValide) {
        $bloquees = placesBloquees($db, (int) $parking['id'], $debut->format('Y-m-d H:i:s'), $fin->format('Y-m-d H:i:s'));
        $parking['libres'] = 60 * (int) $parking['niveaux'] - array_sum(array_map('count', $bloquees));
    }
}
unset($parking);
echo json_encode($parkings, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
