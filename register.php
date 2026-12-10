<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_guest();

$errors = [];
$name   = '';
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid($_POST['csrf_token'] ?? null)) {
        $errors['form'] = 'Your session expired. Please try again.';
    }

    $name     = trim((string) ($_POST['name'] ?? ''));
    $email    = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($name === '') {
        $errors['name'] = 'Please enter your name.';
    } elseif (strlen($name) < 2 || strlen($name) > 100) {
        $errors['name'] = 'Your name should be 2 to 100 characters.';
    }

    if ($email === '') {
        $errors['email'] = 'Please enter your email.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address.';
    } elseif (strlen($email) > 190) {
        $errors['email'] = 'That email is too long.';
    }

    if ($password === '') {
        $errors['password'] = 'Please choose a password.';
    } elseif (strlen($password) < 8) {
        $errors['password'] = 'Use at least 8 characters.';
    }

    if (!$errors) {
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$email]);

        if ($check->fetchColumn()) {
            $errors['email'] = 'An account with that email already exists.';
        } else {
            try {
                $hash   = password_hash($password, PASSWORD_DEFAULT);
                $insert = $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
                $insert->execute([$name, $email, $hash]);

                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $pdo->lastInsertId();

                $firstName = preg_split('/\s+/', $name)[0] ?? 'there';
                set_flash('success', 'Account created. Welcome, ' . $firstName . '!');
                redirect('home.php');
            } catch (PDOException $exception) {
                if ($exception->getCode() === '23000') {
                    $errors['email'] = 'An account with that email already exists.';
                } else {
                    $errors['form'] = 'We could not create your account. Please try again.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title>Create account &middot; Watch List 2.0</title>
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
      <h1>Create account</h1>
      <p class="auth-sub">Start your list of great stories.</p>

      <?php $flash = get_flash(); ?>
      <?php if ($flash): ?>
        <div class="flash flash-<?= e((string) $flash['type']) ?>" role="status"><?= e((string) $flash['message']) ?></div>
      <?php endif; ?>

      <?php if (!empty($errors['form'])): ?>
        <div class="form-error"><?= e($errors['form']) ?></div>
      <?php endif; ?>

      <form method="post" action="register.php" novalidate>
        <?= csrf_field() ?>

        <div class="field">
          <label for="name">Name</label>
          <input type="text" id="name" name="name" value="<?= e($name) ?>" autocomplete="name" required autofocus>
          <?php if (!empty($errors['name'])): ?>
            <p class="field-error"><?= e($errors['name']) ?></p>
          <?php endif; ?>
        </div>

        <div class="field">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required>
          <?php if (!empty($errors['email'])): ?>
            <p class="field-error"><?= e($errors['email']) ?></p>
          <?php endif; ?>
        </div>

        <div class="field">
          <label for="password">Password</label>
          <div class="password-wrap">
            <input type="password" id="password" name="password" autocomplete="new-password" required>
            <button type="button" class="pw-toggle" data-password-toggle aria-label="Show password" aria-pressed="false" title="Show password">
              <svg class="icon-eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
              <svg class="icon-eye-off" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18"/><path d="M10.6 10.6a3 3 0 0 0 4.2 4.2"/><path d="M9.9 4.2A10.6 10.6 0 0 1 12 4c6.5 0 10 7 10 7a17.6 17.6 0 0 1-3.2 4.1"/><path d="M6.6 6.6A17.7 17.7 0 0 0 2 11s3.5 7 10 7a10.5 10.5 0 0 0 4.1-.8"/></svg>
            </button>
          </div>
          <?php if (!empty($errors['password'])): ?>
            <p class="field-error"><?= e($errors['password']) ?></p>
          <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Create account</button>
      </form>

      <p class="auth-foot">Already have an account? <a href="login.php">Sign in</a></p>
    </div>
  </div>
  <script src="assets/js/app.js"></script>
</body>
</html>
