<?php

declare(strict_types=1);

use App\Service\TrackingService;

$container = require __DIR__ . '/../src/bootstrap.php';
/** @var TrackingService $trackingService */
$trackingService = $container['tracking_service'];

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');

if ($method !== 'GET') {
    http_response_code(405);
    header('Content-Type: application/json');
    echo json_encode(['message' => 'method not allowed']);
    exit;
}

if ($path === 'health') {
    http_response_code(200);
    header('Content-Type: application/json');
    echo json_encode(['status' => 'ok']);
    exit;
}

if ($path === '') {
    http_response_code(404);
    header('Content-Type: application/json');
    echo json_encode(['message' => 'accountId path segment is required']);
    exit;
}

$accountId = $path;
$data = $_GET['data'] ?? null;

$result = $trackingService->track($accountId, is_string($data) ? $data : null);
http_response_code($result->statusCode);
header('Content-Type: application/json');
echo json_encode([
    'accepted' => $result->accepted,
    'message' => $result->message,
]);
