<?php

declare(strict_types=1);

// Page « Gestion des événements » : états, chiffres, tri, copie, actions groupées et export.

const ONGLETS_GESTION = ['' => 'Tous', 'a_valider' => 'À valider', 'publie' => 'Publiés', 'brouillon' => 'Brouillons', 'termine' => 'Terminés', 'annule' => 'Annulés'];

function finEvenement(EvenementModel $ev): int
{
    return $ev->dateFin ? strtotime($ev->dateFin) : strtotime($ev->getDateDebut()) + 4 * 3600;
}

// Un événement publié devient « en cours », puis « terminé », sans changer dans la base.
function etatGestion(EvenementModel $ev): string
{
    if ($ev->getStatut() !== 'publie') return $ev->getStatut();
    return match (true) {
        finEvenement($ev) < time() => 'termine',
        strtotime($ev->getDateDebut()) <= time() => 'en_cours',
        default => 'publie',
    };
}

function ongletGestion(EvenementModel $ev): string
{
    $etat = etatGestion($ev);
    return $etat === 'en_cours' ? 'publie' : $etat;
}

// Recherche, sélection de l’IA, onglet et tri. Sans tri demandé : les prochains d’abord, puis les plus récents.
function evenementsGestion(array $events, array $demande): array
{
    $q = trim(is_string($demande['q'] ?? null) ? $demande['q'] : '');
    $selection = is_string($demande['selection'] ?? null) && preg_match('/^\d+(?:,\d+){0,79}$/D', $demande['selection']) ? explode(',', $demande['selection']) : [];
    $onglet = is_string($demande['statut'] ?? null) && isset(ONGLETS_GESTION[$demande['statut']]) ? $demande['statut'] : '';
    $events = array_values(array_filter($events, static fn(EvenementModel $ev): bool => evenementCorrespond($ev, $q)
        && (!$selection || in_array((string) $ev->getId(), $selection, true))
        && ($onglet === '' || ongletGestion($ev) === $onglet)));
    $sens = ($demande['sens'] ?? '') === 'desc' ? -1 : 1;
    $taux = static fn(EvenementModel $ev): float => $ev->getPlacesConfirmees() / max(1, $ev->getCapacite());
    usort($events, match ($demande['tri'] ?? '') {
        'titre' => static fn($a, $b): int => $sens * strcmp(lieuNormalise($a->getTitre()), lieuNormalise($b->getTitre())),
        'places' => static fn($a, $b): int => $sens * ($taux($a) <=> $taux($b)),
        'date' => static fn($a, $b): int => $sens * strcmp($a->getDateDebut(), $b->getDateDebut()),
        default => static function ($a, $b): int {
            $passes = [finEvenement($a) < time(), finEvenement($b) < time()];
            if ($passes[0] !== $passes[1]) return $passes[0] <=> $passes[1];
            return ($passes[0] ? -1 : 1) * strcmp($a->getDateDebut(), $b->getDateDebut());
        },
    });
    return $events;
}

function chiffresGestion(PDO $db, array $events): array
{
    $chiffres = ['onglets' => array_fill_keys(array_keys(ONGLETS_GESTION), 0), 'semaine' => 0, 'reservees' => 0, 'capacite' => 0, 'prochain' => null, 'attente' => [], 'sans_parking' => []];
    $chiffres['onglets'][''] = count($events);
    foreach ($events as $ev) {
        $onglet = ongletGestion($ev);
        $chiffres['onglets'][$onglet]++;
        if ($onglet !== 'publie') continue;
        $debut = strtotime($ev->getDateDebut());
        if ($debut <= strtotime('+7 days')) $chiffres['semaine']++;
        $chiffres['reservees'] += $ev->getPlacesConfirmees();
        $chiffres['capacite'] += $ev->getCapacite();
        if (!$chiffres['prochain'] || $debut < strtotime($chiffres['prochain']->getDateDebut())) $chiffres['prochain'] = $ev;
    }
    $chiffres['attente'] = requete($db, "SELECT evenement_id, SUM(quantite) FROM reservations WHERE statut='en_attente' GROUP BY evenement_id")->fetchAll(PDO::FETCH_KEY_PAIR);
    $chiffres['sans_parking'] = array_flip(requete($db, "SELECT e.id FROM evenements e LEFT JOIN quotas_parking q ON q.evenement_id=e.id
        WHERE q.id IS NULL AND e.statut IN ('brouillon','a_valider') AND (e.propose_par IS NOT NULL OR e.parking_propose_id IS NOT NULL)")->fetchAll(PDO::FETCH_COLUMN));
    return $chiffres;
}

// La copie est un brouillon sans réservation ni place de parking, à la même heure, une semaine plus tard ou plus.
function dupliquerEvenement(PDO $db, int $id): int
{
    $source = requete($db, 'SELECT * FROM evenements WHERE id=?', [$id])->fetch();
    if (!$source) throw new DomainException('Cet événement n’existe plus.');
    $debut = new DateTimeImmutable($source['date_debut']);
    $fin = $source['date_fin'] ? new DateTimeImmutable($source['date_fin']) : null;
    $semaines = max(1, (int) ceil((strtotime('tomorrow') - $debut->getTimestamp()) / 604800));
    $copie = array_diff_key($source, ['id' => 0]);
    $copie = ['titre' => mb_strcut($source['titre'], 0, 140, 'UTF-8') . ' (copie)', 'statut' => 'brouillon', 'propose_par' => null, 'motif_refus' => null,
        'date_debut' => $debut->modify("+$semaines weeks")->format('Y-m-d H:i:s'),
        'date_fin' => $fin?->modify("+$semaines weeks")->format('Y-m-d H:i:s')] + $copie;
    requete($db, 'INSERT INTO evenements (' . implode(',', array_keys($copie)) . ') VALUES (' . implode(',', array_fill(0, count($copie), '?')) . ')', array_values($copie));
    return (int) $db->lastInsertId();
}

// Une action par événement, chacune dans sa transaction : un refus n’empêche pas les autres.
function actionGroupee(PDO $db, string $compte, string $action, mixed $ids): array
{
    $ids = array_slice(array_unique(array_filter(array_map('intval', is_array($ids) ? $ids : []))), 0, 200);
    $faits = 0;
    foreach ($ids as $id) {
        $db->beginTransaction();
        try {
            requete($db, 'SELECT id FROM evenements WHERE id=? FOR UPDATE', [$id])->fetchColumn();
            $avant = etatEvenement($db, $id);
            EvenementController::executerAction($db, $compte, $action, $id);
            noterCourriers($db, $avant, etatEvenement($db, $id), $action, $compte);
            $db->commit();
            $faits++;
        } catch (DomainException) {
            $db->rollBack();
        } catch (Throwable $erreur) {
            $db->rollBack();
            throw $erreur;
        }
    }
    $rates = count($ids) - $faits;
    $supprimer = $action === 'supprimer';
    if (!$ids) return [false, 'Sélectionnez au moins un événement.'];
    $texte = $faits ? $faits . ' événement' . ($faits > 1 ? 's' : '') . ($supprimer ? ' supprimé' : ' confirmé') . ($faits > 1 ? 's' : '') . '.' : '';
    if ($rates) $texte .= ($texte ? ' ' : '') . $rates . ($rates > 1 ? ' n’ont pas pu être ' : ' n’a pas pu être ') . ($supprimer ? 'supprimé' : 'confirmé') . ($rates > 1 ? 's' : '')
        . ($supprimer ? '.' : ' : vérifiez la date, le parking et le statut « À valider ».');
    return [$faits > 0, $texte];
}

// Après une action, la liste revient avec la même recherche et le même onglet.
function retourGestion(): string
{
    parse_str((string) parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_QUERY), $avant);
    $garder = ($avant['page'] ?? '') === 'gestion' ? array_filter(array_intersect_key($avant, array_flip(['q', 'statut', 'tri', 'sens', 'selection'])), 'is_string') : [];
    return 'index.php?' . http_build_query(['page' => 'gestion'] + $garder);
}

function exporterEvenements(PDO $db, array $events, array $statuts): void
{
    $attente = chiffresGestion($db, $events)['attente'];
    $lignes = [];
    $entetes = ['Événement', 'Catégorie', 'Lieu', 'Début', 'Fin', 'Statut', 'Places réservées', 'Capacité', 'Remplissage', 'Liste d’attente', 'Proposé par'];
    foreach ($events as $ev) {
        $lignes[] = [$ev->getTitre(), categoriesEvenements()[categorieEvenement($ev)], $ev->getLieu(), date('d/m/Y H:i', strtotime($ev->getDateDebut())),
            $ev->dateFin ? date('d/m/Y H:i', strtotime($ev->dateFin)) : '', $statuts[etatGestion($ev)], $ev->getPlacesConfirmees(), $ev->getCapacite(),
            round($ev->getPlacesConfirmees() * 100 / max(1, $ev->getCapacite())) . ' %', (int) ($attente[$ev->getId()] ?? 0),
            $ev->getProposePar() ? nomCompte($ev->getProposePar()) : 'Administration'];
    }
    exporterTableau('evenements-parkshare-' . date('Y-m-d'), 'Événements', '', $entetes, $lignes);
}

// Un export s’ouvre dans le navigateur, sans tableur. « format=csv » télécharge le même tableau pour Excel.
function exporterTableau(string $fichier, string $titre, string $sousTitre, array $entetes, array $lignes): void
{
    header('Cache-Control: no-store');
    if (($_GET['format'] ?? '') !== 'csv') {
        header('Content-Type: text/html; charset=UTF-8');
        require dirname(__DIR__) . '/views/export.php';
        return;
    }
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $fichier . '.csv"');
    // Un tableur ne doit jamais exécuter un texte comme une formule.
    $sur = static fn (mixed $texte): string => preg_match('/^\s*[=+\-@]/u', (string) $texte) ? "'" . $texte : (string) $texte;
    $sortie = fopen('php://output', 'w');
    fwrite($sortie, "\xEF\xBB\xBF");
    foreach ([$entetes, ...$lignes] as $ligne) fputcsv($sortie, array_map($sur, $ligne), ';', '"', '');
    fclose($sortie);
}
