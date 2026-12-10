<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';

$isPublicRequest = strpos(strtolower((string) ($_SERVER['HTTP_HOST'] ?? '')), 'ngrok') !== false
    || !empty($_SERVER['HTTP_X_FORWARDED_FOR'])
    || !empty($_SERVER['HTTP_X_FORWARDED_PROTO'])
    || !empty($_SERVER['HTTP_X_FORWARDED_HOST']);

if ($isPublicRequest && PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not found');
}

$demoName     = 'Alex Johnson';
$demoEmail    = 'alex.johnson@email.com';
$demoPassword = 'watchlist123';

$message = '';
$error   = '';

try {
    $hash = password_hash($demoPassword, PASSWORD_DEFAULT);

    $existingStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $existingStmt->execute([$demoEmail]);
    $userId = (int) ($existingStmt->fetchColumn() ?: 0);

    if ($userId > 0) {
        $update = $pdo->prepare('UPDATE users SET name = ?, password_hash = ? WHERE id = ?');
        $update->execute([$demoName, $hash, $userId]);
    } else {
        $insertUser = $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
        $insertUser->execute([$demoName, $demoEmail, $hash]);
        $userId = (int) $pdo->lastInsertId();
    }

    $demoTitles = [
        ['Dune: Part Two', 'pending'],
        ['Interstellar', 'watched'],
        ['Stranger Things', 'pending'],
        ['Oppenheimer', 'watched'],
    ];

    $insert = $pdo->prepare(
        'INSERT IGNORE INTO watchlist (user_id, title_id, status)
         SELECT ?, id, ? FROM titles WHERE name = ? LIMIT 1'
    );
    foreach ($demoTitles as [$titleName, $status]) {
        $insert->execute([$userId, $status, $titleName]);
    }

    $message = 'Demo account is ready. Sign in with your local credentials.';
} catch (Throwable $e) {
    $error = 'Seeding failed. Make sure database.sql has been imported.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Seed &middot; Watch List 2.0</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">
  <div class="auth-wrap">
    <a class="brand auth-brand" href="index.php">
      <span class="brand-mark">W</span>
      <span class="brand-text">WATCH LIST</span>
    </a>
    <div class="auth-card">
      <h1>Set up your demo</h1>
      <p class="auth-sub">Creates the demo account. Safe to run more than once.</p>
      <?php if ($error !== ''): ?>
        <div class="flash flash-error" role="status"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
      <?php else: ?>
        <div class="flash flash-success" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
        <a class="btn btn-primary btn-block" href="login.php">Go to sign in</a>
      <?php endif; ?>
      <p class="auth-foot"><a href="index.php">Back to Watch List</a></p>
    </div>
  </div>
</body>
</html>
