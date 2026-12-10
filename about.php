<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
$user = require_login();

$pageTitle = 'About';
$activeNav = 'me';
require __DIR__ . '/includes/header.php';
?>

<a class="back-link" href="me.php"><?= nav_icon('back') ?> Back to Me</a>

<div class="about-hero">
  <span class="about-mark">W</span>
  <h1>WATCH LIST 2.0</h1>
  <p class="about-tagline">Great stories. Never forgotten.</p>
  <p class="about-copy">
    Watch List is a calm, simple home for the movies and shows you mean to watch.
    Save what catches your eye, sort it into pending and watched, and keep every
    good recommendation in one place.
  </p>
  <span class="about-version">Version 2.0.0</span>
  <p class="about-links"><a href="#privacy">Privacy &amp; Terms</a></p>
</div>

<div class="about-legal" id="privacy">
  <h2>Privacy &amp; Terms</h2>
  <p>
    Your account only stores the name, email, and securely hashed password you give
    us, plus the titles you save. We never sell your data and we never share your
    watchlist. You can delete everything at any time from <a href="me.php">Me</a>
    by deactivating your account.
  </p>
  <p style="margin-top: 12px;">
    This demo is for personal use. Movie and series details are sample data.
    Poster artwork is used for demonstration only and remains the property of the
    respective studios and rights holders.
  </p>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
