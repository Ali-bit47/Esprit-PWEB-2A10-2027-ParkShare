
<?php

require_once __DIR__ . '/../config/site.php';

ouvrirSession();
chargerSite();

require __DIR__ . '/../controllers/EvenementController.php';
