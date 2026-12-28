<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/site.php';

ouvrirSession();
chargerSite();

require __DIR__ . '/../controllers/EvenementController.php';
