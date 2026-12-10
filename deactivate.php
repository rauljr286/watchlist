<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
$user = require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('me.php');
}

if (!csrf_valid($_POST['csrf_token'] ?? null)) {
    set_flash('error', 'Your session expired. Please try again.');
    redirect('me.php');
}

$confirm = (string) ($_POST['confirm'] ?? '');
if ($confirm !== 'DEACTIVATE') {
    set_flash('error', 'Type DEACTIVATE exactly to confirm.');
    redirect('me.php');
}

$stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
$stmt->execute([(int) $user['id']]);

$_SESSION = [];
session_regenerate_id(true);

set_flash('success', 'Your account and saved titles have been deleted.');
redirect('login.php');
