<?php

declare(strict_types=1);

if (!function_exists('e')) { // déjà définie quand les menus du site sont chargés
    function e(mixed $valeur): string
    {
        return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
    }
}

// Adresse d’un fichier de public/, renouvelée à chaque modification.
function fichierModule(string $nom): string
{
    return $nom . '?v=' . filemtime(dirname(__DIR__) . '/public/' . $nom);
}

function lienPublicBillet(int $evenementId, string $code): string
{
    $configuration = dirname(__DIR__) . '/config/adresse-billets.local.php';
    $base = is_file($configuration) ? require $configuration : null;
    $chemin = 'billet.php?' . http_build_query(['evenement' => $evenementId, 'code' => $code]);
    return $base ? rtrim($base, '/') . '/' . $chemin : $chemin;
}

// Adresse d’un billet dans « Mes réservations ». Avec plusieurs places, tous les billets s’ouvrent.
function lienMesBillets(int $evenementId, int $places): string
{
    return '?page=reservations&billet=' . $evenementId . ($places > 1 ? '&ouvrir=1' : '') . '#billet-' . $evenementId;
}

function dateLisible(string $date): string
{
    return date('d/m/Y à H:i', strtotime($date));
}

// « jeudi 31 décembre 2026 »
function dateLongue(string $date): string
{
    $t = strtotime($date);
    return ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'][(int) date('w', $t)] . ' ' . (date('j', $t) === '1' ? '1er' : date('j', $t)) . ' '
        . ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'][(int) date('n', $t) - 1] . ' ' . date('Y', $t);
}

// 90 minutes : « 1 h 30 ».
function dureeCourte(int $secondes): string
{
    $minutes = intdiv($secondes, 60);
    $heures = intdiv($minutes, 60);
    if (!$heures) return $minutes . ' min';
    return $heures . ' h' . ($minutes % 60 ? sprintf(' %02d', $minutes % 60) : '');
}

// 3000 millimes : « 3 DT ». 3500 : « 3,500 DT ».
function montantDT(int $millimes): string
{
    return number_format($millimes / 1000, $millimes % 1000 ? 3 : 0, ',', ' ') . ' DT';
}

// Jours du calendrier jusqu’à un événement à venir.
function dansCombien(string $date): string
{
    $jours = (int) (new DateTimeImmutable('today'))->diff((new DateTimeImmutable($date))->setTime(0, 0))->format('%r%a');
    return $jours <= 0 ? 'Aujourd’hui' : ($jours === 1 ? 'Demain' : "Dans $jours jours");
}

function champsAction(string $action, int $id, string $jeton): void
{
    ?>
    <input type="hidden" name="action" value="<?= e($action) ?>">
    <input type="hidden" name="id" value="<?= $id ?>">
    <input type="hidden" name="jeton" value="<?= e($jeton) ?>">
    <?php
}

function photoEvenement(array|EvenementModel $evenement): string
{
    if ($evenement instanceof EvenementModel) {
        return $evenement->getImageUrl() ?: ($evenement->getId() % 2 ? 'images/atelier.png' : 'images/mobilite.png');
    }
    if (!empty($evenement['image_url'])) {
        return $evenement['image_url'];
    }
    return (int) $evenement['id'] % 2 ? 'images/atelier.png' : 'images/mobilite.png';
}
