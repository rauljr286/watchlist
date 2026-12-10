<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

function respond(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

$user = current_user();
if (!$user) {
    respond(['ok' => false, 'error' => 'Please sign in to update your list.'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

if (!csrf_valid($_POST['csrf_token'] ?? null)) {
    respond(['ok' => false, 'error' => 'Your session expired. Refresh and try again.'], 403);
}

$action  = (string) ($_POST['action'] ?? '');
$titleId = filter_var($_POST['title_id'] ?? null, FILTER_VALIDATE_INT);

if (!$titleId) {
    respond(['ok' => false, 'error' => 'That title could not be found.'], 400);
}

$exists = $pdo->prepare('SELECT id FROM titles WHERE id = ? LIMIT 1');
$exists->execute([(int) $titleId]);
if (!$exists->fetchColumn()) {
    respond(['ok' => false, 'error' => 'That title could not be found.'], 404);
}

$userId = (int) $user['id'];

if ($action === 'toggle') {
    $check = $pdo->prepare('SELECT id FROM watchlist WHERE user_id = ? AND title_id = ? LIMIT 1');
    $check->execute([$userId, (int) $titleId]);
    $rowId = $check->fetchColumn();

    if ($rowId) {
        $delete = $pdo->prepare('DELETE FROM watchlist WHERE id = ? AND user_id = ?');
        $delete->execute([(int) $rowId, $userId]);
        $saved = false;
    } else {
        $insert = $pdo->prepare("INSERT INTO watchlist (user_id, title_id, status) VALUES (?, ?, 'pending')");
        $insert->execute([$userId, (int) $titleId]);
        $saved = true;
    }

    respond([
        'ok'     => true,
        'saved'  => $saved,
        'counts' => watchlist_stats($userId),
    ]);
}

if ($action === 'remind') {
    $check = $pdo->prepare('SELECT id, status FROM watchlist WHERE user_id = ? AND title_id = ? LIMIT 1');
    $check->execute([$userId, (int) $titleId]);
    $row = $check->fetch();

    if ($row && $row['status'] === 'reminded') {
        $delete = $pdo->prepare('DELETE FROM watchlist WHERE id = ? AND user_id = ?');
        $delete->execute([(int) $row['id'], $userId]);
        $reminded = false;
    } elseif ($row) {
        $update = $pdo->prepare("UPDATE watchlist SET status = 'reminded' WHERE id = ? AND user_id = ?");
        $update->execute([(int) $row['id'], $userId]);
        $reminded = true;
    } else {
        $insert = $pdo->prepare("INSERT INTO watchlist (user_id, title_id, status) VALUES (?, ?, 'reminded')");
        $insert->execute([$userId, (int) $titleId]);
        $reminded = true;
    }

    respond([
        'ok'       => true,
        'reminded' => $reminded,
        'counts'   => watchlist_stats($userId),
    ]);
}

if ($action === 'status') {
    $status = (string) ($_POST['status'] ?? '');
    if (!in_array($status, ['pending', 'watched'], true)) {
        respond(['ok' => false, 'error' => 'That status is not valid.'], 400);
    }

    $update = $pdo->prepare('UPDATE watchlist SET status = ? WHERE user_id = ? AND title_id = ?');
    $update->execute([$status, $userId, (int) $titleId]);

    respond([
        'ok'     => true,
        'status' => $status,
        'counts' => watchlist_stats($userId),
    ]);
}

if ($action === 'delete') {
    $delete = $pdo->prepare('DELETE FROM watchlist WHERE user_id = ? AND title_id = ?');
    $delete->execute([$userId, (int) $titleId]);

    respond([
        'ok'     => true,
        'saved'  => false,
        'counts' => watchlist_stats($userId),
    ]);
}

respond(['ok' => false, 'error' => 'Unknown action.'], 400);
