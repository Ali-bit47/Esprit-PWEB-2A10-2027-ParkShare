<?php

declare(strict_types=1);

function e(mixed $valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
}

function dateLisible(string $date): string
{
    return date('d/m/Y à H:i', strtotime($date));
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
