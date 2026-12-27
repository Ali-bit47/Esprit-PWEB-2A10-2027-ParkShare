<?php
/** Règles métier pures du stock : niveaux, validation, montants. */

echo "PieceModel\n";

T::test('niveau de stock : rupture, stock bas, en stock', function () {
    T::same('rupture', PieceModel::level(0, 5));
    T::same('alerte', PieceModel::level(1, 5));
    T::same('alerte', PieceModel::level(5, 5), 'le seuil est inclus');
    T::same('ok', PieceModel::level(6, 5));
    T::same('rupture', PieceModel::level(0, 0), 'rupture prioritaire sur seuil 0');
});

T::test('pièce valide : données nettoyées', function () {
    [$errors, $data] = PieceModel::validate(valid_piece(['reference' => ' mot-bar-01 ', 'nom' => ' Moteur ']), true);
    T::same([], $errors);
    T::same('MOT-BAR-01', $data['reference'], 'référence en majuscules');
    T::same('Moteur', $data['nom']);
    T::same('185.500', $data['prix_unitaire'], 'virgule décimale acceptée');
    T::same(3, $data['quantite']);
    T::same(2, $data['seuil_alerte']);
});

T::test('pièce : champs invalides', function () {
    [$errors] = PieceModel::validate(['reference' => '!', 'nom' => '', 'quantite' => '-1', 'seuil_alerte' => 'abc', 'prix_unitaire' => 'gratuit'], true);
    foreach (['reference', 'nom', 'quantite', 'seuil_alerte', 'prix_unitaire'] as $field) {
        T::true(isset($errors[$field]), "erreur attendue sur $field");
    }
});

T::test('pièce : la quantité n’est demandée qu’à la création', function () {
    [$errors] = PieceModel::validate(valid_piece(['quantite' => 'x']), false);
    T::same([], $errors, 'ignorée en modification');
    [$errors] = PieceModel::validate(valid_piece(['quantite' => 'x']), true);
    T::true(isset($errors['quantite']));
});

T::test('pièce : prix négatif ou énorme refusé, zéro accepté', function () {
    [$errors] = PieceModel::validate(valid_piece(['prix_unitaire' => '-5']), true);
    T::true(isset($errors['prix_unitaire']));
    [$errors] = PieceModel::validate(valid_piece(['prix_unitaire' => '2000000']), true);
    T::true(isset($errors['prix_unitaire']));
    [$errors] = PieceModel::validate(valid_piece(['prix_unitaire' => '0']), true);
    T::same([], $errors);
});

T::test('pièce : limites de longueur', function () {
    [$errors] = PieceModel::validate(valid_piece(['description' => str_repeat('a', 501)]), true);
    T::true(isset($errors['description']));
    [$errors] = PieceModel::validate(valid_piece(['emplacement' => str_repeat('a', 101)]), true);
    T::true(isset($errors['emplacement']));
});

T::test('mouvement valide et invalide', function () {
    [$errors, $data] = PieceModel::validateMovement(['type' => 'sortie', 'quantite' => '4', 'commentaire' => ' test ']);
    T::same([], $errors);
    T::same(4, $data['quantite']);
    T::same('test', $data['commentaire']);
    foreach ([['type' => 'autre', 'quantite' => '1'], ['type' => 'entree', 'quantite' => '0'], ['type' => 'entree', 'quantite' => '1.5'], ['type' => 'entree', 'quantite' => '']] as $bad) {
        [$errors] = PieceModel::validateMovement($bad);
        T::true($errors !== [], 'refusé : ' . json_encode($bad));
    }
});

T::test('montant en dinars sur 3 décimales', function () {
    T::same("1\u{202F}250,500 DT", PieceModel::money(1250.5));
    T::same('0,000 DT', PieceModel::money(0));
});

T::test('sélection du technicien : lignes vides ou à 0 ignorées', function () {
    [$errors, $lines] = PieceModel::validateSelection(['qty' => [3 => '2', 5 => '', 7 => '0', 9 => ' 1 ']]);
    T::same([], $errors);
    T::same([3 => 2, 9 => 1], $lines);
});

T::test('sélection du technicien : rien de choisi ou valeur invalide refusé', function () {
    foreach ([[], ['qty' => []], ['qty' => [3 => '', 4 => '0']], ['qty' => [3 => '-1']], ['qty' => [3 => '1.5']], ['qty' => [3 => 'abc']], ['qty' => 'x'], ['qty' => [3 => ['1']]]] as $bad) {
        [$errors] = PieceModel::validateSelection($bad);
        T::true(isset($errors['selection']), 'refusé : ' . json_encode($bad));
    }
});
