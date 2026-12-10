<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_guest();

$errors = [];
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid($_POST['csrf_token'] ?? null)) {
        $errors['form'] = 'Your session expired. Please try again.';
    }

    $email    = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '') {
        $errors['email'] = 'Please enter your email.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address.';
    }

    if ($password === '') {
        $errors['password'] = 'Please enter your password.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT id, name, email, password_hash FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $account = $stmt->fetch();

        if ($account && password_verify($password, (string) $account['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $account['id'];

            $firstName = preg_split('/\s+/', trim((string) $account['name']))[0] ?? 'there';
            set_flash('success', 'Welcome back, ' . $firstName . '.');
            redirect('home.php');
        }

        $errors['form'] = 'Email or password is incorrect.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title>Sign in &middot; Watch List 2.0</title>
  <?= theme_boot_script() ?>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">
  <?= theme_toggle('theme-toggle-float') ?>
  <div class="auth-wrap">
    <a class="brand auth-brand" href="index.php" aria-label="Watch List">
      <span class="brand-mark">W</span>
      <span class="brand-text">WATCH LIST</span>
    </a>

    <div class="auth-card">
      <h1>Welcome back.</h1>
      <p class="auth-sub">Sign in to pick up right where you left off.</p>

      <?php $flash = get_flash(); ?>
      <?php if ($flash): ?>
        <div class="flash flash-<?= e((string) $flash['type']) ?>" role="status"><?= e((string) $flash['message']) ?></div>
      <?php endif; ?>

      <?php if (!empty($errors['form'])): ?>
        <div class="form-error"><?= e($errors['form']) ?></div>
      <?php endif; ?>

      <form method="post" action="login.php" novalidate>
        <?= csrf_field() ?>

        <div class="field">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required autofocus>
          <?php if (!empty($errors['email'])): ?>
            <p class="field-error"><?= e($errors['email']) ?></p>
          <?php endif; ?>
        </div>

        <div class="field">
          <label for="password">Password</label>
          <div class="password-wrap">
            <input type="password" id="password" name="password" autocomplete="current-password" required>
            <button type="button" class="pw-toggle" data-password-toggle aria-label="Show password" aria-pressed="false" title="Show password">
              <svg class="icon-eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
              <svg class="icon-eye-off" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18"/><path d="M10.6 10.6a3 3 0 0 0 4.2 4.2"/><path d="M9.9 4.2A10.6 10.6 0 0 1 12 4c6.5 0 10 7 10 7a17.6 17.6 0 0 1-3.2 4.1"/><path d="M6.6 6.6A17.7 17.7 0 0 0 2 11s3.5 7 10 7a10.5 10.5 0 0 0 4.1-.8"/></svg>
            </button>
          </div>
          <?php if (!empty($errors['password'])): ?>
            <p class="field-error"><?= e($errors['password']) ?></p>
          <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Sign in</button>
      </form>

      <p class="auth-foot">New here? <a href="register.php">Create account</a></p>
    </div>
  </div>
  <script src="assets/js/app.js"></script>
</body>
</html>
