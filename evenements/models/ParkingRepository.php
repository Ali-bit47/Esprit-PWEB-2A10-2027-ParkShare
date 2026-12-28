<?php

declare(strict_types=1);

function nomNiveau(int $niveau): string
{
    return $niveau ? 'Étage ' . $niveau : 'RDC';
}

function nomPlace(int $numero): string
{
    return chr(65 + intdiv($numero - 1, 10)) . sprintf('%02d', (($numero - 1) % 10) + 1);
}

function placesBloquees(PDO $db, int $parking, string $debut, string $fin, int $horsEvenement = 0): array
{
    $lignes = requete($db, 'SELECT p.niveau, p.numero FROM places_evenement p
        JOIN quotas_parking q ON q.id=p.quota_id WHERE q.parking_id=? AND q.debut < ? AND q.fin > ? AND q.evenement_id<>?',
        [$parking, $fin, $debut, $horsEvenement])->fetchAll();
    $bloquees = [];
    foreach ($lignes as $ligne) {
        $bloquees[$ligne['niveau']][$ligne['numero']] = true;
    }
    return $bloquees;
}

// Occupation simulée des parkings de démo : un étage presque plein, un partagé, un vide.
// Elle dépend seulement du parking, de l’étage et du jour d’arrivée. Elle ne bouge donc pas pendant le choix.
function occupationDemo(int $parking, int $niveaux, string $debut): array
{
    $hasard = static fn (string $cle): int => (int) hexdec(substr(md5($parking . '|' . substr($debut, 0, 10) . '|' . $cle), 0, 7));
    $profils = ['plein' => [48, 54], 'partage' => [18, 34], 'vide' => [0, 0]];
    $ordre = array_keys($profils);
    usort($ordre, static fn (string $a, string $b): int => $hasard($a) <=> $hasard($b));
    if ($niveaux === 1) $ordre = [['plein', 'partage', 'partage', 'vide'][$hasard('unique') % 4]];
    $occupees = [];
    for ($niveau = 0; $niveau < $niveaux; $niveau++) {
        [$minimum, $maximum] = $profils[$ordre[$niveau % count($ordre)]];
        $nombre = $minimum + $hasard('nombre' . $niveau) % ($maximum - $minimum + 1);
        $rangs = [];
        for ($numero = 1; $numero <= 60; $numero++) $rangs[$numero] = $hasard($niveau . ':' . $numero);
        asort($rangs);
        $occupees[$niveau] = array_fill_keys(array_slice(array_keys($rangs), 0, $nombre), true);
    }
    return $occupees;
}

// Places prises par d’autres événements, plus l’occupation simulée de la démo.
function placesIndisponibles(PDO $db, int $parking, int $niveaux, string $debut, string $fin, int $horsEvenement = 0): array
{
    $indisponibles = occupationDemo($parking, $niveaux, $debut);
    foreach (placesBloquees($db, $parking, $debut, $fin, $horsEvenement) as $niveau => $numeros) {
        $indisponibles[$niveau] = ($indisponibles[$niveau] ?? []) + $numeros;
    }
    return $indisponibles;
}

function equipementsParking(): array
{
    return ['pmr' => 'PMR', 'recharge' => 'Borne électrique', 'large' => 'Grand véhicule'];
}

function modifierPlanParking(PDO $db, int $evenementId, array $form): void
{
    $event = requete($db, 'SELECT statut FROM evenements WHERE id=? FOR UPDATE', [$evenementId])->fetchColumn();
    $quota = requete($db, 'SELECT * FROM quotas_parking WHERE evenement_id=? FOR UPDATE', [$evenementId])->fetch();
    if (!$event || $event === 'annule' || !$quota || strtotime($quota['fin']) <= time()) {
        throw new DomainException('Ce plan ne peut plus être modifié.');
    }
    $niveaux = requete($db, 'SELECT niveaux FROM parkings_demo WHERE id=? FOR UPDATE', [$quota['parking_id']])->fetchColumn();
    $niveau = filter_var($form['niveau'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    if ($niveau === false || $niveau >= (int) $niveaux) throw new DomainException('Choisissez un étage valide.');

    $actuelles = requete($db, 'SELECT numero FROM places_evenement WHERE quota_id=? AND niveau=? ORDER BY numero FOR UPDATE', [$quota['id'], $niveau])->fetchAll(PDO::FETCH_COLUMN);
    if (implode(',', $actuelles) !== ($form['plan_initial'] ?? null)) {
        throw new DomainException('Le plan a changé. Vérifiez les places avant de réessayer.');
    }

    $saisie = $form['places'] ?? [];
    if (!is_array($saisie) || count($saisie) > 60) throw new DomainException('Vérifiez les places sélectionnées.');
    $souhaitees = [];
    foreach ($saisie as $valeur) {
        $numero = filter_var($valeur, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 60]]);
        if (!$numero) throw new DomainException('Vérifiez les places sélectionnées.');
        $souhaitees[] = $niveau . ':' . $numero;
    }
    $autres = requete($db, "SELECT CONCAT(niveau, ':', numero) FROM places_evenement WHERE quota_id=? AND niveau<>?", [$quota['id'], $niveau])->fetchAll(PDO::FETCH_COLUMN);
    $total = remplacerPlacesEvenement($db, $quota, [...$autres, ...$souhaitees], (int) $quota['parking_id'],
        new DateTimeImmutable($quota['debut']), new DateTimeImmutable($quota['fin']));
    requete($db, 'UPDATE evenements SET capacite=? WHERE id=?', [$total, $evenementId]);
    promouvoirListeAttente($db, $evenementId);
}

// Remplace les places d’un événement par la sélection donnée (codes « étage:numéro »), sur ce parking et ce créneau.
// Les places déjà attribuées restent toujours gardées. Renvoie le nouveau nombre de places.
function remplacerPlacesEvenement(PDO $db, array $quota, array $codes, int $parkingId, DateTimeImmutable $debut, DateTimeImmutable $fin): int
{
    if ($fin->getTimestamp() <= time()) throw new DomainException('Ce plan ne peut plus être modifié.');
    $evenementId = (int) $quota['evenement_id'];
    $actuelles = $souhaitees = [];
    $invites = 0;
    foreach (requete($db, 'SELECT niveau,numero,invite,reservation_id,cle_invite FROM places_evenement WHERE quota_id=? FOR UPDATE', [$quota['id']])->fetchAll() as $place) {
        $code = $place['niveau'] . ':' . $place['numero'];
        $actuelles[$code] = [(int) $place['niveau'], (int) $place['numero']];
        if ($place['invite'] !== null || $place['reservation_id'] !== null || $place['cle_invite'] !== null) $souhaitees[$code] = $actuelles[$code];
        $invites += (int) ($place['reservation_id'] === null && $place['invite'] !== null);
    }
    foreach ($codes as $code) {
        $place = is_string($code) ? codePlace($code) : null;
        if (!$place) throw new DomainException('La sélection contient des places invalides.');
        $souhaitees[$place[0] . ':' . $place[1]] = $place;
    }
    if (count($souhaitees) > max(60, count($actuelles))) throw new DomainException('Choisissez 60 places maximum.');
    $confirmees = (int) requete($db, "SELECT COALESCE(SUM(quantite),0) FROM reservations WHERE evenement_id=? AND statut='confirmee'", [$evenementId])->fetchColumn();
    if (count($souhaitees) < max(1, $confirmees + $invites)) {
        throw new DomainException('Gardez au moins une place et suffisamment de places pour les réservations existantes.');
    }

    // Les places retirées d’abord : elles ne doivent pas bloquer un changement de créneau ou de parking.
    foreach (array_diff_key($actuelles, $souhaitees) as [$niveau, $numero]) {
        requete($db, 'DELETE FROM places_evenement WHERE quota_id=? AND niveau=? AND numero=?', [$quota['id'], $niveau, $numero]);
    }
    deplacerQuotaEvenement($db, $quota, $parkingId, $debut, $fin);
    $niveaux = (int) requete($db, 'SELECT niveaux FROM parkings_demo WHERE id=? FOR UPDATE', [$parkingId])->fetchColumn();
    $bloquees = placesIndisponibles($db, $parkingId, $niveaux, $debut->format('Y-m-d H:i:s'), $fin->format('Y-m-d H:i:s'), $evenementId);
    $ajouts = array_diff_key($souhaitees, $actuelles);
    $prises = [];
    foreach ($ajouts as [$niveau, $numero]) {
        if ($niveau >= $niveaux) throw new DomainException('La sélection contient des places invalides.');
        if (isset($bloquees[$niveau][$numero])) $prises[] = nomNiveau($niveau) . ' · ' . nomPlace($numero);
    }
    if ($prises) {
        throw new DomainException((count($prises) > 1 ? 'Ces places sont déjà prises sur ce créneau : ' : 'Cette place est déjà prise sur ce créneau : ')
            . implode(', ', $prises) . '. Choisissez-en d’autres.');
    }
    foreach ($ajouts as [$niveau, $numero]) {
        requete($db, 'INSERT INTO places_evenement (quota_id,niveau,numero) VALUES (?,?,?)', [$quota['id'], $niveau, $numero]);
    }
    requete($db, 'UPDATE quotas_parking SET total_millimes=? WHERE id=?',
        [(int) round(count($souhaitees) * tarifParking($niveaux) * ($fin->getTimestamp() - $debut->getTimestamp()) / 3600), $quota['id']]);
    return count($souhaitees);
}

function tarifParking(int $niveaux): int
{
    return $niveaux > 1 ? 3000 : 2000;
}

function deplacerQuotaEvenement(PDO $db, array $quota, int $parkingId, DateTimeImmutable $debut, DateTimeImmutable $fin): void
{
    $ancienParking = (int) $quota['parking_id'];
    $debutSql = $debut->format('Y-m-d H:i:s');
    $finSql = $fin->format('Y-m-d H:i:s');
    $changementParking = $parkingId !== $ancienParking;
    if (!$changementParking && $debutSql === $quota['debut'] && $finSql === $quota['fin']) return;

    $parkings = requete($db, 'SELECT id,niveaux FROM parkings_demo WHERE id IN (?,?) ORDER BY id FOR UPDATE',
        [$ancienParking, $parkingId])->fetchAll(PDO::FETCH_KEY_PAIR);
    if (!isset($parkings[$parkingId])) throw new DomainException('Choisissez un parking disponible.');
    $niveaux = (int) $parkings[$parkingId];
    $places = requete($db, 'SELECT niveau,numero FROM places_evenement WHERE quota_id=?', [$quota['id']])->fetchAll();
    $bloquees = placesBloquees($db, $parkingId, $debutSql, $finSql, (int) $quota['evenement_id']);
    foreach ($places as $place) {
        if ($place['niveau'] >= $niveaux) {
            throw new DomainException('Le parking choisi ne comporte pas tous les étages des places réservées.');
        }
        if (isset($bloquees[$place['niveau']][$place['numero']])) {
            throw new DomainException(nomNiveau((int) $place['niveau']) . ' · ' . nomPlace((int) $place['numero'])
                . ' est déjà réservée sur ce créneau. Choisissez un autre créneau ou parking.');
        }
    }
    $total = (int) round(count($places) * tarifParking($niveaux) * ($fin->getTimestamp() - $debut->getTimestamp()) / 3600);
    requete($db, 'UPDATE quotas_parking SET parking_id=?,debut=?,fin=?,total_millimes=?,
        acces_consigne=IF(?,?,acces_consigne),acces_photo=IF(?,?,acces_photo) WHERE id=?',
        [$parkingId, $debutSql, $finSql, $total, (int) $changementParking, '', (int) $changementParking, '', $quota['id']]);
}

function creerQuota(PDO $db, int $id, array $form, bool $occupationDemo = true): void
{
    $event = requete($db, 'SELECT * FROM evenements WHERE id=? FOR UPDATE', [$id])->fetch();
    if (!$event || !in_array($event['statut'], ['publie', 'a_valider', 'brouillon'], true) || strtotime($event['date_debut']) <= time()) {
        throw new DomainException('Choisissez un événement à venir.');
    }
    if (requete($db, 'SELECT id FROM quotas_parking WHERE evenement_id=?', [$id])->fetchColumn()) {
        throw new DomainException('Un quota existe déjà pour cet événement.');
    }
    $parkingId = (int) ($event['parking_propose_id'] ?? $form['parking'] ?? 0);
    $parking = requete($db, 'SELECT * FROM parkings_demo WHERE id=? FOR UPDATE', [$parkingId])->fetch();
    $niveau = filter_var($form['niveau'] ?? null, FILTER_VALIDATE_INT);
    $places = $form['places'] ?? null;
    $fin = isset($event['date_fin']) ? str_replace(' ', 'T', substr($event['date_fin'], 0, 16)) : (string) ($form['fin'] ?? '');
    $dateFin = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $fin);
    if (!$parking || $niveau === false || $niveau < 0 || $niveau >= $parking['niveaux']
        || !$dateFin || $dateFin->format('Y-m-d\TH:i') !== $fin
        || $dateFin->format('Y-m-d H:i:s') <= $event['date_debut']) {
        throw new DomainException('Vérifiez le parking, l’étage et l’heure de fin.');
    }
    $finSql = $dateFin->format('Y-m-d H:i:s');
    $bloquees = $occupationDemo
        ? placesIndisponibles($db, (int) $parking['id'], (int) $parking['niveaux'], $event['date_debut'], $finSql)
        : placesBloquees($db, (int) $parking['id'], $event['date_debut'], $finSql);
    $plan = [];
    if (($form['repartition_aleatoire'] ?? '') === '1') {
        $nombre = filter_var($form['quantite_aleatoire'] ?? '', FILTER_VALIDATE_INT);
        $niveaux = ($form['niveaux_aleatoires'] ?? '') === 'tous' ? range(0, (int) $parking['niveaux'] - 1) : [$niveau];
        foreach ($niveaux as $etage) {
            $libres = array_diff(range(1, 60), array_keys($bloquees[$etage] ?? []));
            foreach ($libres as $numero) $plan[] = [$etage, $numero];
        }
        if (!$nombre || $nombre < 1 || $nombre > min(60, count($plan))) {
            throw new DomainException('Choisissez entre 1 et ' . min(60, count($plan)) . ' places libres pour la répartition.');
        }
        shuffle($plan);
        $plan = array_slice($plan, 0, $nombre);
    } else {
        if (!is_array($places) || !$places || count($places) > 60) {
            throw new DomainException('Sélectionnez au moins une place sur le plan.');
        }
        $prises = [];
        foreach ($places as $code) {
            $place = is_string($code) ? codePlace($code) : null;
            if (!$place || $place[0] >= (int) $parking['niveaux'] || isset($plan[$code])) {
                throw new DomainException('La sélection contient des places invalides.');
            }
            if (isset($bloquees[$place[0]][$place[1]])) $prises[] = nomNiveau($place[0]) . ' · ' . nomPlace($place[1]);
            $plan[$code] = $place;
        }
        if ($prises) {
            throw new DomainException((count($prises) > 1 ? 'Ces places viennent d’être prises : ' : 'Cette place vient d’être prise : ')
                . implode(', ', $prises) . '. Vos autres places sont gardées.');
        }
        $nombre = count($plan);
    }
    $duree = $dateFin->getTimestamp() - strtotime($event['date_debut']);
    $total = (int) round($nombre * tarifParking((int) $parking['niveaux']) * $duree / 3600);
    requete($db, 'INSERT INTO quotas_parking (evenement_id,parking_id,debut,fin,lien,total_millimes) VALUES (?,?,?,?,?,?)',
        [$id,$parking['id'],$event['date_debut'],$finSql,bin2hex(random_bytes(24)),$total]);
    $quota = (int) $db->lastInsertId();
    if ($event['parking_propose_id'] !== null && in_array($event['statut'], ['a_valider','brouillon'], true)) {
        requete($db, 'UPDATE evenements SET capacite=? WHERE id=?', [$nombre, $id]);
    }
    $insert = $db->prepare('INSERT INTO places_evenement (quota_id,niveau,numero) VALUES (?,?,?)');
    foreach ($plan as [$etage, $numero]) {
        $insert->execute([$quota,$etage,$numero]);
    }
}

// « 1:25 » désigne la place 25 de l’étage 1.
function codePlace(string $code): ?array
{
    return preg_match('/^([0-9]{1,2}):([1-9]|[1-5][0-9]|60)$/D', $code, $parties) ? [(int) $parties[1], (int) $parties[2]] : null;
}

function attribuerPlace(PDO $db, array $quota, string $cle, array $form): void
{
    $nom = trim((string) ($form['invite'] ?? ''));
    if ($nom === '' || mb_strlen($nom) > 100) {
        throw new DomainException('Saisissez votre nom (100 caractères maximum).');
    }
    if (requete($db, 'SELECT numero FROM places_evenement WHERE quota_id=? AND cle_invite=?',
        [$quota['id'],$cle])->fetchColumn()) {
        throw new DomainException('Vous avez déjà une place pour cet événement.');
    }
    [$niveau, $numero] = codePlace(is_string($form['numero'] ?? null) ? $form['numero'] : '') ?? [-1, 0];
    $stmt = requete($db, 'UPDATE places_evenement SET invite=?, cle_invite=?
        WHERE quota_id=? AND niveau=? AND numero=? AND cle_invite IS NULL AND invite IS NULL AND reservation_id IS NULL',
        [$nom,$cle,$quota['id'],$niveau,$numero]);
    if (!$stmt->rowCount()) {
        throw new DomainException('Cette place est indisponible. Choisissez-en une autre.');
    }
}

function lieuNormalise(string $lieu): string
{
    $lieu = mb_strtolower(trim($lieu));
    $lieu = strtr($lieu, ['é'=>'e','è'=>'e','ê'=>'e','à'=>'a','â'=>'a','î'=>'i','ï'=>'i','ô'=>'o','û'=>'u','ç'=>'c']);
    return str_replace('ariena', 'ariana', $lieu);
}

function localitesTunisie(): array
{
    static $localites;
    return $localites ??= json_decode(file_get_contents(dirname(__DIR__) . '/public/lieux-tunisie.json'), true, 512, JSON_THROW_ON_ERROR);
}

function gouvernoratsTunisie(): array
{
    static $gouvernorats;
    return $gouvernorats ??= json_decode(file_get_contents(__DIR__ . '/../public/gouvernorats-tunisie.geojson'), true)['features'] ?? [];
}

function filtreGouvernorat(string $iso, string $nom = ''): ?array
{
    if ($iso === '' && $nom === '') return null;
    $recherche = lieuNormalise($nom);
    foreach (gouvernoratsTunisie() as $feature) {
        if ($iso !== '' && $feature['properties']['iso'] === $iso) return $feature;
        if ($iso === '' && $recherche === lieuNormalise($feature['properties']['nom'])) return $feature;
    }
    return null;
}

function pointDansContour(float $lng, float $lat, array $contour): bool
{
    $dedans = false;
    for ($i = 0, $j = count($contour) - 1; $i < count($contour); $j = $i++) {
        [$x1, $y1] = $contour[$i];
        [$x2, $y2] = $contour[$j];
        if (($y1 > $lat) !== ($y2 > $lat) && $lng < ($x2 - $x1) * ($lat - $y1) / ($y2 - $y1) + $x1) {
            $dedans = !$dedans;
        }
    }
    return $dedans;
}

function lieuDansGouvernorat(string $lieu, array $gouvernorat, array $localites, ?array $position = null): bool
{
    $geometrie = $gouvernorat['geometry'];
    $polygones = $geometrie['type'] === 'Polygon' ? [$geometrie['coordinates']] : $geometrie['coordinates'];
    if ($position === null && lieuNormalise($lieu) === lieuNormalise($gouvernorat['properties']['nom'])) return true;
    $points = $position === null
        ? localitesDuLieu($lieu, $localites)
        : [['lat' => $position[0], 'lng' => $position[1]]];
    foreach ($points as $ville) {
        foreach ($polygones as $anneaux) {
            $contour = $anneaux[0];
            if (!pointDansContour($ville['lng'], $ville['lat'], $contour)) continue;
            foreach (array_slice($anneaux, 1) as $trou) {
                if (pointDansContour($ville['lng'], $ville['lat'], $trou)) continue 2;
            }
            return true;
        }
    }
    return false;
}

function localiteParking(int $id): ?array
{
    foreach (localitesTunisie() as $ville) {
        if ($ville['id'] === $id) return $ville;
    }
    return null;
}

function correspondLocalite(string $lieu, array $ville): bool
{
    $recherche = cleLocalite($lieu);
    foreach ([$ville['nom'], ...$ville['alias']] as $nom) {
        if ($recherche !== '' && $recherche === cleLocalite($nom)) return true;
    }
    return false;
}

function cleLocalite(string $texte): string
{
    static $cles = [];
    return $cles[$texte] ??= preg_replace('/[^\p{L}\p{N}]+/u', '', lieuNormalise($texte));
}

// Localités portant ce nom. L'index est construit une seule fois par page : la carte l'interroge pour chaque événement et chaque gouvernorat.
function localitesDuLieu(string $lieu, array $localites): array
{
    static $index, $source;
    if ($index === null || $source !== count($localites)) {
        [$index, $source] = [[], count($localites)];
        foreach ($localites as $i => $ville) {
            foreach ([$ville['nom'], ...$ville['alias']] as $nom) $index[cleLocalite($nom)][$i] = $ville;
        }
    }
    $cle = cleLocalite($lieu);
    return $cle === '' ? [] : $index[$cle] ?? [];
}

function catalogueParking(PDO $db, array $ville): array
{
    $parkings = [];
    foreach (requete($db, 'SELECT id,nom,niveaux,ville FROM parkings_demo WHERE id < 200000000 AND ville IS NOT NULL')->fetchAll() as $parking) {
        if (correspondLocalite($parking['ville'], $ville)) $parkings[] = $parking;
    }
    $total = max(count($parkings), 1 + $ville['id'] % 10);
    $base = 200000000 + $ville['id'] * 10;
    $existants = requete($db, 'SELECT id,nom,niveaux,ville FROM parkings_demo WHERE id BETWEEN ? AND ?',
        [$base, $base + 9])->fetchAll(PDO::FETCH_UNIQUE);
    for ($i = count($parkings); $i < $total; $i++) {
        $id = $base + $i;
        if (isset($existants[$id])) {
            $parkings[] = ['id' => $id] + $existants[$id];
            continue;
        }
        $niveaux = match ($i % 5) { 1 => 3, 3 => 2, default => 1 };
        $parkings[] = [
            'id' => $id,
            'nom' => nomParkingCatalogue($ville['nom'], $i),
            'niveaux' => $niveaux, 'ville' => $ville['nom'],
        ];
    }
    return $parkings;
}

function nomParkingCatalogue(string $lieu, int $index): string
{
    $noms = ['Le Parvis', 'Les Terrasses', 'Les Oliviers', 'L’Esplanade', 'Les Arcades',
        'Le Belvédère', 'Le Jardin', 'La Galerie', 'Les Palmiers', 'La Promenade'];
    return $lieu . ' · Parking ' . $noms[$index];
}

function visuelParking(int $id, int $niveaux, string $ville): array
{
    $localite = lieuNormalise($ville);
    $reference = $niveaux === 1 ? match ($localite) {
        'tunis' => [
            'image' => 'images/parkings/tunis-carthage-reel.jpg',
            'legende' => 'Photo de référence locale · Parking de l’aéroport Tunis-Carthage (2009)',
            'credit' => 'Cimoi · CC BY-SA 3.0',
            'source' => 'https://commons.wikimedia.org/wiki/File:A%C3%A9roport_Tunis_Carthage.jpg',
            'licence' => 'https://creativecommons.org/licenses/by-sa/3.0/',
        ],
        'monastir' => [
            'image' => 'images/parkings/monastir-faculte-reel.jpg',
            'legende' => 'Photo de référence locale · Parking de la faculté de médecine dentaire de Monastir (2018)',
            'credit' => "Jihed M’hamed · CC BY-SA 4.0",
            'source' => 'https://commons.wikimedia.org/wiki/File:Parking_et_nouvel_amphi_facult%C3%A9_de_m%C3%A9decine_dentaire_de_Monastir_(FMDM).jpg',
            'licence' => 'https://creativecommons.org/licenses/by-sa/4.0/',
        ],
        default => null,
    } : null;
    if ($reference && is_file(dirname(__DIR__) . '/public/' . $reference['image'])) return $reference;

    $type = $niveaux > 1 ? 'interieur' : 'exterieur';
    $variante = $id >= 200000000
        ? (intdiv($id - 200000000, 10) + $id % 10) % 5
        : $id % 5;
    $image = 'images/parkings/' . $type . '-' . ($variante + 1) . '.jpg';
    $legende = 'Illustration du parking';
    if ($localite === 'sidi bou said') {
        $image = 'images/parkings/sidi-bou-said-' . $type . '.jpg';
        $legende = 'Illustration IA · Parking ' . ($niveaux > 1 ? 'couvert' : 'extérieur') . ' inspiré de Sidi Bou Saïd';
    }
    return ['image' => $image, 'legende' => $legende, 'credit' => '', 'source' => '', 'licence' => ''];
}

function nomAfficheParking(int $id, array $parking): string
{
    if ($id >= 200000000) {
        return nomParkingCatalogue($parking['ville'], ($id - 200000000) % 10);
    }
    return match ($id) {
        1 => 'Tunis · Parking Le Parvis',
        2 => 'Tunis · Parking Les Terrasses',
        default => str_replace([' · extérieur', ' · à étages'], '', $parking['nom']),
    };
}

function descriptionParking(int $niveaux): string
{
    return $niveaux > 1
        ? 'Intérieur · RDC + ' . ($niveaux - 1) . ' étage' . ($niveaux > 2 ? 's' : '')
        : 'Extérieur · 1 niveau au sol';
}

function enregistrerParkingPropose(PDO $db, int $id, int $localiteId, string $lieu): string
{
    if (!$localiteId && $id < 200000000) {
        $ville = requete($db, 'SELECT ville FROM parkings_demo WHERE id=?', [$id])->fetchColumn();
        if ($ville && str_contains(lieuNormalise($lieu), lieuNormalise($ville))) return $lieu;
    }
    $ville = localiteParking($localiteId);
    if ($ville && correspondLocalite($lieu, $ville)) {
        foreach (catalogueParking($db, $ville) as $parking) {
            if ((int) $parking['id'] !== $id) continue;
            if (!requete($db, 'SELECT id FROM parkings_demo WHERE id=?', [$id])->fetchColumn()) {
                requete($db, 'INSERT IGNORE INTO parkings_demo (id,nom,niveaux,ville) VALUES (?,?,?,?)',
                    [$id,$parking['nom'],$parking['niveaux'],$parking['ville']]);
            }
            return $ville['nom'];
        }
    }
    throw new DomainException('Choisissez un parking de la localité sélectionnée.');
}
