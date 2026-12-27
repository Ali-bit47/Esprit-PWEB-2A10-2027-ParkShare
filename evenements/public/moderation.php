<?php
declare(strict_types=1);
require __DIR__ . '/../controllers/Moderation.php';
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex');
// The address changes with the word list, so the browser can keep it.
header('Cache-Control: public, max-age=604800');
echo json_encode(['motifs' => motifsInsultes()], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
