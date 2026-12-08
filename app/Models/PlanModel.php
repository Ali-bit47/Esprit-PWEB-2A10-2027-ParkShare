<?php

class PlanModel
{
    public const GRID_MAX = 20;
    public const MAX_PLACES = 200;
    private const SPOT_CODES = ['s' => 'standard', 'p' => 'pmr', 'e' => 'electrique', 'm' => 'moto', 'x' => 'standard'];
    private const TYPE_CODES = ['standard' => 's', 'pmr' => 'p', 'electrique' => 'e', 'moto' => 'm'];
    private const ELEMENT_CODES = ['entree' => 'E', 'sortie' => 'S', 'allee' => 'a'];

    private static function db(): PDO
    {
        return Database::getConnexion();
    }

    public static function emptyTarifs(): array
    {
        return ['standard' => '', 'pmr' => '', 'electrique' => '', 'moto' => ''];
    }

    public static function spots(int $parkingId): array
    {
        $st = self::db()->prepare('SELECT * FROM places_parking WHERE parking_id = :p');
        $st->execute(['p' => $parkingId]);
        return array_map([PlaceSpot::class, 'fromRow'], $st->fetchAll());
    }

    public static function numbers(array $grid, array $labels, array $names): array
    {
        $out = [];
        $counters = [];
        foreach ($grid as $r => $line) {
            for ($c = 0; $c < strlen($line); $c++) {
                if (!isset(self::SPOT_CODES[$line[$c]])) {
                    continue;
                }
                $custom = (string) ($names[$r][$c] ?? '');
                if ($custom !== '') {
                    $out[($r + 1) . '-' . ($c + 1)] = $custom;
                    continue;
                }
                $prefix = (string) ($labels[$r] ?? '');
                $counters[$prefix] = ($counters[$prefix] ?? 0) + 1;
                $out[($r + 1) . '-' . ($c + 1)] = $prefix . $counters[$prefix];
            }
        }
        return $out;
    }

    public static function load(PlaceModel $parking): array
    {
        if (!$parking->hasPlan()) {
            return [
                'rows' => 4, 'cols' => 8,
                'grid' => ['EaaaaaaS', 'ssssssss', 'aaaaaaaa', 'ssssssss'],
                'labels' => ['', 'A', '', 'B'],
                'tarifs' => self::emptyTarifs(),
            ];
        }
        $rows = $parking->getLignes();
        $cols = $parking->getColonnes();
        $grid = array_fill(0, $rows, str_repeat('.', $cols));
        $put = static function (array &$grid, int $l, int $c, string $ch): void {
            if ($l >= 1 && $c >= 1 && isset($grid[$l - 1]) && $c <= strlen($grid[$l - 1])) {
                $grid[$l - 1][$c - 1] = $ch;
            }
        };
        $st = self::db()->prepare('SELECT ligne, colonne, kind FROM plan_elements WHERE parking_id = :p');
        $st->execute(['p' => $parking->getId()]);
        foreach ($st->fetchAll() as $e) {
            $put($grid, (int) $e['ligne'], (int) $e['colonne'], self::ELEMENT_CODES[$e['kind']] ?? '.');
        }

        $tarifs = self::emptyTarifs();
        $spots = self::spots($parking->getId());
        foreach ($spots as $s) {
            $put($grid, $s->getLigne(), $s->getColonne(), $s->getStatut() === 'inactif' ? 'x' : self::TYPE_CODES[$s->getType()]);
            if ($s->getPrixHeure() !== null && $tarifs[$s->getType()] === '') {
                $tarifs[$s->getType()] = rtrim(rtrim(number_format($s->getPrixHeure(), 2, '.', ''), '0'), '.');
            }
        }

        $labels = array_slice(array_pad($parking->getRowLabels(), $rows, ''), 0, $rows);
        $byCell = [];
        foreach ($spots as $s) {
            $byCell[$s->getLigne() . '-' . $s->getColonne()] = $s->getNumero();
        }
        $names = array_fill(0, $rows, array_fill(0, $cols, ''));
        $counters = [];
        foreach ($grid as $r => $line) {
            for ($c = 0; $c < strlen($line); $c++) {
                $key = ($r + 1) . '-' . ($c + 1);
                if (!isset(self::SPOT_CODES[$line[$c]]) || !isset($byCell[$key])) {
                    continue;
                }
                $prefix = (string) ($labels[$r] ?? '');
                $next = $prefix . (($counters[$prefix] ?? 0) + 1);
                if ($byCell[$key] === $next) {
                    $counters[$prefix] = ($counters[$prefix] ?? 0) + 1;
                } else {
                    $names[$r][$c] = $byCell[$key];
                }
            }
        }
        return ['rows' => $rows, 'cols' => $cols, 'grid' => $grid, 'labels' => $labels, 'names' => $names, 'tarifs' => $tarifs];
    }

    public static function parse(string $raw): array
    {
        $fail = static fn (string $m): array => [['plan' => $m], null];
        if ($raw === '' || strlen($raw) > 40000) {
            return $fail('Le plan est manquant ou trop volumineux.');
        }
        $d = json_decode($raw, true);
        if (!is_array($d)) {
            return $fail('Le plan reçu est illisible. Rechargez la page.');
        }
        $rows = (int) ($d['rows'] ?? 0);
        $cols = (int) ($d['cols'] ?? 0);
        if ($rows < 1 || $rows > self::GRID_MAX || $cols < 1 || $cols > self::GRID_MAX) {
            return $fail('La taille du plan doit être comprise entre 1 et ' . self::GRID_MAX . ' lignes et colonnes.');
        }
        $grid = $d['grid'] ?? null;
        if (!is_array($grid) || count($grid) !== $rows) {
            return $fail('Le plan est incomplet.');
        }
        $grid = array_values($grid);
        $places = $entrees = $sorties = 0;
        foreach ($grid as $line) {
            if (!is_string($line) || strlen($line) !== $cols || !preg_match('/^[.aESspemx]+$/', $line)) {
                return $fail('Le plan contient une case invalide.');
            }
            $places += strlen($line) - strlen(str_replace(['s', 'p', 'e', 'm', 'x'], '', $line));
            $entrees += substr_count($line, 'E');
            $sorties += substr_count($line, 'S');
        }
        if ($places < 1) {
            return $fail('Ajoutez au moins une place sur le plan.');
        }
        if ($places > self::MAX_PLACES) {
            return $fail('Un parking ne peut pas dépasser ' . self::MAX_PLACES . ' places.');
        }
        if ($entrees < 1 || $sorties < 1) {
            return $fail('Placez au moins une entrée et une sortie sur le plan.');
        }

        $labels = $d['labels'] ?? [];
        if (!is_array($labels) || count($labels) !== $rows) {
            return $fail('Les préfixes de rangées sont incomplets.');
        }
        $labels = array_values($labels);
        foreach ($labels as $i => $label) {
            if (!is_string($label) || !preg_match('/^[A-Za-z0-9\-]{0,5}$/', trim($label))) {
                return $fail('Préfixe de la rangée ' . ($i + 1) . ' invalide : 5 caractères maximum (lettres, chiffres, tiret).');
            }
            $labels[$i] = strtoupper(trim($label));
        }

        $names = [];
        $rawNames = is_array($d['names'] ?? null) ? array_values($d['names']) : [];
        for ($r = 0; $r < $rows; $r++) {
            $rowNames = is_array($rawNames[$r] ?? null) ? array_values($rawNames[$r]) : [];
            for ($c = 0; $c < $cols; $c++) {
                $n = $rowNames[$c] ?? '';
                $n = is_string($n) ? strtoupper(trim($n)) : '';
                if (!preg_match('/^[A-Z0-9\-]{0,8}$/', $n)) {
                    return $fail('Nom de place invalide : 8 caractères maximum (lettres, chiffres, tiret).');
                }
                $names[$r][$c] = $n;
            }
        }
        $seen = [];
        foreach (self::numbers($grid, $labels, $names) as $num) {
            if (isset($seen[$num])) {
                return $fail('Deux places portent le même nom (« ' . $num . ' ») : donnez-leur des noms différents.');
            }
            $seen[$num] = true;
        }

        $tarifs = [];
        foreach (array_keys(PlaceSpot::TYPES) as $type) {
            $t = str_replace(',', '.', trim((string) (is_scalar($d['tarifs'][$type] ?? null) ? $d['tarifs'][$type] : '')));
            if ($t !== '' && (!is_numeric($t) || (float) $t < 0.1 || (float) $t > 100)) {
                return $fail('Tarif « ' . PlaceSpot::TYPES[$type] . ' » invalide : un nombre entre 0,1 et 100 DT, ou vide pour le tarif du parking.');
            }
            $tarifs[$type] = $t === '' ? '' : number_format((float) $t, 2, '.', '');
        }
        return [[], ['rows' => $rows, 'cols' => $cols, 'grid' => $grid, 'labels' => $labels, 'names' => $names, 'tarifs' => $tarifs]];
    }

    public static function save(PlaceModel $parking, array $plan): int
    {
        $db = self::db();
        $pid = $parking->getId();
        $lock = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';

        $wanted = [];
        $elements = [];
        $numbers = self::numbers($plan['grid'], $plan['labels'], $plan['names']);
        foreach ($plan['grid'] as $r => $line) {
            for ($c = 0; $c < strlen($line); $c++) {
                $ch = $line[$c];
                if ($ch === 'E' || $ch === 'S' || $ch === 'a') {
                    $elements[] = [$r + 1, $c + 1, ['E' => 'entree', 'S' => 'sortie', 'a' => 'allee'][$ch]];
                } elseif (isset(self::SPOT_CODES[$ch])) {
                    $type = self::SPOT_CODES[$ch];
                    $wanted[($r + 1) . '-' . ($c + 1)] = [
                        'ligne' => $r + 1, 'colonne' => $c + 1, 'numero' => $numbers[($r + 1) . '-' . ($c + 1)], 'type' => $type,
                        'statut' => $ch === 'x' ? 'inactif' : 'actif', 'prix' => $plan['tarifs'][$type] !== '' ? $plan['tarifs'][$type] : null,
                    ];
                }
            }
        }

        $db->beginTransaction();
        try {
            $st = $db->prepare('SELECT id FROM parkings WHERE id = :id' . $lock);
            $st->execute(['id' => $pid]);
            $st = $db->prepare('SELECT * FROM places_parking WHERE parking_id = :p');
            $st->execute(['p' => $pid]);
            $existing = [];
            foreach ($st->fetchAll() as $row) {
                $existing[$row['ligne'] . '-' . $row['colonne']] = $row;
            }

            $now = ReservationModel::now()->format('Y-m-d H:i:s');
            $check = $db->prepare("SELECT COUNT(*) FROM reservations_parking WHERE place_id = :id AND statut = 'confirmee' AND fin > :now");
            $del = $db->prepare('DELETE FROM places_parking WHERE id = :id');
            foreach ($existing as $key => $row) {
                if (!isset($wanted[$key])) {
                    $check->execute(['id' => $row['id'], 'now' => $now]);
                    if ((int) $check->fetchColumn() > 0) {
                        throw new RuntimeException('La place ' . $row['numero'] . ' a une réservation à venir : annulez-la d’abord, ou gardez cette case sur le plan.');
                    }
                    $del->execute(['id' => $row['id']]);
                    unset($existing[$key]);
                }
            }

            $tmp = $db->prepare('UPDATE places_parking SET numero = :n WHERE id = :id');
            foreach ($existing as $row) {
                $tmp->execute(['n' => '~' . $row['id'], 'id' => $row['id']]);
            }

            $upd = $db->prepare('UPDATE places_parking SET numero = :numero, type = :type, statut = :statut, prix_heure = :prix WHERE id = :id');
            $ins = $db->prepare(
                'INSERT INTO places_parking (parking_id, numero, type, statut, prix_heure, ligne, colonne)
                 VALUES (:p, :numero, :type, :statut, :prix, :ligne, :colonne)'
            );
            foreach ($wanted as $key => $w) {
                if (isset($existing[$key])) {
                    $upd->execute(['numero' => $w['numero'], 'type' => $w['type'], 'statut' => $w['statut'], 'prix' => $w['prix'], 'id' => $existing[$key]['id']]);
                } else {
                    $ins->execute(['p' => $pid] + $w);
                }
            }

            $db->prepare('DELETE FROM plan_elements WHERE parking_id = :p')->execute(['p' => $pid]);
            $insEl = $db->prepare('INSERT INTO plan_elements (parking_id, ligne, colonne, kind) VALUES (:p, :l, :c, :k)');
            foreach ($elements as [$l, $c, $k]) {
                $insEl->execute(['p' => $pid, 'l' => $l, 'c' => $c, 'k' => $k]);
            }
            $db->prepare('UPDATE parkings SET grille_lignes = :r, grille_colonnes = :c, row_labels = :lab WHERE id = :id')
                ->execute(['r' => $plan['rows'], 'c' => $plan['cols'], 'lab' => json_encode($plan['labels'], JSON_UNESCAPED_UNICODE), 'id' => $pid]);

            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
        return count($wanted);
    }

    public static function cells(PlaceModel $parking, ?string $debut, ?string $fin): array
    {
        $db = self::db();
        $rows = $parking->getLignes();
        $cols = $parking->getColonnes();
        $cells = [];
        for ($r = 1; $r <= $rows; $r++) {
            for ($c = 1; $c <= $cols; $c++) {
                $cells[$r][$c] = ['kind' => 'vide'];
            }
        }
        $st = $db->prepare('SELECT ligne, colonne, kind FROM plan_elements WHERE parking_id = :p');
        $st->execute(['p' => $parking->getId()]);
        foreach ($st->fetchAll() as $e) {
            if (isset($cells[(int) $e['ligne']][(int) $e['colonne']])) {
                $cells[(int) $e['ligne']][(int) $e['colonne']] = ['kind' => $e['kind']];
            }
        }

        $busy = [];
        if ($debut !== null && $fin !== null) {
            $st = $db->prepare(
                "SELECT DISTINCT r.place_id FROM reservations_parking r
                 JOIN places_parking pl ON pl.id = r.place_id
                 WHERE pl.parking_id = :p AND r.statut = 'confirmee' AND r.debut < :fin AND r.fin > :debut"
            );
            $st->execute(['p' => $parking->getId(), 'fin' => $fin, 'debut' => $debut]);
            $busy = array_flip(array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN)));
        }

        $total = 0;
        $free = 0;
        foreach (self::spots($parking->getId()) as $s) {
            if (!isset($cells[$s->getLigne()][$s->getColonne()])) {
                continue;
            }
            $isFree = $s->getStatut() === 'actif' && !isset($busy[$s->getId()]);
            $total++;
            $free += $isFree ? 1 : 0;
            $cells[$s->getLigne()][$s->getColonne()] = [
                'kind' => 'place', 'id' => $s->getId(), 'numero' => $s->getNumero(), 'type' => $s->getType(),
                'hors_service' => $s->getStatut() !== 'actif', 'free' => $isFree,
                'prix' => $s->getPrixHeure() ?? $parking->getPrixHeure(), 'prix_fmt' => PlaceModel::money($s->getPrixHeure() ?? $parking->getPrixHeure()), 'type_label' => PlaceSpot::TYPES[$s->getType()] ?? $s->getType(),
            ];
        }
        return ['rows' => $rows, 'cols' => $cols, 'cells' => $cells, 'total' => $total, 'free' => $free];
    }
}
