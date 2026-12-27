<?php
/**
 * tests/run.php — lance tous les tests : php tests/run.php
 * Code de sortie 0 si tout passe, 1 sinon (utilisable en intégration continue).
 */
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

foreach (glob(__DIR__ . '/*Test.php') as $file) {
    require $file;
}

$failed = count(T::$failures);
echo "\n" . T::$passed . ' réussi(s), ' . $failed . " échec(s)\n";
foreach (T::$failures as $f) {
    echo " - $f\n";
}
exit($failed === 0 ? 0 : 1);
