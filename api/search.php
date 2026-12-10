<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

$user = current_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Please sign in to search.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    exit;
}

$query   = (string) ($_GET['q'] ?? '');
$saved   = saved_title_ids((int) $user['id']);
$payload = search_payload($query, $saved);

echo json_encode([
    'ok'         => true,
    'q'          => $payload['q'],
    'count'      => $payload['count'],
    'html'       => $payload['html'],
    'countHtml'  => $payload['countHtml'],
    'emptyTitle' => $payload['emptyTitle'],
    'emptyText'  => $payload['emptyText'],
]);
