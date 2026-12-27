<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/controllers/Moderation.php';
require_once dirname(__DIR__).'/controllers/Assistant.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/site.php';
require_once dirname(__DIR__) . '/models/EvenementModel.php';
require_once dirname(__DIR__) . '/models/ReservationModel.php';
require_once dirname(__DIR__) . '/models/ParkingModel.php';
require_once dirname(__DIR__) . '/controllers/EvenementCrud.php';
require_once dirname(__DIR__) . '/controllers/DescriptionEvenement.php';
require_once dirname(__DIR__) . '/controllers/RechercheEvenements.php';
require_once dirname(__DIR__) . '/controllers/GestionEvenements.php';
require_once dirname(__DIR__) . '/controllers/ReservationChatbot.php';
require_once dirname(__DIR__) . '/controllers/BilletsPlaces.php';
require_once dirname(__DIR__) . '/controllers/ReservationController.php';
require_once dirname(__DIR__) . '/controllers/ParkingCrud.php';
require_once dirname(__DIR__) . '/controllers/Chatbot.php';
require_once dirname(__DIR__) . '/controllers/Recommandations.php';
require_once dirname(__DIR__) . '/controllers/Courriers.php';
require_once dirname(__DIR__) . '/controllers/MessagesCourriel.php';

modererRequete();
