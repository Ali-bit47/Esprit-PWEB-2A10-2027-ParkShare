<?php
declare(strict_types=1);
require __DIR__.'/../config/bootstrap.php';
ouvrirSession();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function terminerRecommandations(int $code, array $donnees): never {
    http_response_code($code);
    exit(json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
}

$profil = profilEvenements();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['jeton']) || !hash_equals($_SESSION['jeton'], (string) ($_POST['jeton'] ?? '')) || $profil === 'Admin') {
    terminerRecommandations(403, ['error'=>'Actualisez la page, puis réessayez.']);
}
$db = connexion();
if (isset($_POST['enregistrer'])) {
    $interets = array_values(array_intersect(array_keys(centresInteret()), is_array($_POST['interets'] ?? null) ? array_filter($_POST['interets'], 'is_string') : []));
    $gouts = trim(is_string($_POST['gouts'] ?? null) ? $_POST['gouts'] : '');
    if (!mb_check_encoding($gouts, 'UTF-8') || mb_strlen($gouts) > 200 || str_contains($gouts, chr(0))) {
        terminerRecommandations(422, ['error'=>'Décrivez vos goûts en 200 caractères maximum.']);
    }
    if (!$interets && $gouts === '') terminerRecommandations(422, ['error'=>'Choisissez au moins un type d’événement.']);
    enregistrerPreferences($db, $profil, $interets, $gouts);
}
$preferences = preferencesParticipant($db, $profil);
// First visit: the page asks for the interests before anything else.
if (!$preferences) terminerRecommandations(200, ['manque'=>true]);

$favoris = is_string($_POST['favoris'] ?? null) && preg_match('/^\d{1,9}(?:,\d{1,9}){0,79}$/D', $_POST['favoris']) ? array_map('intval', explode(',', $_POST['favoris'])) : [];
sort($favoris);
// Nothing changed since the last click: the same answer, without asking the AI again. A new booking changes the key.
$cle = sha1(json_encode([$profil, $preferences, $favoris,
    requete($db, 'SELECT evenement_id, statut FROM reservations WHERE participant=? ORDER BY evenement_id', [$profil])->fetchAll(),
    array_map(static fn (EvenementModel $ev): array => [$ev->getId(), $ev->getTitre(), $ev->getDateDebut(), placesRestantesEvenement($ev) > 0], evenementsAVenir($db))],
    JSON_THROW_ON_ERROR));
$gardees = recommandationsEnregistrees($profil);
if ($gardees && $gardees['ia'] && $gardees['cle'] === $cle && $gardees['quand'] > time() - 1800) {
    terminerRecommandations(200, ['nombre'=>count($gardees['choix'])]);
}
$appels = array_filter($_SESSION['recommandations_appels'] ?? [], static fn ($t) => $t > time() - 60);
if (count($appels) >= 8) terminerRecommandations(429, ['error'=>'Réessayez dans une minute.']);
$_SESSION['recommandations_appels'] = [...$appels, time()];
session_write_close();

$resultat = recommanderEvenements($db, $profil, $favoris, $preferences);
ouvrirSession();
// The profile may have changed during the answer.
if (profilEvenements() === $profil) $_SESSION['recommandations'] = $resultat + ['profil'=>$profil, 'cle'=>$cle, 'quand'=>time()];
session_write_close();
terminerRecommandations(200, ['nombre'=>count($resultat['choix'])]);
