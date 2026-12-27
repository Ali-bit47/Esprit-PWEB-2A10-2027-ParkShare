<link rel="icon" type="image/png" href="../../app/Views/assets/img/favicon.png">
<link rel="stylesheet" href="site.php?espace=<?= empty($admin) ? 'front' : 'back' ?>&amp;v=<?= max(array_map('filemtime', [dirname(__DIR__) . '/public/site.php', ...glob(dirname(__DIR__, 2) . '/app/Views/assets/css/*.css')])) ?>">
<link rel="stylesheet" href="<?= fichierModule('style.css') ?>">
<link rel="stylesheet" href="<?= fichierModule('assistant.css') ?>">
