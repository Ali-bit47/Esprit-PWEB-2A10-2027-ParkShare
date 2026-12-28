<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/services/Moderation.php';
require_once dirname(__DIR__).'/services/Assistant.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/site.php';
require_once dirname(__DIR__) . '/models/EvenementModel.php';
require_once dirname(__DIR__) . '/models/ReservationModel.php';
require_once dirname(__DIR__) . '/models/ParkingModel.php';
require_once dirname(__DIR__) . '/models/EvenementRepository.php';
require_once dirname(__DIR__) . '/services/DescriptionEvenement.php';
require_once dirname(__DIR__) . '/services/RechercheEvenements.php';
require_once dirname(__DIR__) . '/controllers/GestionEvenements.php';
require_once dirname(__DIR__) . '/services/ReservationChatbot.php';
require_once dirname(__DIR__) . '/models/BilletRepository.php';
require_once dirname(__DIR__) . '/models/ReservationRepository.php';
require_once dirname(__DIR__) . '/controllers/ReservationsAdmin.php';
require_once dirname(__DIR__) . '/models/ParkingRepository.php';
require_once dirname(__DIR__) . '/services/Chatbot.php';
require_once dirname(__DIR__) . '/services/Recommandations.php';
require_once dirname(__DIR__) . '/services/Courriers.php';
require_once dirname(__DIR__) . '/services/MessagesCourriel.php';

modererRequete();
