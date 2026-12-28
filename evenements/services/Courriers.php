<?php

declare(strict_types=1);

// File d’attente des e-mails. Un message est noté dans la même transaction que l’action, puis envoyé
// par courrier.php en arrière-plan : une panne de Gmail ne bloque ni une réservation ni une page.

function reglagesCourriel(): array
{
    static $reglages;
    return $reglages ??= require dirname(__DIR__) . '/config/courriels.php';
}

// Adresse du site pour les liens des e-mails. L’adresse demandée par le navigateur n’est acceptée que sur
// cet ordinateur ou le réseau local : sinon quelqu’un pourrait glisser un faux site dans un vrai message.
function adresseSite(?string $forcer = null): string
{
    static $adresse;
    $valide = static fn (string $url): bool => (bool) preg_match(
        '~^https?://(localhost|127\.0\.0\.1|10(\.\d{1,3}){3}|192\.168(\.\d{1,3}){2}|172\.(1[6-9]|2\d|3[01])(\.\d{1,3}){2})(:\d{1,5})?(/[A-Za-z0-9._%/-]*)?$~D', $url);
    if ($forcer !== null && $valide($forcer)) $adresse = rtrim($forcer, '/');
    if ((string) reglagesCourriel()['adresse'] !== '') return rtrim(reglagesCourriel()['adresse'], '/');
    if ($adresse !== null) return $adresse;
    if (PHP_SAPI !== 'cli') {
        $chemin = preg_replace('~(/evenements/public)?/[^/]*$~', '', str_replace(chr(92), '/', $_SERVER['SCRIPT_NAME'] ?? ''));
        $url = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? '') . $chemin;
        if ($valide($url)) return $adresse = $url;
    }
    return $adresse = 'http://localhost/ParkShare';
}

// Les comptes d’exemple ont des adresses inventées : rien n’y est envoyé.
function adresseFictive(string $adresse): bool
{
    $domaine = strtolower(substr((string) strrchr($adresse, '@'), 1));
    return in_array($domaine, reglagesCourriel()['domaines_fictifs'], true)
        || preg_match('/(^|\.)(example(\.(com|net|org))?|test|invalid|localhost|local)$/', $domaine);
}

// « @admin » désigne le compte Gmail connecté, connu seulement au moment de l’envoi.
function ajouterCourrier(PDO $db, string $type, ?string $destinataire, array $donnees, ?string $valableJusqua = null, ?string $cle = null): bool
{
    $destinataire = trim((string) $destinataire);
    if ($destinataire !== '@admin') {
        if (!filter_var($destinataire, FILTER_VALIDATE_EMAIL)) return false;
        if (adresseFictive($destinataire)) return false;
    }
    // Les liens gardent l’adresse utilisée par la personne, même si un autre visiteur déclenche l’envoi.
    $donnees += ['site' => adresseSite()];
    try {
        $ajout = requete($db, 'INSERT IGNORE INTO courriers (type,destinataire,donnees,cle,valable_jusqua) VALUES (?,?,?,?,?)', [
            $type, $destinataire, json_encode($donnees, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            hash('sha256', $cle ?? $type . bin2hex(random_bytes(16))),
            $valableJusqua ?? date('Y-m-d H:i:s', strtotime('+3 days')),
        ]);
    } catch (PDOException $erreur) {
        // 1213 : MySQL a déjà annulé toute la transaction, l’action elle-même doit donc échouer.
        if (($erreur->errorInfo[1] ?? 0) === 1213) throw $erreur;
        error_log('ParkShare courrier non noté : ' . $erreur->getMessage());
        return false;
    }
    if (!$ajout->rowCount()) return false;
    prevoirCourrier();
    return true;
}

// Termine la page normalement, puis lance l’envoi à part.
function prevoirCourrier(): void
{
    static $prevu = false;
    if ($prevu || PHP_SAPI === 'cli') return;
    $prevu = true;
    ob_start();
    register_shutdown_function(static function (): void {
        $taille = 0;
        foreach (ob_get_status(true) as $tampon) $taille += $tampon['buffer_used'];
        // La taille exacte permet au navigateur de finir sans attendre le processus d’envoi.
        if (!headers_sent()) {
            header('Content-Length: ' . $taille);
            header('Connection: close');
        }
        while (ob_get_level()) ob_end_flush();
        flush();
        if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
        lancerCourrier();
    });
}

function lancerCourrier(): bool
{
    @touch(temoinCourrier());
    $dossiers = array_unique([dirname(PHP_BINARY), dirname((string) php_ini_loaded_file()), 'C:\xampp\php', 'C:\xamp\php']);
    foreach ($dossiers as $dossier) {
        $php = $dossier . DIRECTORY_SEPARATOR . (PHP_OS_FAMILY === 'Windows' ? 'php-win.exe' : 'php');
        if (!is_file($php) || !function_exists('proc_open')) continue;
        $rien = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
        $processus = @proc_open([$php, dirname(__DIR__) . '/courrier.php', '--site=' . adresseSite()],
            [['file', $rien, 'r'], ['file', $rien, 'w'], ['file', $rien, 'w']], $tuyaux);
        if ($processus) return true;
    }
    error_log('ParkShare : envoi en arrière-plan impossible, lancez php evenements/courrier.php');
    return false;
}

function temoinCourrier(): string
{
    return sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'parkshare-courrier-' . substr(md5(__DIR__), 0, 10);
}

// Les rappels dépendent de l’heure : une visite toutes les dix minutes suffit à les faire partir, même sans la tâche Windows de rappels.ps1.
function verifierRappels(): void
{
    $dernier = @filemtime(temoinCourrier());
    if (!$dernier || $dernier < time() - 600) prevoirCourrier();
}

function ficheCourriel(array $ligne): array
{
    $parking = $ligne['parking_id']
        ? nomAfficheParking((int) $ligne['parking_id'], ['nom' => $ligne['parking_nom'], 'ville' => $ligne['parking_ville'] ?: $ligne['lieu']]) : '';
    return [
        'id' => (int) $ligne['id'], 'titre' => $ligne['titre'], 'adresse' => $ligne['adresse_lieu'] ?: $ligne['lieu'],
        'date_debut' => $ligne['date_debut'], 'date_fin' => $ligne['date_fin'], 'parking' => $parking,
        'itineraire' => itineraireReservation($ligne),
    ];
}

// Photo d’un événement et de ses réservations, prise avant et après chaque action.
function etatEvenement(PDO $db, int $id): ?array
{
    if (!$id) return null;
    $ligne = requete($db, 'SELECT e.id,e.titre,e.lieu,e.adresse_lieu,e.date_debut,e.date_fin,e.capacite,e.statut,e.propose_par,e.motif_refus,
        q.fin AS fin_parking,q.total_millimes,p.id AS parking_id,p.nom AS parking_nom,p.ville AS parking_ville,
        (SELECT COUNT(*) FROM places_evenement s WHERE s.quota_id=q.id) AS places_gardees
        FROM evenements e LEFT JOIN quotas_parking q ON q.evenement_id=e.id
        LEFT JOIN parkings_demo p ON p.id=COALESCE(q.parking_id,e.parking_propose_id) WHERE e.id=?', [$id])->fetch();
    if (!$ligne) return null;
    $etat = ['ligne' => $ligne, 'fiche' => ficheCourriel($ligne), 'reservations' => [], 'organisateur' => null];
    foreach (requete($db, 'SELECT * FROM reservations WHERE evenement_id=?', [$id]) as $r) $etat['reservations'][$r['id']] = $r + ['places' => []];
    foreach (requete($db, 'SELECT s.reservation_id,s.niveau,s.numero FROM places_evenement s JOIN reservations r ON r.id=s.reservation_id
        WHERE r.evenement_id=? ORDER BY s.niveau,s.numero', [$id]) as $place) {
        $etat['reservations'][$place['reservation_id']]['places'][] = nomNiveau((int) $place['niveau']) . ' · ' . nomPlace((int) $place['numero']);
    }
    $etat['organisateur'] = compteSite($ligne['propose_par'])['email'] ?? null;
    return $etat;
}

function lettreParticipant(array $etat, array $r): array
{
    return ['prenom' => $r['prenom'] ?: (compteSite($r['participant'])['prenom'] ?? ''), 'fiche' => $etat['fiche'] + [
        'quantite' => (int) $r['quantite'], 'places' => $r['places'], 'offre_jusqua' => $r['offre_jusqua'], 'arrive_le' => $r['arrive_le'],
    ]];
}

// Ce qui change pour une personne qui a déjà réservé : libellé, nouveau, ancien.
function changementsEvenement(array $avant, array $apres): array
{
    $a = $avant['fiche'];
    $b = $apres['fiche'];
    $moment = static fn (string $date): string => date('d/m/Y à H \h i', strtotime($date));
    $lignes = [];
    if ($a['titre'] !== $b['titre']) $lignes['Nouveau nom'] = ['Nom', $b['titre'], $a['titre']];
    if ($a['date_debut'] !== $b['date_debut']) {
        $lignes[substr($a['date_debut'], 0, 10) === substr($b['date_debut'], 0, 10) ? 'Nouvel horaire' : 'Nouvelle date'] = ['Début', $moment($b['date_debut']), $moment($a['date_debut'])];
    }
    if ($a['date_fin'] !== $b['date_fin'] && $b['date_fin']) $lignes['Nouvelle heure de fin'] = ['Fin', $moment($b['date_fin']), $a['date_fin'] ? $moment($a['date_fin']) : 'Non précisée'];
    if ($a['adresse'] !== $b['adresse']) $lignes['Nouveau lieu'] = ['Lieu', $b['adresse'], $a['adresse']];
    if ($a['parking'] !== $b['parking'] && $b['parking'] !== '') $lignes['Nouveau parking'] = ['Parking', $b['parking'], $a['parking'] ?: 'Non précisé'];
    return $lignes;
}

// Compare l’événement avant et après une action, puis note chaque message utile.
function noterCourriers(PDO $db, ?array $avant, ?array $apres, string $action, string $compte): void
{
    if (!$avant && !$apres) return;
    $statutAvant = $avant['ligne']['statut'] ?? null;
    $statutApres = $apres['ligne']['statut'] ?? null;
    $futurAvant = $avant && strtotime($avant['ligne']['date_debut']) > time();
    $futurApres = $apres && strtotime($apres['ligne']['date_debut']) > time();
    $changements = $statutAvant === 'publie' && $statutApres === 'publie' && $futurApres ? changementsEvenement($avant, $apres) : [];
    $actif = static fn (?array $r): bool => $r && in_array($r['statut'], ['confirmee', 'en_attente'], true);

    foreach (($avant['reservations'] ?? []) + ($apres['reservations'] ?? []) as $rid => $_) {
        $a = $avant['reservations'][$rid] ?? null;
        $b = $apres['reservations'][$rid] ?? null;
        if (!$actif($b)) {
            if (!$actif($a) || !$futurAvant) continue;
            $attente = $a['statut'] === 'en_attente';
            $type = match (true) {
                $action === 'annuler' && memeCompte($a['participant'], $compte) => $attente ? 'attente-quittee' : 'reservation-annulee',
                $statutApres !== 'publie' => 'evenement-annule',
                $attente && $a['offre_jusqua'] && strtotime($a['offre_jusqua']) <= time() => 'offre-expiree',
                default => 'reservation-retiree',
            };
            ajouterCourrier($db, $type, $a['email'], lettreParticipant($avant, $a));
            continue;
        }
        $lettre = lettreParticipant($apres, $b);
        $deja = $actif($a);
        if ($b['statut'] === 'en_attente' && $b['offre_jusqua'] && $b['offre_jusqua'] !== ($deja ? $a['offre_jusqua'] : null)) {
            ajouterCourrier($db, 'place-liberee', $b['email'], $lettre, $b['offre_jusqua']);
        } elseif ($b['statut'] === 'en_attente' && !$deja) {
            ajouterCourrier($db, 'liste-attente', $b['email'], $lettre);
        }
        // La confirmation et le rappel de 14 jours sont suivis dans la réservation elle-même (traiterCourrier).
        if ($b['statut'] === 'confirmee' && $a && ($a['statut'] !== 'confirmee') && $b['email']) prevoirCourrier();
        if ($b['statut'] === 'confirmee' && !$a && $b['email']) prevoirCourrier();
        if (!$deja) continue;

        $placesChangees = $a['statut'] === 'confirmee' && $b['statut'] === 'confirmee' && $a['places'] !== $b['places'] && $b['places'];
        $lignes = $changements;
        $parPlaces = in_array($action, ['changer-places', 'modifier-reservation'], true);
        if (!$parPlaces && $placesChangees && $statutApres === 'publie' && $futurApres) {
            $lignes['Nouvelle place de parking'] = [count($b['places']) > 1 ? 'Vos places' : 'Votre place', implode("\n", $b['places']), implode(', ', $a['places']) ?: 'Non attribuée'];
        } elseif ($placesChangees && $futurApres) {
            ajouterCourrier($db, 'places-modifiees', $b['email'], $lettre + ['anciennes' => $a['places']]);
        }
        if ($lignes) {
            ajouterCourrier($db, 'evenement-modifie', $b['email'], $lettre + [
                'quoi' => count($lignes) === 1 ? array_key_first($lignes) : 'Changements importants',
                'lignes' => array_values($lignes), 'attente' => $b['statut'] === 'en_attente',
            ] + ($b['statut'] === 'confirmee' ? ['agenda' => agendaCourriel($apres, $b)] : []), $apres['ligne']['date_debut']);
        }
        $identite = static fn (array $r): array => ['Nom complet' => trim($r['prenom'] . ' ' . $r['nom']), 'Téléphone' => trim(chunk_split((string) $r['telephone'], 2, ' '))];
        if ($identite($a) !== $identite($b)) {
            $details = [];
            foreach ($identite($b) as $libelle => $valeur) {
                $ancien = $identite($a)[$libelle];
                $details[] = $ancien !== $valeur && $ancien !== '' ? [$libelle, $valeur, $ancien] : [$libelle, $valeur];
            }
            ajouterCourrier($db, 'coordonnees-modifiees', $b['email'], $lettre + ['lignes' => $details]);
        }
        if (!$a['arrive_le'] && $b['arrive_le']) ajouterCourrier($db, 'arrivee', $b['email'], $lettre, date('Y-m-d H:i:s', strtotime('+1 day')), 'arrivee-' . $rid . '-' . $b['billet']); // une seule fois, même si l’arrivée est corrigée
    }
    noterCourriersOrganisateur($db, $avant, $apres, $action);
}

function noterCourriersOrganisateur(PDO $db, ?array $avant, ?array $apres, string $action): void
{
    $etat = $apres ?? $avant;
    $organisateur = compteSite($etat['ligne']['propose_par']);
    if (!$organisateur || !$avant) return;
    $de = $avant['ligne']['statut'];
    $vers = $apres['ligne']['statut'] ?? 'supprime';
    $lignes = $etat['fiche']['parking'] !== '' ? [['Parking', $etat['fiche']['parking']]] : [];
    if ((int) $etat['ligne']['places_gardees']) $lignes[] = ['Places gardées', (string) $etat['ligne']['places_gardees']];
    $donnees = ['prenom' => $organisateur['prenom'], 'organisateur' => trim($organisateur['prenom'] . ' ' . $organisateur['nom']), 'fiche' => $etat['fiche'], 'lignes' => $lignes];
    $futur = strtotime($avant['ligne']['date_debut']) > time();
    $type = match (true) {
        $de === 'brouillon' && $vers === 'a_valider' => 'proposition-envoyee',
        $de === 'a_valider' && $vers === 'publie' => 'proposition-publiee',
        $action === 'refuser-evenement' && $vers === 'brouillon' => 'proposition-refusee',
        $action === 'retirer-proposition' => 'proposition-retiree',
        $futur && in_array($de, ['a_valider', 'publie'], true) && in_array($vers, ['annule', 'supprime'], true) => 'organisateur-annule',
        default => null,
    };
    if ($type === 'proposition-refusee') $donnees['motif'] = $apres['ligne']['motif_refus'];
    if ($type) ajouterCourrier($db, $type, $avant['organisateur'], $donnees);
    if ($type === 'proposition-envoyee') ajouterCourrier($db, 'admin-proposition', '@admin', $donnees, date('Y-m-d H:i:s', strtotime('+7 days')));

    $prises = static fn (?array $e): int => array_sum(array_map(static fn (array $r): int => $r['statut'] === 'confirmee' ? (int) $r['quantite'] : 0, $e['reservations'] ?? []));
    $capacite = (int) $etat['ligne']['capacite'];
    if ($vers === 'publie' && $capacite && $prises($avant) < $capacite && $prises($apres) >= $capacite) {
        ajouterCourrier($db, 'organisateur-complet', $apres['organisateur'], ['lignes' => [...$lignes, ['Places réservées', "$capacite sur $capacite"]]] + $donnees,
            null, "complet-{$etat['ligne']['id']}-$capacite");
    }
}

function agendaCourriel(array $etat, array $r): string
{
    return calendrierReservation(['reservation_id' => $r['id'], 'lieu' => $etat['fiche']['adresse']] + $etat['ligne']);
}

// Messages liés à un compte du site principal. Une erreur ici ne bloque jamais le compte.
function courrierCompte(string $type, string $email, string $prenom, array $lignes = [], array $plus = []): void
{
    try {
        // Les réservations suivent la nouvelle adresse du compte.
        if ($type === 'compte-email' && !empty($lignes[0][2])) {
            requete(connexion(), 'UPDATE reservations SET email=? WHERE email=?', [$lignes[0][1], $lignes[0][2]]);
        }
        ajouterCourrier(connexion(), $type, $email, ['prenom' => $prenom, 'lignes' => $lignes] + $plus);
    } catch (Throwable $erreur) {
        error_log('ParkShare courrier de compte : ' . $erreur->getMessage());
    }
}
