<?php
/** Règles métier pures : transitions et validation (aucune base de données). */

echo "EntretienModel\n";

T::test('code affiché sur 4 chiffres', function () {
    T::same('E-0007', EntretienModel::code(7));
    T::same('E-1042', EntretienModel::code(1042));
});

T::test('transitions autorisées depuis « en attente »', function () {
    T::true(EntretienModel::canTransition('en_attente', 'en_cours'));
    T::true(EntretienModel::canTransition('en_attente', 'annule'));
    T::true(!EntretienModel::canTransition('en_attente', 'traite'), 'on ne peut pas traiter sans démarrer');
});

T::test('transitions autorisées depuis « en cours »', function () {
    T::true(EntretienModel::canTransition('en_cours', 'traite'));
    T::true(EntretienModel::canTransition('en_cours', 'annule'));
    T::true(!EntretienModel::canTransition('en_cours', 'en_attente'));
});

T::test('« traité » et « annulé » sont des états finaux', function () {
    foreach (['traite', 'annule'] as $final) {
        T::true(EntretienModel::isFinal($final));
        T::same([], EntretienModel::nextStatuses($final));
    }
    T::true(!EntretienModel::isFinal('en_attente'));
    T::true(!EntretienModel::isFinal('en_cours'));
});

T::test('un statut inconnu ne mène nulle part', function () {
    T::true(!EntretienModel::canTransition('inconnu', 'traite'));
});

T::test('signalement valide', function () {
    [$errors, $data] = EntretienModel::validate(valid_report(['titre' => '  Barrière bloquée  ']));
    T::same([], $errors);
    T::same('Barrière bloquée', $data['titre'], 'titre nettoyé');
});

T::test('signalement : champs invalides', function () {
    [$errors] = EntretienModel::validate(['equipement_id' => 0, 'lieu' => '', 'titre' => 'ab', 'description' => 'court', 'priorite' => 'x']);
    foreach (['equipement_id', 'lieu', 'titre', 'description', 'priorite'] as $field) {
        T::true(isset($errors[$field]), "erreur attendue sur $field");
    }
});

T::test('signalement : limites de longueur', function () {
    [$errors] = EntretienModel::validate(valid_report(['titre' => str_repeat('é', 121)]));
    T::true(isset($errors['titre']));
    [$errors] = EntretienModel::validate(valid_report(['description' => str_repeat('a', 1001)]));
    T::true(isset($errors['description']));
    [$errors] = EntretienModel::validate(valid_report(['titre' => str_repeat('é', 120), 'description' => str_repeat('a', 1000)]));
    T::same([], $errors, 'les bornes exactes sont acceptées');
});

T::test('démarrer exige un technicien', function () {
    [$errors] = EntretienModel::validateTransition('en_attente', ['statut' => 'en_cours'], null);
    T::true(isset($errors['technicien_id']));
    [$errors, $data] = EntretienModel::validateTransition('en_attente', ['statut' => 'en_cours'], 2);
    T::same([], $errors);
    T::same(2, $data['technicien_id'], 'le technicien courant est utilisé par défaut');
});

T::test('clôturer exige un résultat', function () {
    [$errors] = EntretienModel::validateTransition('en_cours', ['statut' => 'traite'], 2);
    T::true(isset($errors['resultat']));
    [$errors] = EntretienModel::validateTransition('en_cours', ['statut' => 'traite', 'resultat' => 'repare'], 2);
    T::same([], $errors);
});

T::test('le résultat est ignoré hors clôture', function () {
    [, $data] = EntretienModel::validateTransition('en_cours', ['statut' => 'annule', 'resultat' => 'repare'], 2);
    T::same('', $data['resultat']);
});

T::test('transition interdite refusée', function () {
    [$errors] = EntretienModel::validateTransition('traite', ['statut' => 'en_cours'], 2);
    T::true(isset($errors['statut']));
});

T::test('commentaire trop long refusé', function () {
    [$errors] = EntretienModel::validateTransition('en_cours', ['statut' => 'annule', 'commentaire' => str_repeat('x', 1001)], 2);
    T::true(isset($errors['commentaire']));
});

T::test('le lieu est obligatoire et limité à 100 caractères', function () {
    [$errors] = EntretienModel::validate(valid_report(['lieu' => '  ']));
    T::true(isset($errors['lieu']));
    [$errors] = EntretienModel::validate(valid_report(['lieu' => str_repeat('a', 101)]));
    T::true(isset($errors['lieu']));
    [$errors, $data] = EntretienModel::validate(valid_report(['lieu' => ' Jardin ']));
    T::same([], $errors);
    T::same('Jardin', $data['lieu'], 'lieu nettoyé');
});

T::test('travail effectué : description de 5 à 1000 caractères', function () {
    [$errors, $data] = EntretienModel::validateWork(['description' => '  Moteur remplacé  ']);
    T::same([], $errors);
    T::same('Moteur remplacé', $data['description'], 'description nettoyée');
    [$errors] = EntretienModel::validateWork(['description' => 'ok']);
    T::true(isset($errors['description']), 'trop court');
    [$errors] = EntretienModel::validateWork(['description' => str_repeat('a', 1001)]);
    T::true(isset($errors['description']), 'trop long');
    [$errors] = EntretienModel::validateWork([]);
    T::true(isset($errors['description']), 'absent');
});
